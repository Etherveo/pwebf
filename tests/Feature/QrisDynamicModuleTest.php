<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Payments\PaymentAdapter;
use App\Payments\ProviderRegistry;
use App\Payments\Qris\QrisCrc16;
use App\Payments\Qris\QrisDynamicConverter;
use App\Payments\Qris\QrisParser;
use App\Payments\Qris\QrisPaymentAdapter;
use App\Services\QrisDynamicService;
use Carbon\Carbon;
use Illuminate\Support\Str;

test('QrisCrc16 and QrisParser validate and decode the static QRIS from cloraamine-qris-sementara.jpg', function () {
    $staticQris = (string) config('qris.static_payload');

    expect(QrisCrc16::verify($staticQris))->toBeTrue();
    expect(substr($staticQris, -4))->toBe('690B');

    $parser = new QrisParser;
    $validation = $parser->validate($staticQris);
    expect($validation['valid'])->toBeTrue();
    expect($validation['errors'])->toBeEmpty();

    $parsed = $parser->parse($staticQris);
    expect($parsed->version)->toBe('01');
    expect($parsed->method)->toBe('static');
    expect($parsed->isDynamic())->toBeFalse();
    expect($parsed->merchantName)->toBe('Imayuno Sailox');
    expect($parsed->merchantCity)->toBe('Kota Gorontalo');
    expect($parsed->postalCode)->toBe('96122');
    expect($parsed->nmid)->toBe('ID1025420912582');
    expect($parsed->acquirerDomain)->toBe('ID.DANA.WWW');
    expect($parsed->merchantCategoryCode)->toBe('8999');
    expect($parsed->currency)->toBe('360');
    expect($parsed->countryCode)->toBe('ID');
    expect($parsed->amountIdr)->toBeNull();
    expect($parsed->crc)->toBe('690B');
});

test('QrisDynamicConverter converts static QRIS into dynamic QRIS with amount, optional fee, and valid CRC16', function () {
    $staticQris = (string) config('qris.static_payload');
    $parser = new QrisParser;
    $converter = new QrisDynamicConverter($parser);

    $dynamic = $converter->convert($staticQris, 175500);

    expect($dynamic)->toStartWith('000201010212');
    expect($dynamic)->toContain('54061755005802ID');
    expect(QrisCrc16::verify($dynamic))->toBeTrue();
    expect($parser->validate($dynamic)['valid'])->toBeTrue();

    $parsed = $parser->parse($dynamic);
    expect($parsed->method)->toBe('dynamic');
    expect($parsed->isDynamic())->toBeTrue();
    expect($parsed->amountIdr)->toBe(175500);
    expect($parsed->merchantName)->toBe('Imayuno Sailox');
    expect($parsed->nmid)->toBe('ID1025420912582');
    expect($parsed->crc)->not->toBe('690B');

    // Fixed convenience fee (Tag 55 = 02, Tag 56 = 2500)
    $withFixedFee = $converter->convert($staticQris, 50000, ['type' => 'fixed', 'value' => 2500]);
    expect(QrisCrc16::verify($withFixedFee))->toBeTrue();
    $parsedFixed = $parser->parse($withFixedFee);
    expect($parsedFixed->amountIdr)->toBe(50000);
    expect($parsedFixed->tipIndicator)->toBe('fixed');
    expect($parsedFixed->tipFixed)->toBe('2500');

    // Percentage convenience fee (Tag 55 = 03, Tag 57 = 0.7)
    $withPctFee = $converter->convert($staticQris, 50000, ['type' => 'percentage', 'value' => 0.7]);
    expect(QrisCrc16::verify($withPctFee))->toBeTrue();
    $parsedPct = $parser->parse($withPctFee);
    expect($parsedPct->tipIndicator)->toBe('percentage');
    expect($parsedPct->tipPercentage)->toBe('0.7');
});

test('ProviderRegistry supports qris driver and resolves QrisPaymentAdapter', function () {
    expect(ProviderRegistry::validateDriver('qris'))->toBe('qris');
    expect(ProviderRegistry::isKnownProvider('qris'))->toBeTrue();

    config()->set('payment.driver', 'qris');
    $adapter = app(PaymentAdapter::class);
    expect($adapter)->toBeInstanceOf(QrisPaymentAdapter::class);
});

