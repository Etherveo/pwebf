<?php

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Payments\MidtransPaymentAdapter;
use App\Payments\PaymentAdapter;
use App\Payments\ProviderRegistry;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\Support\MidtransHttpStub as MT_Tests;

require_once __DIR__.'/../Support/MidtransHttpStub.php';

if (! class_exists('Midtrans\\MT_Tests', false)) {
    class_alias(MT_Tests::class, 'Midtrans\\MT_Tests');
}

beforeEach(function () {
    config()->set([
        'payment.driver' => 'midtrans',
        'midtrans.server_key' => bin2hex(random_bytes(32)),
        'midtrans.signature_key' => '',
        'midtrans.client_key' => '',
        'midtrans.is_production' => false,
    ]);
    MT_Tests::$stubHttpResponse = json_encode(['token' => 'snap-test-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token']);
    MT_Tests::$lastHttpRequest = [];
});

afterEach(function () {
    MT_Tests::$lastHttpRequest = [];
    MT_Tests::$stubHttpResponse = '{}';
});

function midtransCheckout($test, string $method = 'qris'): Payment
{
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['price_idr' => 15000, 'stock_on_hand' => 10, 'stock_reserved' => 0]);
    $test->actingAs($buyer);
    $test->post('/keranjang/tambah', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
    $test->post('/checkout', [
        'payment_method' => $method,
        'checkout_key' => (string) Str::uuid(),
        'pickup_date' => now('Asia/Makassar')->addDay()->toDateString(),
        'pickup_time' => '10:00',
    ])->assertRedirect();

    return Payment::where('user_id', $buyer->id)->firstOrFail();
}

function midtransNotice(Payment $payment, string $status = 'settlement', array $overrides = []): array
{
    $payload = array_merge([
        'order_id' => $payment->provider_payment_id,
        'gross_amount' => $payment->amount_idr.'.00',
        'status_code' => '200',
        'transaction_status' => $status,
        'fraud_status' => 'accept',
    ], $overrides);
    $key = config('midtrans.signature_key') ?: config('midtrans.server_key');
    $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$key);
    MT_Tests::$stubHttpResponse = json_encode($payload);

    return $payload;
}

test('Midtrans is registered while manual remains the default configuration', function () {
    expect(ProviderRegistry::validateDriver('midtrans'))->toBe('midtrans');
    expect(ProviderRegistry::adapterClassForProvider('midtrans'))->toBe(MidtransPaymentAdapter::class);
    expect(app(PaymentAdapter::class))->toBeInstanceOf(MidtransPaymentAdapter::class);
    expect(file_get_contents(config_path('payment.php')))->toContain("env('PAYMENT_DRIVER', 'manual')");
});

test('Snap SDK creates and persists a sandbox transaction for each supported method', function (string $method, string $channel) {
    $payment = midtransCheckout($this, $method);
    $request = MT_Tests::$lastHttpRequest;
    expect($request['url'])->toBe('https://app.sandbox.midtrans.com/snap/v1/transactions');
    expect($request['data_hash']['transaction_details'])->toBe(['order_id' => $payment->id, 'gross_amount' => 30000]);
    expect($request['data_hash']['enabled_payments'])->toBe([$channel]);
    expect($request['data_hash']['callbacks'])->toBe([
        'finish' => route('pembayaran.hasil', $payment),
        'unfinish' => route('pesanan.bayar', $payment->order),
        'error' => route('pembayaran.show', $payment),
    ]);
    $expiry = $request['data_hash']['expiry'];
    expect($expiry['unit'])->toBe('minutes');
    expect(Carbon::parse($expiry['start_time'])->addMinutes($expiry['duration'])->timestamp)->toBe($payment->expires_at->timestamp);
    expect($payment->snap_token)->toBe('snap-test-token');
    expect($payment->provider_payment_id)->toBe($payment->id);
    expect($payment->payment_url)->toBe('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token');
    expect($payment->qr_string)->toBeNull();
    expect(app(PaymentService::class)->instructionFor($payment)->qr)->toBeNull();
    $this->get('/pesanan/'.$payment->order_id.'/bayar')->assertRedirect($payment->payment_url);
    $this->getJson('/pembayaran/'.$payment->id.'/qris')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/pesanan/'.$payment->order_id.'/bayar')->assertNotFound();
})->with([
    ['qris', 'other_qris'], ['dana', 'dana'], ['gopay', 'gopay'],
    ['va_bri', 'bri_va'], ['va_bca', 'bca_va'], ['va_bni', 'bni_va'],
]);

