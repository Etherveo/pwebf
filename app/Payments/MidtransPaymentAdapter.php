<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentCallbackHandler;
use App\Services\PaymentStateMachine;
use Closure;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\ApiRequestor;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransPaymentAdapter implements PaymentAdapter
{
    public function __construct(
        private readonly PaymentCallbackHandler $handler,
        private readonly PaymentStateMachine $stateMachine,
    ) {}

    public function createPayment(Order $order, string $method, Payment $payment): PaymentInstruction
    {
        $channel = match ($method) {
            'qris' => 'other_qris',
            'dana', 'gopay' => $method,
            'va_bri' => 'bri_va',
            'va_bca' => 'bca_va',
            'va_bni' => 'bni_va',
            default => throw ValidationException::withMessages(['payment_method' => 'Metode Midtrans tidak didukung.']),
        };

        $externalId = $payment->id;
        $remainingSeconds = (int) now()->diffInSeconds($payment->expires_at, false);
        if ($remainingSeconds < 20) {
            throw ValidationException::withMessages(['payment_method' => 'Sisa waktu pembayaran terlalu singkat untuk membuka Snap.']);
        }
        $duration = (int) ceil($remainingSeconds / 60);
        $response = $this->request(fn () => Snap::createTransaction([
            'transaction_details' => ['order_id' => $externalId, 'gross_amount' => (int) $order->total_idr],
            'enabled_payments' => [$channel],
            'callbacks' => [
                'finish' => route('pembayaran.hasil', $payment),
                'unfinish' => route('pesanan.bayar', $order),
                'error' => route('pembayaran.show', $payment),
            ],
            'expiry' => [
                'start_time' => $payment->expires_at->copy()->subMinutes($duration)->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $duration,
            ],
        ]));

        $token = $response->token ?? null;
        $url = $response->redirect_url ?? null;
        if (! is_string($token) || $token === '' || strlen($token) > 255
            || ! is_string($url) || ! $this->validPaymentUrl($url)) {
            throw ValidationException::withMessages(['payment_method' => 'Respons pembayaran Midtrans tidak valid. Silakan coba lagi.']);
        }

        $payment->update([
            'provider_payment_id' => $externalId,
            'snap_token' => $token,
            'payment_url' => $url,
        ]);

        return new PaymentInstruction($payment->id, $payment->reference_code, null, null, $token, $payment->expires_at->toImmutable());
    }

    public function validPaymentUrl(string $url): bool
    {
        return strlen($url) <= 2048
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_HOST) === 'app.sandbox.midtrans.com'
            && parse_url($url, PHP_URL_USER) === null
            && parse_url($url, PHP_URL_PASS) === null
            && parse_url($url, PHP_URL_PORT) === null
            && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/snap/');
    }

    public function getPaymentStatus(string $paymentId): PaymentStatus
    {
        $payment = Payment::where('provider', 'midtrans')->findOrFail($paymentId);
        $response = $this->providerStatus($payment);
        $status = $this->status($response);
        if ($status === null || ! $this->matches($payment, $response)) {
            throw ValidationException::withMessages(['payment_method' => 'Status pembayaran Midtrans tidak valid.']);
        }

        return new PaymentStatus($status, $payment->paid_at?->toImmutable(), $payment->reference_code);
    }

    public function handleCallback(array $payload, ?string $signature, string $rawBody): CallbackResult
    {
        $requestId = (string) Str::uuid();
        $key = (string) config('midtrans.signature_key', '');
        if ($key === '') {
            $key = (string) config('midtrans.server_key', '');
        }
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_string($payload[$field]) || $payload[$field] === '') {
                return new CallbackResult('unauthorized', message: 'Signature tidak valid.', requestId: $requestId);
            }
        }
        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$key);
        if ($key === '' || config('midtrans.is_production') || ! hash_equals($expected, $payload['signature_key'])) {
            return new CallbackResult('unauthorized', message: 'Signature tidak valid.', requestId: $requestId);
        }

        $status = $this->status($payload);
        if ($status === null) {
            return new CallbackResult('invalid', message: 'Status Midtrans tidak dikenal.', requestId: $requestId);
        }
        $payment = Payment::where('provider', 'midtrans')->where('provider_payment_id', $payload['order_id'])->first();
        if ($payment === null) {
            return new CallbackResult('not_found', requestId: $requestId);
        }

        if (! $this->matches($payment, $payload)) {
            return new CallbackResult('invalid', message: 'Identitas atau nominal transaksi tidak cocok.', requestId: $requestId);
        }

        // Midtrans signs the amount and status code, but not transaction_status or fraud_status.
        $verified = $this->providerStatus($payment);
        if (! $this->matches($payment, $verified) || $this->status($verified) !== $status) {
            return new CallbackResult('invalid', message: 'Status notifikasi tidak cocok dengan Midtrans.', requestId: $requestId);
        }

        return DB::transaction(function () use ($payment, $payload, $status, $requestId) {
            Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! $this->matches($payment, $payload)) {
                return new CallbackResult('invalid', message: 'Identitas atau nominal transaksi tidak cocok.', requestId: $requestId);
            }
            if ($payment->isFinal()) {
                return new CallbackResult($payment->status === $status ? 'already_processed' : 'conflict', $payment, $payment->order->status, requestId: $requestId);
            }
            if ($status === 'pending') {
                return new CallbackResult('processed', $payment, $payment->order->status, requestId: $requestId);
            }

            return $this->handler->handle($payment, $status, $requestId);
        });
    }

    public function cancelPayment(string $paymentId): void
    {
        $payment = Payment::where('provider', 'midtrans')->findOrFail($paymentId);
        $this->request(fn () => Transaction::cancel($payment->provider_payment_id));
        $this->stateMachine->transition($payment, 'cancelled', 'pembeli_batal');
    }

    private function status(array $payload): ?string
    {
        return match ($payload['transaction_status'] ?? null) {
            'settlement' => 'paid',
            'capture' => ($payload['fraud_status'] ?? null) === 'accept' ? 'paid' : 'pending',
            'pending' => 'pending',
            'deny' => 'failed',
            'cancel' => 'cancelled',
            'expire' => 'expired',
            default => null,
        };
    }

    private function providerStatus(Payment $payment): array
    {
        return (array) $this->request(function () use ($payment) {
            if (is_string($payment->snap_token) && $payment->snap_token !== '') {
                return ApiRequestor::get(
                    Config::getSnapBaseUrl().'/transactions/'.rawurlencode($payment->snap_token).'/status',
                    Config::$serverKey,
                    false,
                );
            }

            return Transaction::status($payment->provider_payment_id);
        });
    }

    private function matches(Payment $payment, array $payload): bool
    {
        $amount = $payload['gross_amount'] ?? null;

        return ($payload['order_id'] ?? null) === $payment->provider_payment_id
            && is_string($amount)
            && preg_match('/^\d+(?:\.00)?$/D', $amount) === 1
            && ltrim(explode('.', $amount)[0], '0') === (string) $payment->amount_idr
            && (int) $payment->amount_idr === (int) $payment->order->total_idr;
    }

    private function request(Closure $call): mixed
    {
        if (config('midtrans.is_production') || (string) config('midtrans.server_key', '') === '') {
            throw ValidationException::withMessages(['payment_method' => 'Midtrans sandbox belum dikonfigurasi.']);
        }

        $previous = [Config::$serverKey, Config::$clientKey, Config::$isProduction, Config::$isSanitized, Config::$is3ds, Config::$curlOptions];
        try {
            Config::$serverKey = (string) config('midtrans.server_key');
            Config::$clientKey = (string) config('midtrans.client_key');
            Config::$isProduction = false;
            Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
            Config::$is3ds = (bool) config('midtrans.is_3ds', true);
            Config::$curlOptions = [CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => []];

            return $call();
        } catch (Exception) {
            throw ValidationException::withMessages(['payment_method' => 'Midtrans belum dapat dihubungi. Silakan coba lagi.']);
        } finally {
            [Config::$serverKey, Config::$clientKey, Config::$isProduction, Config::$isSanitized, Config::$is3ds, Config::$curlOptions] = $previous;
        }
    }
}
