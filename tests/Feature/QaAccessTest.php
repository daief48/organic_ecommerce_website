<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class QaAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function make(string $role, array $attributes = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attributes + [
            'name' => 'U'.$n, 'phone' => sprintf('017%08d', $n), 'password' => 'password123', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function order(array $attributes = []): Order
    {
        return Order::create($attributes + [
            'order_number' => 'T'.strtoupper(uniqid()), 'customer_name' => 'পরীক্ষা', 'phone' => '01811111111', 'address' => 'ঢাকা',
            'subtotal' => 500, 'total' => 560, 'delivery_fee' => 60, 'status' => 'pending',
        ]);
    }

    /** Later history rows (rider notes, payment checks) must not move the time a step was reached. */
    public function test_timeline_keeps_the_time_a_status_was_first_reached(): void
    {
        $customer = $this->make('customer');
        $order = $this->order(['user_id' => $customer->id, 'status' => 'out_for_delivery']);
        $this->travelTo('2026-11-01 09:15:00');
        $order->histories()->create(['status' => 'out_for_delivery']);
        $this->travelTo('2026-11-03 17:45:00');
        $order->histories()->create(['status' => 'out_for_delivery', 'note' => 'ডেলিভারি সমস্যা: ফোন ধরেননি']);
        $this->travelBack();

        $reached = bn_date(new \DateTime('2026-11-01 09:15:00'), true);
        $noted = bn_date(new \DateTime('2026-11-03 17:45:00'), true);

        $this->actingAs($customer)->get(route('account.orders.show', $order))->assertOk()->assertSee($reached)->assertDontSee($noted);
        $this->get(route('track.index', ['order_number' => $order->order_number, 'phone' => $order->phone]))
            ->assertOk()->assertSee($reached)->assertDontSee($noted);
    }

    /** A password reset by the owner must end "remember me" logins on the staff member's devices. */
    public function test_owner_password_reset_rotates_remember_token(): void
    {
        $owner = $this->make('owner');
        $rider = $this->make('delivery');
        $rider->forceFill(['remember_token' => 'old-token'])->save();
        $payload = ['name' => $rider->name, 'phone' => $rider->phone, 'role' => 'delivery', 'is_active' => '1'];

        $this->actingAs($owner)->put(route('admin.staff.update', $rider), $payload + ['password' => ''])->assertSessionHasNoErrors();
        $this->assertSame('old-token', $rider->fresh()->remember_token);

        $this->put(route('admin.staff.update', $rider), $payload + ['password' => 'brand-new-pass'])->assertSessionHasNoErrors();
        $this->assertNotSame('old-token', $rider->fresh()->remember_token);
        $this->assertTrue(password_verify('brand-new-pass', $rider->fresh()->password));
    }

    public function test_access_sweep_over_every_route(): void
    {
        $users = [];
        foreach (['owner', 'manager', 'stock', 'delivery', 'customer'] as $role) {
            $users[$role] = $this->make($role);
        }
        $users['guest'] = null;

        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            $middleware = $route->gatherMiddleware();
            if (! $name || ! in_array('auth', $middleware, true)) {
                continue;
            }
            $allowed = null;
            foreach ($middleware as $m) {
                if (is_string($m) && str_starts_with($m, 'role:')) {
                    $allowed = explode(',', substr($m, 5));
                }
            }
            // every panel route must carry a role restriction
            if (str_starts_with($name, 'admin.') || str_starts_with($name, 'delivery.')) {
                $this->assertNotNull($allowed, $name);
            }

            $url = '/'.preg_replace('/\{[^}]+\}/', '999999', $route->uri());
            $method = $route->methods()[0];

            foreach ($users as $role => $user) {
                Auth::forgetGuards();
                if ($user) {
                    $this->actingAs($user);
                }
                if ($name === 'logout') {
                    continue;
                }
                $response = $this->call($method, $url);
                $checked++;
                $status = $response->getStatusCode();

                if (! $user) {
                    $response->assertRedirect(route('login'));
                } elseif ($allowed && ! in_array($role, $allowed, true)) {
                    // unknown ids give 404 before the role check; either way nothing is served
                    $this->assertContains($status, [403, 404], "$role $method $url");
                } else {
                    $this->assertNotContains($status, [403, 500], "$role $method $url");
                }
            }
        }
        $this->assertGreaterThan(300, $checked);
    }

    public function test_other_peoples_orders_and_staff_records_are_out_of_reach(): void
    {
        $owner = $this->make('owner');
        $customer = $this->make('customer');
        $other = $this->make('customer');
        $rider = $this->make('delivery');
        $order = $this->order(['user_id' => $other->id, 'status' => 'out_for_delivery', 'delivery_user_id' => $this->make('delivery')->id]);

        $this->actingAs($customer);
        $this->get(route('account.orders.show', $order))->assertNotFound();
        $this->post(route('account.orders.cancel', $order))->assertNotFound();

        $this->actingAs($rider);
        $this->get(route('delivery.show', $order))->assertForbidden();
        $this->patch(route('delivery.status', $order), ['action' => 'complete'])->assertForbidden();
        $this->assertSame('out_for_delivery', $order->fresh()->status);

        $this->actingAs($this->make('manager'));
        $this->put(route('admin.staff.update', $owner), ['name' => 'x'])->assertForbidden();
        $this->delete(route('admin.staff.destroy', $owner))->assertForbidden();

        $this->actingAs($owner);
        $this->get(route('admin.staff.edit', $customer))->assertForbidden();
        $this->delete(route('admin.staff.destroy', $customer))->assertForbidden();
        $this->delete(route('admin.staff.destroy', $owner))->assertSessionHas('error');
        $self = ['name' => $owner->name, 'phone' => $owner->phone, 'role' => 'manager', 'is_active' => '1'];
        $this->put(route('admin.staff.update', $owner), $self)->assertSessionHas('error');
        $this->put(route('admin.staff.update', $owner), ['role' => 'owner', 'is_active' => '0'] + $self)->assertSessionHas('error');
        $this->assertSame('owner', $owner->fresh()->role);
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_register_profile_login_throttle_and_deactivation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'নতুন', 'phone' => '+৮৮০১৯১২-৩৪৫৬৭৮', 'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'owner', 'is_active' => 0,
        ])->assertRedirect(route('account.index'));
        $user = User::where('phone', '01912345678')->firstOrFail();
        $this->assertSame('customer', $user->role);

        $this->put(route('account.profile'), ['name' => 'ক', 'phone' => $user->phone, 'role' => 'owner'])->assertSessionHasNoErrors();
        $this->assertSame('customer', $user->fresh()->role);
        $this->get(route('account.index'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['login' => $user->phone, 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->post(route('login.attempt'), ['login' => $user->phone, 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $this->post(route('login.attempt'), ['login' => $user->phone, 'password' => 'password123'])->assertRedirect(route('account.index'));

        $user->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->get(route('account.index'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.attempt'), ['login' => $user->phone, 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
