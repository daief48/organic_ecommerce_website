<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QaCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed();
        Setting::put('advance_cod_above', '0');
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function variant(int $price = 600): ProductVariant
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('slug', 'sundarban-honey'))->firstOrFail();
        $variant->update(['stock' => 100, 'price' => $price]);

        return $variant;
    }

    private function zone(): DeliveryZone
    {
        return DeliveryZone::where('fee', 60)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'করিম',
            'phone' => '01812345678',
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা',
            'delivery_zone_id' => $overrides['delivery_zone_id'] ?? $this->zone()->id,
            'payment_method' => 'cod',
        ];
    }

    /** The totals the checkout page posts back, per zone. */
    private function quoted(): array
    {
        $html = $this->get(route('checkout.index'))->assertOk()->getContent();
        preg_match_all('/name="quoted\[(\d+)\]" value="([\d.]+)"/', $html, $matches);

        return array_combine($matches[1], $matches[2]);
    }

    public function test_an_order_is_not_charged_a_total_different_from_the_one_on_the_page(): void
    {
        $variant = $this->variant(600);
        $this->post(route('cart.add'), ['variant_id' => $variant->id]);
        $quoted = $this->quoted();
        $this->assertSame('660.00', $quoted[$this->zone()->id] ?? null);

        // staff change the price while the customer is filling in the form
        $variant->update(['price' => 700]);
        $this->post(route('checkout.store'), $this->payload(['quoted' => $quoted]))
            ->assertRedirect(route('checkout.index'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // the zone fee changes
        $quoted = $this->quoted();
        $this->zone()->update(['fee' => 90]);
        $zoneId = DeliveryZone::where('fee', 90)->value('id'); // the same zone, new fee
        $this->post(route('checkout.store'), $this->payload(['quoted' => $quoted, 'delivery_zone_id' => $zoneId]))->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // after seeing the new total it goes through
        $this->post(route('checkout.store'), $this->payload(['quoted' => $this->quoted(), 'delivery_zone_id' => $zoneId]))->assertSessionHasNoErrors();
        $this->assertSame(790.0, (float) Order::firstOrFail()->total);
    }

    public function test_a_coupon_the_page_did_not_apply_does_not_refuse_the_order(): void
    {
        $variant = $this->variant(600);
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('cart.coupon'), ['code' => 'HONEY50'])->assertSessionHas('success'); // needs 800
        $this->patch(route('cart.update', $variant->id), ['quantity' => 1]);

        $this->post(route('checkout.store'), $this->payload(['quoted' => $this->quoted()]))->assertSessionMissing('error');

        $order = Order::firstOrFail();
        $this->assertSame(660.0, (float) $order->total);
        $this->assertNull($order->coupon_code);
        $this->assertSame(0, (int) Coupon::where('code', 'HONEY50')->value('used_count'));
    }

    public function test_a_coupon_that_dies_after_the_page_was_shown_still_refuses(): void
    {
        $this->post(route('cart.add'), ['variant_id' => $this->variant()->id]);
        $this->post(route('cart.coupon'), ['code' => 'WELCOME10']);
        $quoted = $this->quoted();
        Coupon::where('code', 'WELCOME10')->update(['is_active' => false]);

        $this->post(route('checkout.store'), $this->payload(['quoted' => $quoted]))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertNull(session('coupon'));
    }

    public function test_products_of_a_hidden_category_can_not_be_ordered(): void
    {
        $variant = $this->variant();
        $this->post(route('cart.add'), ['variant_id' => $variant->id]);
        $variant->product->category->update(['is_active' => false]);

        $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->get(route('cart.index'))->assertSee('পণ্যটি এখন পাওয়া যাচ্ছে না')->assertDontSee('পরিমাণ কমান।');

        $this->delete(route('cart.remove', $variant->id));
        $this->post(route('cart.add'), ['variant_id' => $variant->id])->assertSessionHas('error');
        $this->assertSame([], session('cart'));
    }

    public function test_a_deleted_variant_does_not_stay_in_the_cart_count(): void
    {
        $variant = $this->variant();
        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'quantity' => 3]);
        $variant->delete();
        $this->app->forgetScopedInstances();

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_the_cart_does_not_promise_free_delivery_just_below_the_limit(): void
    {
        Setting::put('free_delivery_above', '1500');
        $variant = $this->variant(1495);
        $this->post(route('cart.add'), ['variant_id' => $variant->id]);

        $this->get(route('cart.index'))->assertDontSee('আপনি ফ্রি ডেলিভারি পাচ্ছেন')->assertSee('এর পণ্য নিলে ডেলিভারি ফ্রি');

        $variant->update(['price' => 1500]);
        $this->get(route('cart.index'))->assertSee('আপনি ফ্রি ডেলিভারি পাচ্ছেন');
    }

    public function test_checkout_falls_back_to_a_zone_when_the_chosen_one_was_switched_off(): void
    {
        $this->post(route('cart.add'), ['variant_id' => $this->variant()->id]);
        $gone = $this->zone();
        $gone->update(['is_active' => false]);
        $first = DeliveryZone::active()->firstOrFail();

        $this->withSession(['_old_input' => ['delivery_zone_id' => $gone->id]])
            ->get(route('checkout.index'))->assertOk()->assertSee('zone: '.$first->id.',', false);
    }

    private function placed(): Order
    {
        $this->post(route('cart.add'), ['variant_id' => $this->variant()->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->payload());

        return Order::firstOrFail();
    }

    public function test_a_later_note_does_not_move_the_time_a_step_was_reached(): void
    {
        $this->travelTo(now()->setTime(9, 15));
        $order = $this->placed();
        $reached = bn_date(now(), true);

        $this->travelTo(now()->addDays(2)->setTime(17, 45));
        $order->histories()->create(['status' => 'pending', 'note' => 'অগ্রিম যাচাই করা হয়েছে']);

        $html = view('shop.partials.timeline', ['order' => $order->load('histories')])->render();
        $this->assertStringContainsString($reached, $html);
        $this->assertStringNotContainsString(bn_date(now(), true), $html);
    }

    public function test_cancelling_does_not_overwrite_sales_made_meanwhile(): void
    {
        $order = $this->placed();
        $product = $order->items->first()->product;
        $before = (int) $product->fresh()->sold_count;

        // another checkout sells 5 while the cancel is working on the product
        $done = false;
        DB::listen(function ($query) use (&$done, $product) {
            if (! $done && preg_match('/^(select \* from|update) "products"/', $query->sql)) {
                $done = true;
                DB::table('products')->where('id', $product->id)->increment('sold_count', 5);
            }
        });
        app(OrderService::class)->changeStatus($order, 'cancelled');

        $this->assertTrue($done);
        $this->assertSame($before - 2 + 5, (int) $product->fresh()->sold_count);
    }
}
