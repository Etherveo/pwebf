<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\QrisDynamicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

// Endpoint pembacaan payload & metadata QRIS Dinamis untuk pemilik pembayaran.
class QrisPayloadController extends Controller
{
    public function __construct(
        private readonly QrisDynamicService $qris,
    ) {}

    public function show(string $payment): JsonResponse
    {
        $user = Auth::guard('web')->user();
        $found = Payment::query()
            ->where('user_id', $user->id)
            ->with('order')
            ->findOrFail($payment);

        $meta = $this->qris->metadataForPayment($found);
        if ($meta === null) {
            abort(404, 'Payload QRIS tidak tersedia untuk metode pembayaran ini.');
        }

        return response()->json([
            'payment_id' => $found->id,
            'order_number' => $found->order?->order_number,
            'reference_code' => $found->reference_code,
            'payment_method' => $found->payment_method,
            'amount_idr' => (int) $found->amount_idr,
            'qr_string' => $meta['qr_string'],
            'valid' => $meta['valid'],
            'qris' => [
                'version' => $meta['version'],
                'method' => $meta['method'],
                'is_dynamic' => $meta['is_dynamic'],
                'merchant_name' => $meta['merchant_name'],
                'merchant_city' => $meta['merchant_city'],
                'postal_code' => $meta['postal_code'],
                'nmid' => $meta['nmid'],
                'acquirer_domain' => $meta['acquirer_domain'],
                'currency' => $meta['currency'],
                'amount_idr' => $meta['amount_idr'],
                'crc' => $meta['crc'],
                'static_image_path' => $meta['static_image_path'],
            ],
        ]);
    }
}
