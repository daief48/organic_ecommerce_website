<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        // these tests cover plain checkout; the advance rules live in FraudProtectionTest
        \App\Models\Setting::put('advance_cod_above', '0');
    }

    /** The test app is reused between requests; drop the per-request cart cache like a real request would. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function variant(int $stock = 10, int $price = 600): ProductVariant
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('slug', 'sundarban-honey'))->firstOrFail();
        $variant->update(['stock' => $stock, 'price' => $price]);

        return $variant;
    }

    private function customer(): User
    {
        return User::where('phone', '01700000005')->firstOrFail();
    }

    private function otherCustomer(): User
    {
        return User::create(['name' => 'অন্য গ্রাহক', 'phone' => '01911111111', 'password' => 'password', 'role' => 'customer', 'is_active' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'করিম',
            'phone' => '01812345678',
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা',
            'delivery_zone_id' => DeliveryZone::where('fee', 60)->value('id'),
            'payment_method' => 'cod',
        ];
    }

    private function placeOrder(ProductVariant $variant, int $quantity = 2, array $overrides = []): Order
    {
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => $quantity]);
        $response = $this->post(route('checkout.store'), $this->payload($overrides));
        $order = Order::latest('id')->firstOrFail();
        $response->assertRedirect(route('checkout.success', $order));

        return $order;
    }

    public function test_add_update_and_remove_cart_items(): void
    {
        $variant = $this->variant();

        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHas('success');
        $this->assertSame([$variant->id => 2], session('cart'));
        $this->get(route('cart.index'))->assertOk()->assertSee($variant->product->name);

        $this->patch(route('cart.update', $variant->id), ['quantity' => 3]);
        $this->assertSame(3, session('cart')[$variant->id]);

        $this->delete(route('cart.remove', $variant->id));
        $this->assertSame([], session('cart'));
        $this->get(route('cart.index'))->assertOk()->assertSee('আপনার কার্ট খালি');
    }

    public function test_over_stock_is_rejected(): void
    {
        $variant = $this->variant(stock: 3);

        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 4])->assertSessionHas('error');
        $this->assertNull(session('cart'));

        // stock drops after the item is already in the cart
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 3]);
        $variant->update(['stock' => 1]);

        $this->get(route('cart.index'))->assertOk();
        $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_guest_order_reduces_stock_and_normalises_bengali_phone(): void
    {
        $variant = $this->variant(stock: 10);
        $this->post(route('cart.add'), ['variant_id' => $variant->id]);
        $this->get(route('checkout.index'))->assertOk()->assertSee('অর্ডার নিশ্চিত করুন');

        $order = $this->placeOrder($variant, 1, ['phone' => '+৮৮০১৮১২-৩৪৫৬৭৮']);

        $this->assertSame('01812345678', $order->phone);
        $this->assertNull($order->user_id);
        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertSame(1260.0, (float) $order->total); // 2 x 600 + 60
        $this->assertNull(session('cart'));
        $this->get(route('checkout.success', $order))->assertOk()->assertSee($order->order_number);
    }

    public function test_free_delivery_and_mobile_wallet_rules(): void
    {
        $variant = $this->variant(price: 800);
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 2]);

        $this->post(route('checkout.store'), $this->payload(['payment_method' => 'bkash']))->assertSessionHasErrors('transaction_id');
        $this->post(route('checkout.store'), $this->payload(['phone' => '12345']))->assertSessionHasErrors('phone');

        $this->post(route('checkout.store'), $this->payload(['payment_method' => 'bkash', 'transaction_id' => 'TRX12345AB']));
        $order = Order::firstOrFail();

        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertSame('pending_verification', $order->payment_status);
        $this->assertSame('TRX12345AB', $order->transaction_id);
    }

    public function test_coupon_apply_and_remove(): void
    {
        $variant = $this->variant(price: 600);
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 1]);

        $this->post(route('cart.coupon'), ['code' => 'NOPE'])->assertSessionHas('error');
        $this->post(route('cart.coupon'), ['code' => 'HONEY50'])->assertSessionHas('error'); // needs 800
        $this->post(route('cart.coupon'), ['code' => 'welcome10'])->assertSessionHas('success');
        $this->get(route('cart.index'))->assertOk()->assertSee('WELCOME10')->assertSee(money(540));

        $this->delete(route('cart.coupon.remove'));
        $this->assertNull(session('coupon'));

        $this->post(route('cart.coupon'), ['code' => 'WELCOME10']);
        $this->post(route('checkout.store'), $this->payload());
        $order = Order::firstOrFail();

        $this->assertSame(60.0, (float) $order->discount);
        $this->assertSame('WELCOME10', $order->coupon_code);
        $this->assertSame(1, Coupon::where('code', 'WELCOME10')->value('used_count'));
    }

    public function test_success_page_is_private(): void
    {
        $order = $this->placeOrder($this->variant());

        $this->flushSession();
        $this->get(route('checkout.success', $order))->assertNotFound();
        $this->actingAs($this->customer())->get(route('checkout.success', $order))->assertNotFound();
    }

    public function test_tracking_needs_matching_number_and_phone(): void
    {
        $order = $this->placeOrder($this->variant());

        $this->get(route('track.index'))->assertOk();
        $this->get(route('track.index', ['order_number' => $order->order_number, 'phone' => '01999999999']))
            ->assertOk()->assertSee('কোনো অর্ডার পাওয়া যায়নি')->assertDontSee($order->items->first()->product_name);
        $this->get(route('track.index', ['order_number' => strtolower($order->order_number), 'phone' => '০১৮১২৩৪৫৬৭৮']))
            ->assertOk()->assertSee($order->items->first()->product_name)->assertDontSee($order->address);
    }

    public function test_customer_cancel_restores_stock_only_while_pending(): void
    {
        $variant = $this->variant(stock: 10);
        $this->actingAs($this->customer());
        $order = $this->placeOrder($variant, 4);
        $this->assertSame(6, $variant->fresh()->stock);

        $this->get(route('account.index'))->assertOk()->assertSee($order->order_number);
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('অর্ডার বাতিল করুন');
        $this->post(route('account.orders.cancel', $order))->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);
        $this->get(route('account.orders.show', $order))->assertOk()->assertDontSee('অর্ডার বাতিল করুন');

        // a second cancel must not restock again
        $this->post(route('account.orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame(10, $variant->fresh()->stock);

        $confirmed = $this->placeOrder($variant, 1);
        $confirmed->update(['status' => 'confirmed']);
        $this->post(route('account.orders.cancel', $confirmed))->assertSessionHas('error');
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_other_users_cannot_view_or_cancel_an_order(): void
    {
        $this->actingAs($this->customer());
        $order = $this->placeOrder($this->variant());

        $this->flushSession();
        $this->actingAs($this->otherCustomer());
        $this->get(route('account.orders.show', $order))->assertNotFound();
        $this->post(route('account.orders.cancel', $order))->assertNotFound();
        $this->get(route('checkout.success', $order))->assertNotFound();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_login_by_phone_or_email_keeps_cart_and_is_rate_limited(): void
    {
        $variant = $this->variant();
        $this->get(route('login'))->assertOk();
        $this->post(route('cart.add'), ['variant_id' => $variant->id]);

        $this->post(route('login.attempt'), ['login' => '০১৭০০০০০০০৫', 'password' => 'password'])->assertRedirect(route('account.index'));
        $this->assertAuthenticatedAs($this->customer());
        $this->assertSame([$variant->id => 1], session('cart'));

        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['login' => 'OWNER@imayra.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['login' => '01700000005', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->post(route('login.attempt'), ['login' => '01700000005', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->customer()->update(['is_active' => false]);

        $this->post(route('login.attempt'), ['login' => '01700000005', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_register_creates_customer_without_claiming_guest_orders(): void
    {
        $order = $this->placeOrder($this->variant());
        $this->get(route('register'))->assertOk();

        $this->post(route('register.store'), [
            'name' => 'নতুন', 'phone' => '01812345678', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'owner',
        ])->assertRedirect(route('account.index'));

        $this->assertSame('customer', User::where('phone', '01812345678')->value('role'));
        $this->assertNull($order->fresh()->user_id);
    }

    public function test_profile_and_password_update(): void
    {
        $this->actingAs($this->customer());

        $this->put(route('account.profile'), ['name' => 'নতুন নাম', 'phone' => '01700000001'])->assertSessionHasErrors('phone');
        $this->put(route('account.profile'), ['name' => 'নতুন নাম', 'phone' => '01700000005', 'role' => 'owner'])->assertSessionHasNoErrors();
        $this->assertSame('customer', $this->customer()->role);

        $new = ['password' => 'newpass123', 'password_confirmation' => 'newpass123'];
        $this->put(route('account.password'), ['current_password' => 'wrong'] + $new)->assertSessionHasErrors('current_password');
        $this->put(route('account.password'), ['current_password' => 'password'] + $new)->assertSessionHasNoErrors();
        $this->assertTrue(password_verify('newpass123', $this->customer()->password));
    }
}
