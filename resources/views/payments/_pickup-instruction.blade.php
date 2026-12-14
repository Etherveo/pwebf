@php
    $storeWhatsapp = (string) config('store.whatsapp', '6281341406649');
    $waDigits = preg_replace('/\D+/', '', $storeWhatsapp) ?? '';
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62'.substr($waDigits, 1);
    }
    $storeWhatsappDisplay = (string) config('store.whatsapp_display', '');
    if ($storeWhatsappDisplay === '' && $waDigits !== '') {
        $waLocal = str_starts_with($waDigits, '62') ? '0'.substr($waDigits, 2) : $waDigits;
        $storeWhatsappDisplay = preg_match('/^0\d{10,12}$/', $waLocal) === 1
            ? substr($waLocal, 0, 4).'-'.substr($waLocal, 4, 4).'-'.substr($waLocal, 8)
            : $waLocal;
    }
@endphp
@if ($order->isDelivery())
    <p class="admin-info-box">
        <strong>Pengiriman Ekspedisi ({{ $order->courier_name ?? strtoupper((string) $order->courier_code) }}).</strong>
        Penerima: {{ $order->shipping_recipient_name ?? $order->user?->name }} ({{ $order->shipping_phone ?? '—' }}) &mdash;
        {{ $order->shipping_address_snapshot }}
        @if ($order->tracking_number)
            <br><strong>Nomor Resi:</strong> <code class="admin-code">{{ $order->tracking_number }}</code>
        @endif
    </p>
@elseif ($order->pickup_at)
    <div class="st-pickup-address-box">
        <p class="st-pickup-address-title">Pengambilan di toko.</p>
        <p class="st-pickup-address-text">
            Jadwal: {{ $order->pickup_at?->setTimezone(config('store.reporting_timezone'))->format('d M Y, H:i') }} {{ config('store.timezone_label') }}
        </p>
        <p class="st-pickup-address-meta">
            Lokasi: {{ config('store.pickup_address') }} ({{ config('store.pickup_hours') }})
            @if ($waDigits !== '')
                &bull; <a class="admin-cell-link" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">WhatsApp {{ $storeWhatsappDisplay }}</a>
            @endif
        </p>
    </div>
@endif
