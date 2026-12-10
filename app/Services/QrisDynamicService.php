<?php

namespace App\Services;

use App\Models\Payment;
use App\Payments\Qris\QrisDynamicConverter;
use App\Payments\Qris\QrisParsedData;
use App\Payments\Qris\QrisParser;

// Service tingkat aplikasi untuk modul QRIS Dinamis.
// Mengambil payload statis dari config/qris.php, membangkitkan payload QRIS Dinamis
// sesuai nominal pembayaran (Tag 54 + CRC16-CCITT Tag 63), dan menyediakan metadata merchant.
class QrisDynamicService
{
    public function __construct(
        private readonly QrisParser $parser = new QrisParser,
        private readonly QrisDynamicConverter $converter = new QrisDynamicConverter,
    ) {}

    public function staticPayload(): string
    {
        return trim((string) config('qris.static_payload', ''));
    }

    public function staticImagePath(): string
    {
        return (string) config('qris.static_image_path', '/images/qris/cloraamine-qris-sementara.jpg');
    }

    /**
     * @return array{type: 'fixed'|'percentage', value: int|float}|null
     */
    public function configuredFee(): ?array
    {
        $enabled = (bool) config('qris.fee.enabled', false);
        $value = (float) config('qris.fee.value', 0);
        $type = (string) config('qris.fee.type', 'fixed');

        if (! $enabled || $value <= 0 || ! in_array($type, ['fixed', 'percentage'], true)) {
            return null;
        }

        return [
            'type' => $type,
            'value' => $type === 'fixed' ? (int) round($value) : $value,
        ];
    }

    /**
     * @param  array{type: 'fixed'|'percentage', value: int|float}|null  $feeOverride
     * @return array{qr_string: string, parsed: QrisParsedData, metadata: array<string, mixed>}
     */
    public function generateForAmount(int $amountIdr, ?array $feeOverride = null): array
    {
        $fee = $feeOverride ?? $this->configuredFee();
        $dynamicQris = $this->converter->convert($this->staticPayload(), $amountIdr, $fee);
        $parsed = $this->parser->parse($dynamicQris);

        return [
            'qr_string' => $dynamicQris,
            'parsed' => $parsed,
            'metadata' => [
                ...$parsed->toArray(),
                'static_image_path' => $this->staticImagePath(),
            ],
        ];
    }

    public function inspect(string $qrisPayload): QrisParsedData
    {
        return $this->parser->parse($qrisPayload);
    }

    /**
     * @return array{valid: bool, errors: list<string>}
     */
    public function validate(string $qrisPayload): array
    {
        return $this->parser->validate($qrisPayload);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function metadataForPayment(Payment $payment): ?array
    {
        if (! in_array($payment->provider, ['manual', 'qris'], true)) {
            return null;
        }

        $qrString = is_string($payment->qr_string) && trim($payment->qr_string) !== ''
            ? trim($payment->qr_string)
            : null;

        if ($qrString === null) {
            $kind = config('payment.methods.'.$payment->payment_method.'.kind', 'qr');
            if ($kind !== 'qr' || (int) $payment->amount_idr <= 0) {
                return null;
            }

            $generated = $this->generateForAmount((int) $payment->amount_idr);
            $qrString = $generated['qr_string'];
        }

        $validation = $this->validate($qrString);
        if (! $validation['valid']) {
            return null;
        }

        $parsed = $this->inspect($qrString);

        return [
            ...$parsed->toArray(),
            'qr_string' => $qrString,
            'valid' => true,
            'static_image_path' => $this->staticImagePath(),
        ];
    }
}