test('valid notifications map status through existing payment and stock services', function (string $external, string $internal, string $orderStatus, int $stock, int $reserved) {
    $payment = midtransCheckout($this);
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, $external))
        ->assertOk()->assertJson(['payment_status' => $internal, 'order_status' => $orderStatus]);
    $product = $payment->order->items->first()->product->fresh();
    expect($product->stock_on_hand)->toBe($stock);
    expect($product->stock_reserved)->toBe($reserved);
})->with([
    ['settlement', 'paid', 'dibayar', 8, 0], ['capture', 'paid', 'dibayar', 8, 0],
    ['pending', 'pending', 'menunggu_pembayaran', 10, 2],
    ['deny', 'failed', 'menunggu_pembayaran', 10, 2],
    ['cancel', 'cancelled', 'dibatalkan', 10, 0],
    ['expire', 'expired', 'kedaluwarsa', 10, 0],
]);

test('wrong missing or malformed signatures fail closed', function () {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment);
    foreach (['', str_repeat('0', 128), ['invalid']] as $signature) {
        $this->postJson('/api/v1/webhooks/payments/midtrans', [...$payload, 'signature_key' => $signature])->assertUnauthorized();
    }
    unset($payload['signature_key']);
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertUnauthorized();
    config()->set('midtrans.server_key', '');
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment))->assertUnauthorized();
    expect($payment->fresh()->status)->toBe('pending');
    expect($payment->order->fresh()->status)->toBe('menunggu_pembayaran');
    expect($payment->transitions()->count())->toBe(1);
});

test('notification uses the separate signature secret after server key rotation', function () {
    config()->set('midtrans.signature_key', bin2hex(random_bytes(32)));
    $payment = midtransCheckout($this, 'dana');
    $payload = midtransNotice($payment);
    config()->set('midtrans.server_key', bin2hex(random_bytes(32)));
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)
        ->assertOk()->assertJson(['payment_status' => 'paid']);
    expect(MT_Tests::$lastHttpRequest['server_key'])->toBe(config('midtrans.server_key'));
});

test('configured signature secret rejects server key signatures without falling back', function () {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment);
    config()->set('midtrans.signature_key', bin2hex(random_bytes(32)));
    MT_Tests::$lastHttpRequest = [];
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertUnauthorized();
    expect($payment->fresh()->status)->toBe('pending');
    expect(MT_Tests::$lastHttpRequest)->toBe([]);
});

test('Snap status verification uses the stored token instead of the Core API order endpoint', function () {
    $payment = midtransCheckout($this, 'dana');
    $payload = midtransNotice($payment);
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertOk()->assertJson(['payment_status' => 'paid']);
    expect(MT_Tests::$lastHttpRequest['url'])->toBe('https://app.sandbox.midtrans.com/snap/v1/transactions/snap-test-token/status');
    expect(app(PaymentAdapter::class)->getPaymentStatus($payment->id)->status)->toBe('paid');
    expect(MT_Tests::$lastHttpRequest['url'])->toBe('https://app.sandbox.midtrans.com/snap/v1/transactions/snap-test-token/status');
});

test('payments without a Snap token retain Core API status lookup', function () {
    $payment = midtransCheckout($this);
    $payment->update(['snap_token' => null]);
    midtransNotice($payment);
    expect(app(PaymentAdapter::class)->getPaymentStatus($payment->id)->status)->toBe('paid');
    expect(MT_Tests::$lastHttpRequest['url'])->toBe('https://api.sandbox.midtrans.com/v2/'.$payment->provider_payment_id.'/status');
});

