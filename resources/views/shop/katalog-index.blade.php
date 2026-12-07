@extends('layouts.app')

@section('content')
    @php
        $filterAktif = request()->filled('q')
            || request()->filled('kategori')
            || request()->filled('kondisi')
            || request()->filled('tipe')
            || request()->filled('stok')
            || (request()->filled('urut') && request('urut') !== 'nama');
    @endphp
    <div class="shop-page">
        <header class="st-page-head">
            <h1 class="st-page-title">Katalog</h1>
            @if ($products->isNotEmpty() || request()->filled('q'))
                <span class="st-count-pill">
                    @if (request()->filled('q'))
                        "{{ request('q') }}" &bull;
                    @endif
                    {{ number_format($products->total()) }} produk
                </span>
            @endif
        </header>

        <form method="GET" action="{{ route('katalog') }}" class="shop-search" role="search">
            @if (request()->filled('kategori'))
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
            @endif
            <div class="shop-search-row">
                <label for="q" class="sr-only">Cari produk</label>
                <div class="input-icon shop-search-input">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Cari produk..."
                           @error('q') aria-invalid="true" aria-describedby="q-error" @enderror>
                </div>
                <button class="btn-primary" type="submit">Cari</button>
            </div>
            @error('q')<p class="field-error" id="q-error">{{ $message }}</p>@enderror

            <div class="shop-filter-grid">
                <div class="admin-filter-group">
                    <label for="filter-kondisi" class="admin-label">Kondisi</label>
                    <select class="input" id="filter-kondisi" name="kondisi">
                        <option value="">Semua kondisi</option>
                        <option value="baru" @selected(request('kondisi') === 'baru')>Baru</option>
                        <option value="bekas" @selected(request('kondisi') === 'bekas')>Bekas (Preloved)</option>
                    </select>
                </div>

                <div class="admin-filter-group">
                    <label for="filter-tipe" class="admin-label">Ketersediaan</label>
                    <select class="input" id="filter-tipe" name="tipe">
                        <option value="">Ready &amp; Pre-Order</option>
                        <option value="ready" @selected(request('tipe') === 'ready')>Ready Stock</option>
                        <option value="preorder" @selected(request('tipe') === 'preorder')>Pre-Order</option>
                    </select>
                </div>

                <div class="admin-filter-group">
                    <label for="filter-stok" class="admin-label">Stok</label>
                    <select class="input" id="filter-stok" name="stok">
                        <option value="">Semua stok</option>
                        <option value="tersedia" @selected(request('stok') === 'tersedia')>Tersedia</option>
                    </select>
                </div>

                <div class="admin-filter-group">
                    <label for="filter-urut" class="admin-label">Urutkan</label>
                    <select class="input" id="filter-urut" name="urut">
                        <option value="nama" @selected(request('urut', 'nama') === 'nama')>Nama (A–Z)</option>
                        <option value="terbaru" @selected(request('urut') === 'terbaru')>Terbaru</option>
                        <option value="harga_asc" @selected(request('urut') === 'harga_asc')>Termurah</option>
                        <option value="harga_desc" @selected(request('urut') === 'harga_desc')>Termahal</option>
                    </select>
                </div>

                <div class="admin-filter-actions">
                    <button class="btn-secondary" type="submit">Terapkan Filter</button>
                    @if ($filterAktif)
                        <a class="btn-ghost-sm" href="{{ route('katalog') }}">Bersihkan pencarian</a>
                    @endif
                </div>
            </div>
        </form>

        <nav class="shop-category-strip" aria-label="Kategori">
            <ul>
                <li>
                    <a href="{{ route('katalog', array_filter(request()->except(['kategori', 'page']))) }}"
                       @class(['shop-cat-pill', 'is-active' => ! request()->filled('kategori')])
                       @if (! request()->filled('kategori')) aria-current="page" @endif>Semua</a>
                </li>
                @foreach ($categories as $category)
                    @php($aktif = (string) request('kategori') === (string) $category->id)
                    <li>
                        <a href="{{ route('katalog', array_filter(array_merge(request()->except('page'), ['kategori' => $category->id]))) }}"
                           @class(['shop-cat-pill', 'is-active' => $aktif])
                           @if ($aktif) aria-current="page" @endif>{{ $category->name }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <section aria-label="Daftar produk">
            @if ($products->isEmpty())
                <div class="shop-empty">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <p class="shop-empty-title">Tidak ada produk yang ditemukan.</p>
                    @if ($filterAktif)
                        <p><a class="btn-secondary" href="{{ route('katalog') }}">Bersihkan pencarian</a></p>
                    @endif
                </div>
            @else
                <ul class="product-grid">
                    @foreach ($products as $product)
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
                                <h2 class="product-name">{{ $product->name }}</h2>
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
                <div class="shop-pagination">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
@endsection
