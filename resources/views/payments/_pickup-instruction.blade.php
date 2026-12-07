@php
    $storeWhatsapp = (string) config('store.whatsapp', '6281341406649');
    $waDigits = preg_replace('/\D+/', '', $storeWhatsapp) ?? '';
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62'.substr($waDigits, 1);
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
                &bull; <a class="admin-cell-link" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">WhatsApp {{ $storeWhatsapp }}</a>
            @endif
        </p>
    </div>
@endif