test('Snap status with mismatched identity or amount cannot approve a notification', function (array $overrides) {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment);
    MT_Tests::$stubHttpResponse = json_encode(array_merge($payload, $overrides));
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertUnprocessable();
    expect($payment->fresh()->status)->toBe('pending');
    expect($payment->transitions()->count())->toBe(1);
})->with([['overrides' => ['order_id' => 'another-order']], ['overrides' => ['gross_amount' => '1.00']]]);

test('signed mismatched amounts unknown status and other providers are rejected', function () {
    $payment = midtransCheckout($this);
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, overrides: ['gross_amount' => '1.00']))->assertUnprocessable();
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, overrides: ['gross_amount' => '30000.50']))->assertUnprocessable();
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, 'unknown'))->assertUnprocessable();
    $payment->update(['provider' => 'manual']);
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment))->assertNotFound();
    expect($payment->fresh()->status)->toBe('pending');
});

test('capture with fraud challenge cannot mark a payment paid', function () {
    $payment = midtransCheckout($this);
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, 'capture', ['fraud_status' => 'challenge']))
        ->assertOk()->assertJson(['payment_status' => 'pending']);
});

test('a signed notification cannot forge a transaction status absent from its signature', function () {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment, 'pending');
    $payload['transaction_status'] = 'settlement';
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertUnprocessable();
    expect($payment->fresh()->status)->toBe('pending');
});

test('gateway verification failure does not change payment or reserved stock', function () {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment);
    MT_Tests::$stubHttpResponse = '{"status_code":"503"}';
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertUnprocessable();
    expect($payment->fresh()->status)->toBe('pending');
    expect($payment->transitions()->count())->toBe(1);
    expect($payment->order->items->first()->product->fresh()->stock_reserved)->toBe(2);
});

test('duplicate notification is idempotent and final statuses cannot change', function () {
    $payment = midtransCheckout($this);
    $payload = midtransNotice($payment);
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertOk();
    $this->postJson('/api/v1/webhooks/payments/midtrans', $payload)->assertOk()->assertJson(['result' => 'already_processed']);
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment, 'expire'))->assertConflict();
    expect($payment->transitions()->count())->toBe(2);
    expect($payment->order->items->first()->product->fresh()->stock_on_hand)->toBe(8);
});

test('a late settlement follows existing expiry rules', function () {
    $payment = midtransCheckout($this);
    $this->travel(31)->minutes();
    $this->postJson('/api/v1/webhooks/payments/midtrans', midtransNotice($payment))->assertOk()->assertJson(['payment_status' => 'expired']);
});

test('production mode or a malformed gateway response rolls checkout back', function (bool $production, string $response) {
    config()->set('midtrans.is_production', $production);
    MT_Tests::$stubHttpResponse = $response;
    $buyer = User::factory()->create();
    $product = Product::factory()->create(['stock_on_hand' => 10, 'stock_reserved' => 0]);
    $this->actingAs($buyer)->post('/keranjang/tambah', ['product_id' => $product->id, 'quantity' => 2]);
    $this->post('/checkout', [
        'payment_method' => 'qris', 'checkout_key' => (string) Str::uuid(),
        'pickup_date' => now('Asia/Makassar')->addDay()->toDateString(), 'pickup_time' => '10:00',
    ])->assertSessionHasErrors('payment_method');
    expect(Order::count())->toBe(0);
    expect(Payment::count())->toBe(0);
    expect($product->fresh()->stock_reserved)->toBe(0);
    expect(Cart::where('user_id', $buyer->id)->firstOrFail()->items()->count())->toBe(1);
})->with([[true, '{}'], [false, '{}'], [false, '{"token":"test","redirect_url":"https://example.org/snap/test"}'], [false, '{"status_code":"503"}']]);
