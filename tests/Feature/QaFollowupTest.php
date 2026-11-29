<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class QaFollowupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function order(array $attributes = []): Order
    {
        return Order::create($attributes + [
            'order_number' => 'IM1'.Str::upper(Str::random(8)), 'customer_name' => 'করিম', 'phone' => '01812345678',
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা', 'subtotal' => 600, 'total' => 660, 'delivery_fee' => 60,
            'payment_method' => 'cod', 'payment_status' => 'unpaid', 'status' => 'pending',
        ]);
    }

    public function test_array_query_parameters_do_not_crash_admin_lists(): void
    {
        $this->actingAs($this->user('owner'));
        foreach (['products', 'categories', 'coupons', 'zones', 'banners', 'orders', 'customers', 'reviews'] as $name) {
            $this->get(route("admin.$name.index").'?q[]=1&category[]=1&status[]=1')->assertOk();
        }
        $this->get(route('admin.stock.index').'?q[]=1&category[]=1&level[]=1')->assertOk();
    }

    public function test_a_huge_variant_number_is_not_found_instead_of_crashing(): void
    {
        $this->delete('/cart/99999999999999999999')->assertNotFound();
        $this->patch('/cart/99999999999999999999', ['quantity' => 1])->assertNotFound();
    }

    public function test_checkout_is_locked_per_session(): void
    {
        $route = Route::getRoutes()->getByName('checkout.store');

        $this->assertNotNull($route->locksFor(), 'two checkouts of one cart must not run side by side');
    }

    public function test_signed_in_pages_are_not_kept_by_the_browser(): void
    {
        $this->actingAs($this->user('customer'));

        $this->assertStringContainsString('no-store', $this->get(route('account.index'))->headers->get('Cache-Control'));
    }

    public function test_the_rate_limit_page_is_in_bengali(): void
    {
        $this->assertStringContainsString('৪২৯', view('errors.429')->render());
    }

    public function test_a_second_identical_submit_is_not_a_server_error(): void
    {
        Route::middleware('web')->post('/_dup', fn () => User::create(['name' => 'x', 'phone' => '01700000001', 'password' => 'password', 'role' => 'customer']));

        $this->from('/register')->post('/_dup')->assertRedirect('/register')->assertSessionHas('error');
    }

    public function test_unverified_payment_filter_lists_only_those_orders(): void
    {
        $waiting = $this->order(['payment_method' => 'bkash', 'payment_status' => 'pending_verification', 'transaction_id' => 'WAIT123456']);
        $this->order();

        $this->actingAs($this->user('manager'))->get(route('admin.orders.index', ['payment' => 'unverified']))
            ->assertOk()->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$waiting->id]);
    }

    public function test_a_disabled_rider_stays_listed_on_their_order(): void
    {
        $rider = $this->user('delivery');
        $order = $this->order(['status' => 'confirmed', 'delivery_user_id' => $rider->id]);
        $rider->update(['is_active' => false]);

        $this->actingAs($this->user('manager'))->get(route('admin.orders.show', $order))
            ->assertOk()->assertViewHas('riders', fn ($riders) => $riders->contains('id', $rider->id));
    }

    public function test_calls_can_not_be_logged_on_a_closed_order(): void
    {
        $order = $this->order(['status' => 'cancelled']);

        $this->actingAs($this->user('manager'))->patch(route('admin.orders.call', $order), ['call_status' => 'confirmed'])->assertSessionHas('error');
        $this->assertNull($order->fresh()->call_status);
    }

    public function test_tracking_accepts_bengali_digits_in_the_order_number(): void
    {
        $this->order(['order_number' => 'IM1099ABCD']);

        $this->get(route('track.index', ['order_number' => 'IM১০৯৯ABCD', 'phone' => '01812345678']))
            ->assertOk()->assertViewHas('order', fn ($order) => $order?->order_number === 'IM1099ABCD');
    }
}
