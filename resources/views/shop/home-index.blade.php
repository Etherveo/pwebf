@extends('layouts.app')

@section('content')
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
    <div class="shop-page">
        <header class="st-hero">
            <div class="st-hero-media">
                <div class="st-photo-frame">
                    <img
                        src="/images/cloraamine-hero.jpg"
                        alt="Koleksi {{ config('store.name') }}"
                        width="1104"
                        height="736"
                        fetchpriority="high"
                    >
                </div>
                <span class="st-tag-tilt" aria-hidden="true">Ready &amp; Pre-Order</span>
            </div>

            <div class="st-hero-copy">
                <h1 class="st-hero-title">{{ config('store.name') }}</h1>
                <p class="st-hero-lead">{{ config('store.tagline') }}</p>
                <div class="st-hero-actions">
                    <a class="btn-primary" href="{{ route('katalog') }}">
                        <span>Jelajahi Katalog</span>
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    @if ($waDigits !== '')
                        <a class="btn-secondary" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">
                            <span>Chat WhatsApp</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <hr class="st-rule">

        @if ($bestSellers->isNotEmpty())
            <section class="st-section" aria-labelledby="section-terlaris">
                <div class="st-section-head">
                    <h2 id="section-terlaris" class="st-section-title">Terlaris</h2>
                    <span class="st-count-pill">{{ $bestSellers->count() }} produk</span>
                </div>
                <ul class="product-grid">
                    @foreach ($bestSellers as $product)
                        @php($habis = $product->stock_available <= 0)
                        <li @class(['product-card', 'is-out' => $habis])>
                            <a class="product-card-link" href="{{ route('produk.show', $product) }}">
                                <div class="product-art" aria-hidden="true">
                                    <span class="product-art-tag">{{ $product->category?->name }}</span>
                                    @if ($product->is_featured || $product->is_preorder || $product->condition === 'bekas' || $habis)
                                        <div class="product-art-badges">
                                            @if ($habis)
                                                <span class="status-chip status-chip-danger">Habis</span>
                                            @elseif ($product->is_preorder)
                                                <span class="status-chip status-chip-warning">Pre-Order</span>
                                            @elseif ($product->condition === 'bekas')
                                                <span class="status-chip status-chip-info">Bekas</span>
                                            @elseif ($product->is_featured)
                                                <span class="status-chip status-chip-success">Unggulan</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($product->hasImage())
                                        <img class="product-art-img" src="{{ $product->imageUrl() }}" alt="" loading="lazy">
                                    @else
                                        <span class="product-art-tile">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 8.7 5 8.7-5"/></svg>
                                        </span>
                                    @endif
                                </div>
                                <h3 class="product-name">{{ $product->name }}</h3>
                                <p class="product-category">{{ $product->category?->name }} &bull; {{ $product->conditionLabel() }}</p>
                                <p class="product-price">{{ $product->formattedPrice() }}</p>
                                <p @class(['product-stock', 'is-out' => $habis])>
                                    @if ($habis)
                                        Habis
                                    @else
                                        Tersedia: {{ $product->stock_available }}
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="st-section" aria-labelledby="section-terbaru">
            <div class="st-section-head">
                <h2 id="section-terbaru" class="st-section-title">Terbaru</h2>
                @if ($newestProducts->isNotEmpty())
                    <span class="st-count-pill">{{ $newestProducts->count() }} produk</span>
                @endif
            </div>
            @if ($newestProducts->isEmpty())
                <div class="shop-empty">
                    <p class="shop-empty-title">Belum ada produk aktif.</p>
                </div>
            @else
                <ul class="product-grid">
                    @foreach ($newestProducts as $product)
                        @php($habis = $product->stock_available <= 0)
                        <li @class(['product-card', 'is-out' => $habis])>
                            <a class="product-card-link" href="{{ route('produk.show', $product) }}">
                                <div class="product-art" aria-hidden="true">
                                    <span class="product-art-tag">{{ $product->category?->name }}</span>
                                    @if ($product->is_featured || $product->is_preorder || $product->condition === 'bekas' || $habis)
                                        <div class="product-art-badges">
                                            @if ($habis)
                                                <span class="status-chip status-chip-danger">Habis</span>
                                            @elseif ($product->is_preorder)
                                                <span class="status-chip status-chip-warning">Pre-Order</span>
                                            @elseif ($product->condition === 'bekas')
                                                <span class="status-chip status-chip-info">Bekas</span>
                                            @elseif ($product->is_featured)
                                                <span class="status-chip status-chip-success">Unggulan</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($product->hasImage())
                                        <img class="product-art-img" src="{{ $product->imageUrl() }}" alt="" loading="lazy">
                                    @else
                                        <span class="product-art-tile">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 8.7 5 8.7-5"/></svg>
                                        </span>
                                    @endif
                                </div>
                                <h3 class="product-name">{{ $product->name }}</h3>
                                <p class="product-category">{{ $product->category?->name }} &bull; {{ $product->conditionLabel() }}</p>
                                <p class="product-price">{{ $product->formattedPrice() }}</p>
                                <p @class(['product-stock', 'is-out' => $habis])>
                                    @if ($habis)
                                        Habis
                                    @else
                                        Tersedia: {{ $product->stock_available }}
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="st-section" aria-labelledby="section-teratas">
            <div class="st-section-head">
                <h2 id="section-teratas" class="st-section-title">Pilihan Lainnya</h2>
                <a class="btn-secondary home-more-btn" href="{{ route('katalog') }}">
                    <span>Lihat selengkapnya</span>
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
            @if ($topProducts->isEmpty())
                <div class="shop-empty">
                    <p class="shop-empty-title">Belum ada produk aktif.</p>
                </div>
            @else
                <ul class="product-grid">
                    @foreach ($topProducts as $product)
                        @php($habis = $product->stock_available <= 0)
                        <li @class(['product-card', 'is-out' => $habis])>
                            <a class="product-card-link" href="{{ route('produk.show', $product) }}">
                                <div class="product-art" aria-hidden="true">
                                    <span class="product-art-tag">{{ $product->category?->name }}</span>
                                    @if ($product->is_featured || $product->is_preorder || $product->condition === 'bekas' || $habis)
                                        <div class="product-art-badges">
                                            @if ($habis)
                                                <span class="status-chip status-chip-danger">Habis</span>
                                            @elseif ($product->is_preorder)
                                                <span class="status-chip status-chip-warning">Pre-Order</span>
                                            @elseif ($product->condition === 'bekas')
                                                <span class="status-chip status-chip-info">Bekas</span>
                                            @elseif ($product->is_featured)
                                                <span class="status-chip status-chip-success">Unggulan</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($product->hasImage())
                                        <img class="product-art-img" src="{{ $product->imageUrl() }}" alt="" loading="lazy">
                                    @else
                                        <span class="product-art-tile">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 8.7 5 8.7-5"/></svg>
                                        </span>
                                    @endif
                                </div>
                                <h3 class="product-name">{{ $product->name }}</h3>
                                <p class="product-category">{{ $product->category?->name }} &bull; {{ $product->conditionLabel() }}</p>
                                <p class="product-price">{{ $product->formattedPrice() }}</p>
                                <p @class(['product-stock', 'is-out' => $habis])>
                                    @if ($habis)
                                        Habis
                                    @else
                                        Tersedia: {{ $product->stock_available }}
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <hr class="st-rule">

        <section class="st-info-strip" aria-label="Pengambilan dan kontak toko">
            <div class="st-info-card is-lime">
                <h2 class="st-info-title">Ambil di toko</h2>
                <p class="st-info-text">{{ config('store.pickup_address') }}</p>
                <p class="st-info-meta">{{ config('store.pickup_hours') }}</p>
            </div>
            <div class="st-info-card is-ink">
                <h2 class="st-info-title">Ekspedisi &amp; kontak</h2>
                <p class="st-info-text">JNE REG, J&amp;T REG, SiCepat REG atau ambil langsung (Rp 0).</p>
                @if ($waDigits !== '')
                    <p class="st-info-meta">
                        <a class="st-wa-link" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">WhatsApp {{ $storeWhatsappDisplay }}</a>
                    </p>
                @endif
            </div>
        </section>
    </div>
@endsection