test('checkout with QRIS generates dynamic QRIS payload with order total, renders QRIS card, and exposes owner-only JSON endpoint', function () {
    config()->set('payment.driver', 'qris');

    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Album Mini Cloraamine',
        'price_idr' => 42000,
        'stock_on_hand' => 10,
        'stock_reserved' => 0,
    ]);

    $this->actingAs($buyer, 'web');
    $this->post('/keranjang/tambah', [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertRedirect('/keranjang');

    $this->post('/checkout', [
        'payment_method' => 'qris',
        'checkout_key' => (string) Str::uuid(),
        'pickup_date' => Carbon::now('Asia/Makassar')->addDay()->toDateString(),
        'pickup_time' => '11:00',
    ])->assertRedirect();

    $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
    $payment = $order->payments()->firstOrFail();

    expect($order->total_idr)->toBe(84000);
    expect($payment->qr_string)->not->toBeNull();
    expect($payment->qr_string)->toStartWith('000201010212');
    expect($payment->qr_string)->toContain('5405840005802ID');
    expect(QrisCrc16::verify($payment->qr_string))->toBeTrue();
    expect($payment->qr_url)->toBeNull();
    expect($payment->metadata_json['merchant_name'] ?? null)->toBe('Imayuno Sailox');
    expect($payment->metadata_json['nmid'] ?? null)->toBe('ID1025420912582');
    expect($payment->metadata_json['amount_idr'] ?? null)->toBe(84000);

    // Instruction page renders dynamic QRIS card without localhost loopback warning
    $this->get('/pesanan/'.$order->id.'/bayar')
        ->assertOk()
        ->assertSee('QRIS Dinamis')
        ->assertSee('Imayuno Sailox')
        ->assertSee('ID1025420912582')
        ->assertSee('Kota Gorontalo')
        ->assertSee('Rp 84.000')
        ->assertSee($payment->qr_string, false)
        ->assertSee('Unduh Gambar QRIS (PNG)')
        ->assertSee('Salin Payload QRIS')
        ->assertDontSee('alamat aplikasi ini adalah loopback');

    // Dedicated JSON endpoint returns parsed dynamic QRIS metadata for owning buyer
    $this->getJson('/pembayaran/'.$payment->id.'/qris')
        ->assertOk()
        ->assertJson([
            'payment_id' => $payment->id,
            'order_number' => $order->order_number,
            'payment_method' => 'qris',
            'amount_idr' => 84000,
            'qr_string' => $payment->qr_string,
            'valid' => true,
            'qris' => [
                'method' => 'dynamic',
                'is_dynamic' => true,
                'merchant_name' => 'Imayuno Sailox',
                'merchant_city' => 'Kota Gorontalo',
                'nmid' => 'ID1025420912582',
                'amount_idr' => 84000,
            ],
        ]);

    // Other buyer gets 404 on /pembayaran/{payment}/qris
    $this->actingAs($otherBuyer, 'web');
    $this->getJson('/pembayaran/'.$payment->id.'/qris')->assertNotFound();

    // VA payment does not expose a QRIS payload (404)
    $this->actingAs($buyer, 'web');
    $this->post('/keranjang/tambah', [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect('/keranjang');
    $this->post('/checkout', [
        'payment_method' => 'va_bri',
        'checkout_key' => (string) Str::uuid(),
        'pickup_date' => Carbon::now('Asia/Makassar')->addDay()->toDateString(),
        'pickup_time' => '11:00',
    ])->assertRedirect();

    $vaOrder = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
    $vaPayment = $vaOrder->payments()->firstOrFail();
    expect($vaPayment->qr_string)->toBeNull();
    $this->getJson('/pembayaran/'.$vaPayment->id.'/qris')->assertNotFound();

    // Service static asset file exists in public/images/qris/cloraamine-qris-sementara.jpg
    $service = app(QrisDynamicService::class);
    expect(file_exists(public_path(ltrim($service->staticImagePath(), '/'))))->toBeTrue();
});
