<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\RepayRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\MidtransPaymentAdapter;
use App\Services\OrderExpiryService;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// M3b PAY-06..14, PAY-31; M3c PAY-13/PAY-45..47. The buyer-facing
// payment instruction page (GET /pesanan/{order}/bayar) and the
// status endpoint the page polls (GET /pembayaran/{payment}/status),
// plus repay-after-failure (POST /pesanan/{order}/bayar-ulang). All
// scoped to the owning buyer (ACC-09); overdue orders expire on
// access first (PAY-35). A final payment redirects the buyer to its
// result page (PAY-45..47), not to the order detail.
class PaymentInstructionController extends Controller
{
    public function __construct(
        private readonly OrderExpiryService $expiry,
        private readonly PaymentService $payments,
    ) {}

    // PAY-11: instruction page for the order's pending payment.
    public function show(int $order): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();
        $found = Order::query()->where('user_id', $user->id)->findOrFail($order);

        $this->expiry->expireIfOverdue($found);
        $found = $found->fresh(['items.product', 'payments']);

        if ($found->status !== 'menunggu_pembayaran') {
            return redirect()->route('pesanan.show', $found)
                ->with('status', 'Pesanan sudah berstatus '.$found->statusLabel().'.');
        }

        $payment = $found->pendingPayment();

        if ($payment === null) {
            return redirect()->route('pesanan.show', $found)
                ->with('status', 'Tidak ada pembayaran yang menunggu untuk pesanan ini.');
        }

        if ($payment->provider === 'midtrans') {
            abort_unless(is_string($payment->payment_url)
                && app(MidtransPaymentAdapter::class)->validPaymentUrl($payment->payment_url), 503, 'Halaman pembayaran belum tersedia.');

            return redirect()->away($payment->payment_url);
        }

        $instruction = $this->payments->instructionFor($payment);
        $method = $this->payments->method($payment->payment_method);
        $qrisMeta = $this->payments->qrisMetadataFor($payment);

        return view('payments.instruction-show', [
            'order' => $found,
            'payment' => $payment,
            'instruction' => $instruction,
            'method' => $method,
            'qrisMeta' => $qrisMeta,
            'expiresAtIso' => $payment->expires_at->toIso8601String(),
            'serverNowIso' => now()->toIso8601String(),
            'isLoopback' => $this->isLoopbackAppUrl(),
        ]);
    }

    // PAY-13: status polling (owner only). The server decides the
    // status: expiry is processed on access before answering, so the
    // client never determines it. A final payment returns the
    // redirect the page must follow (M3c: its result page).
    public function status(string $payment): JsonResponse
    {
        $user = Auth::guard('web')->user();
        $found = Payment::query()->where('user_id', $user->id)->findOrFail($payment);

        $this->expiry->expireIfOverdue($found->order);
        $found = $found->fresh();
        $order = $found->order()->first();

        return response()->json([
            'status' => $found->status,
            'order_status' => $order->status,
            'redirect_url' => $this->resultRedirect($found, $order),
        ]);
    }

    // M3c PAY-13/PAY-45..47: a final payment redirects to its result
    // page; a cancelled payment has no result page, so the order
    // detail is the target.
    private function resultRedirect(Payment $payment, Order $order): ?string
    {
        if (in_array($payment->status, ['paid', 'failed', 'expired'], true)) {
            return route('pembayaran.hasil', $payment);
        }

        if ($payment->status === 'cancelled') {
            return route('pesanan.show', $order);
        }

        return null;
    }

    // PAY-31: repay after a failed payment. Only while the order is
    // still menunggu_pembayaran, inside its deadline, and with no
    // pending payment left. The new payment gets a fresh token and
    // reference, but expires_at stays the order's payment_deadline_at
    // (the deadline is never extended). The old payment stays failed.
    public function repay(RepayRequest $request, int $order): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        $found = Order::query()->where('user_id', $user->id)->findOrFail($order);

        $this->expiry->expireIfOverdue($found);
        $found = $found->fresh(['payments']);

        if ($found->status !== 'menunggu_pembayaran') {
            return redirect()->route('pesanan.show', $found)
                ->withErrors(['status' => 'Pesanan berstatus '.$found->statusLabel().' tidak dapat dibayar ulang.']);
        }

        if (now()->greaterThanOrEqualTo($found->payment_deadline_at)) {
            return redirect()->route('pesanan.show', $found)
                ->withErrors(['status' => 'Batas waktu bayar pesanan sudah terlewati.']);
        }

        if ($found->pendingPayment() !== null) {
            return redirect()->route('pesanan.bayar', $found)
                ->withErrors(['status' => 'Masih ada pembayaran yang menunggu untuk pesanan ini.']);
        }

        try {
            $this->payments->createForOrder($found, (string) $request->validated('payment_method'));
        } catch (ValidationException $e) {
            return redirect()->route('pesanan.show', $found)->withErrors($e->errors());
        }

        return redirect()->route('pesanan.bayar', $found)
            ->with('status', 'Pembayaran baru dibuat. Batas waktu bayar tetap '.$found->payment_deadline_at->setTimezone(config('store.reporting_timezone'))->format('d M Y H:i').' WITA.');
    }

    // PAY-14: the QR cannot be opened from another device when the
    // app URL is a loopback address.
    private function isLoopbackAppUrl(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return $host === 'localhost'
            || $host === '127.0.0.1'
            || str_starts_with($host, '127.');
    }

    public function uploadProof(Request $request, string $payment): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        $found = Payment::query()->where('user_id', $user->id)->findOrFail($payment);

        $this->expiry->expireIfOverdue($found->order);
        $found = $found->fresh();

        if ($found->status !== 'pending') {
            return redirect()->route('pesanan.show', $found->order_id)
                ->withErrors(['proof' => 'Bukti pembayaran hanya dapat diunggah saat pembayaran masih menunggu.']);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proof.required' => 'Pilih berkas bukti pembayaran terlebih dahulu.',
            'proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        if ($found->hasProof()) {
            Storage::disk('local')->delete($found->proof_path);
        }

        $path = $request->file('proof')->store('payment-proofs', 'local');
        $found->update([
            'proof_path' => $path,
            'proof_uploaded_at' => now(),
        ]);

        return redirect()->route('pesanan.bayar', $found->order_id)
            ->with('status', 'Bukti pembayaran berhasil diunggah. Admin akan segera memverifikasi pembayaranmu.');
    }

    public function viewProof(Request $request, string $payment): StreamedResponse
    {
        $user = $request->user('web');
        $found = Payment::query()->findOrFail($payment);

        if ($user === null || (! $user->isAdmin() && (int) $found->user_id !== (int) $user->id)) {
            throw new ModelNotFoundException;
        }

        if (! $found->hasProof() || ! Storage::disk('local')->exists($found->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($found->proof_path);
    }
}
