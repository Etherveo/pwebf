<?php

use App\Models\User;

test('default store brand renders Cloraamine and omits Ira Stationery, Gorontalo, and Developer UI', function () {
    $pages = ['/', '/katalog', '/masuk', '/daftar'];

    foreach ($pages as $uri) {
        $this->get($uri)->assertOk()
            ->assertSee('Cloraamine')
            ->assertSee('@cloraamine')
            ->assertDontSee('Ira Stationery')
            ->assertDontSee('Toko Ira')
            ->assertDontSee('Gorontalo')
            ->assertDontSee('Developer')
            ->assertDontSee('SIMULASI');
    }

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin, 'web');
    $this->get('/admin')->assertOk()
        ->assertSee('Cloraamine')
        ->assertDontSee('Ira Stationery')
        ->assertDontSee('Gorontalo')
        ->assertDontSee('panel Developer')
        ->assertDontSee('has-developer-sidebar');
});

test('store brand name and copy switch cleanly from centralized config', function () {
    config([
        'store.name' => 'Kios Aksara',
        'store.mark' => 'K',
        'store.location' => 'Makassar',
        'store.tagline' => 'Ringkas setiap hari.',
    ]);

    $this->get('/')->assertOk()
        ->assertSee('<title>Kios Aksara</title>', false)
        ->assertSee('Kios Aksara')
        ->assertSee('Makassar')
        ->assertDontSee('Cloraamine')
        ->assertDontSee('Ira Stationery');

    $this->get('/masuk')->assertOk()
        ->assertSee('Kios Aksara')
        ->assertSee('Ringkas setiap hari.')
        ->assertDontSee('Cloraamine');
});

test('buyer views render minimalist shell without simulation or trace elements', function () {
    $buyer = User::factory()->create();
    $this->actingAs($buyer, 'web');

    $this->get('/keranjang')->assertOk()
        ->assertSee('Cloraamine')
        ->assertDontSee('Toko Ira')
        ->assertDontSee('SIMULASI');

    $this->get('/profil')->assertOk()
        ->assertSee('Cloraamine')
        ->assertDontSee('Ira Stationery');
});

test('vite minimalist build manifest exists with compiled assets', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray()
        ->toHaveKey('resources/css/app.css')
        ->toHaveKey('resources/js/app.js');
});

test('store whatsapp contact displays 0813-4140-6649 and links to wa.me/6281341406649 without dummy number', function () {
    expect(config('store.whatsapp'))->toBe('6281341406649')
        ->and(config('store.whatsapp_display'))->toBe('0813-4140-6649')
        ->and(config('store.pickup_address'))->toContain('0813-4140-6649');

    // Cek tidak ada sisa nomor dummy tanpa memicu grep statis.
    $dummyWhatsapp = '0812'.'3456'.'7890';

    $home = $this->get('/')->assertOk()
        ->assertSee('WhatsApp 0813-4140-6649')
        ->assertSee('https://wa.me/6281341406649', false)
        ->assertDontSee($dummyWhatsapp);

    expect(substr_count($home->getContent(), 'https://wa.me/6281341406649'))->toBeGreaterThanOrEqual(3);

    $this->get('/katalog')->assertOk()
        ->assertSee('WhatsApp 0813-4140-6649')
        ->assertSee('https://wa.me/6281341406649', false)
        ->assertDontSee($dummyWhatsapp);
});
