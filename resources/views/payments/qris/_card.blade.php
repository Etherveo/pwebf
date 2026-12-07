@php
    $qrPayload = $instruction->qr?->value ?? $payment->qr_string ?? '';
    $merchantName = $qrisMeta['merchant_name'] ?? 'Imayuno Sailox';
    $merchantCity = $qrisMeta['merchant_city'] ?? 'Kota Gorontalo';
    $nmid = $qrisMeta['nmid'] ?? 'ID1025420912582';
    $crc = $qrisMeta['crc'] ?? substr($qrPayload, -4);
    $staticImagePath = $qrisMeta['static_image_path'] ?? config('qris.static_image_path', '/images/qris/cloraamine-qris-sementara.jpg');
@endphp

<div class="pay-qr-section qris-card" data-qris-dynamic-card>
    <div class="admin-subcard qris-card-box">
        <div class="buyer-payment-head qris-card-head">
            <div class="qris-card-heading">
                <h3 class="pay-sub-heading qris-card-title">QRIS Dinamis &bull; {{ $merchantName }}</h3>
                <p class="admin-hint qris-card-meta">
                    NMID: <code class="admin-code">{{ $nmid }}</code> &bull; {{ $merchantCity }} &bull; CRC16: <code class="admin-code">{{ $crc }}</code>
                </p>
            </div>
            <span class="status-chip status-chip-info qris-card-amount-chip">
                <span>Nominal Otomatis {{ $payment->formattedAmount() }}</span>
            </span>
        </div>

        <p class="admin-hint qris-card-hint">
            Pindai kode QRIS di bawah menggunakan aplikasi mobile banking atau e-wallet (DANA, GoPay, OVO, ShopeePay, BRImo, Livin&rsquo;, BCA mobile, dll.). Nominal <strong>{{ $payment->formattedAmount() }}</strong> akan terisi otomatis.
        </p>

        <div class="qr-large pay-qr-frame qris-card-frame" data-qr-url="{{ $qrPayload }}">
            <img class="qr-image" alt="Kode QRIS Dinamis {{ $merchantName }} untuk pesanan {{ $order->order_number }}" width="240" height="240" hidden>
            <div class="qr-fallback" role="img" aria-label="Payload QRIS Dinamis">
                <p><strong>Memuat gambar QRIS Dinamis&hellip;</strong></p>
                <p><code class="admin-code qris-card-payload">{{ $qrPayload }}</code></p>
            </div>
        </div>

        <div class="admin-row-actions qris-card-actions">
            <a class="btn-secondary" data-qr-download download="qris-{{ $order->order_number }}.png" hidden>
                Unduh Gambar QRIS (PNG)
            </a>
            <button type="button" class="btn-secondary" data-copy-text="{{ $qrPayload }}" data-copy-label="Salin Payload QRIS">
                Salin Payload QRIS
            </button>
            @if ($staticImagePath)
                <a class="btn-ghost-sm" href="{{ $staticImagePath }}" target="_blank" rel="noopener">
                    Lihat Poster QRIS Statis
                </a>
            @endif
        </div>
    </div>
</div>
