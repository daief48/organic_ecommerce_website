<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->seed(DemoSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::create($attributes + [
            'order_number' => 'T'.uniqid(), 'customer_name' => 'পরীক্ষা', 'phone' => '01811111111', 'address' => 'ঢাকা',
            'subtotal' => 500, 'total' => 560, 'delivery_fee' => 60, 'status' => 'pending',
        ]);
        $variant = ProductVariant::with('product')->firstOrFail();
        $order->items()->create([
            'product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'product_name' => $variant->product->name,
            'variant_label' => $variant->label, 'price' => 500, 'quantity' => 1, 'line_total' => 500,
        ]);

        return $order;
    }

    public function test_every_page_renders(): void
    {
        $owner = $this->user('owner');
        $order = Order::firstOrFail();
        $message = ContactMessage::create(['name' => 'ক', 'phone' => '01800000000', 'message' => 'হ্যালো']);
        $this->actingAs($owner);

        foreach ([
            route('admin.dashboard'), route('admin.orders.index'),
            route('admin.orders.index', ['status' => 'completed', 'q' => 'IMD', 'from' => '2000-01-01', 'to' => '2100-01-01']),
            route('admin.orders.show', $order), route('admin.orders.invoice', $order),
            route('admin.customers.index', ['q' => '017']), route('admin.customers.show', $this->user('customer')),
            route('admin.staff.index'), route('admin.staff.create'), route('admin.staff.edit', $this->user('manager')),
            route('admin.reports.index'), route('admin.reports.index', ['period' => 'weekly']), route('admin.reports.index', ['period' => 'monthly']),
            route('admin.settings.edit'), route('admin.messages.index'), route('admin.messages.index', ['filter' => 'unread']),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->patch(route('admin.messages.read', $message))->assertRedirect();
        $this->assertTrue($message->fresh()->is_read);
        $this->delete(route('admin.messages.destroy', $message))->assertRedirect();
        $this->assertModelMissing($message);
        $this->get(route('admin.customers.show', $owner))->assertNotFound();
    }

    public function test_role_restrictions(): void
    {
        $this->actingAs($this->user('manager'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->actingAs($this->user('delivery'))->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($this->user('customer'))->get(route('delivery.index'))->assertForbidden();
    }

    public function test_order_workflow_assignment_and_payment(): void
    {
        $this->actingAs($this->user('manager'));
        $order = $this->order(['payment_method' => 'bkash', 'payment_status' => 'pending_verification', 'transaction_id' => 'ABC123']);
        $rider = $this->user('delivery');

        $this->patch(route('admin.orders.status', $order), ['status' => 'completed'])->assertSessionHas('error');
        // an unverified bKash payment can not be confirmed
        $this->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertSessionHas('error');
        $this->patch(route('admin.orders.payment', $order))->assertSessionHas('success');
        $this->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->assertSame('confirmed', $order->fresh()->status);

        $this->patch(route('admin.orders.assign', $order), ['delivery_user_id' => $this->user('manager')->id])->assertSessionHasErrors('delivery_user_id');
        $this->patch(route('admin.orders.assign', $order), ['delivery_user_id' => $rider->id])->assertSessionHas('success');
        $this->assertSame($rider->id, (int) $order->fresh()->delivery_user_id);

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->patch(route('admin.orders.payment', $this->order()))->assertSessionHas('error');
    }

    public function test_rider_sees_and_completes_only_own_orders(): void
    {
        $rider = $this->user('delivery');
        Order::query()->delete();
        $mine = $this->order(['status' => 'out_for_delivery', 'delivery_user_id' => $rider->id, 'order_number' => 'MINE1']);
        $packing = $this->order(['status' => 'packing', 'delivery_user_id' => $rider->id]);
        $other = $this->order(['status' => 'out_for_delivery', 'order_number' => 'OTHER1']);
        $this->actingAs($rider);

        $this->get(route('delivery.index'))->assertOk()->assertSee('MINE1')->assertDontSee('OTHER1');
        $this->get(route('delivery.index', ['tab' => 'done']))->assertOk();
        $this->get(route('delivery.show', $mine))->assertOk()->assertSee('tel:01811111111', false)->assertSee(money(560));
        $this->get(route('delivery.show', $other))->assertForbidden();
        $this->patch(route('delivery.status', $other), ['action' => 'complete'])->assertForbidden();

        $this->patch(route('delivery.status', $mine), ['action' => 'cancelled'])->assertSessionHasErrors('action');
        $this->patch(route('delivery.status', $packing), ['action' => 'complete'])->assertSessionHas('error');
        $this->assertSame('packing', $packing->fresh()->status);

        $this->patch(route('delivery.status', $mine), ['action' => 'note', 'note' => 'ফোন ধরছেন না'])->assertSessionHas('success');
        $this->assertSame('out_for_delivery', $mine->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $mine->id, 'note' => 'ডেলিভারি সমস্যা: ফোন ধরছেন না']);

        $this->patch(route('delivery.status', $mine), ['action' => 'complete'])->assertRedirect(route('delivery.index'));
        $this->assertSame('completed', $mine->fresh()->status);
        $this->assertSame('paid', $mine->fresh()->payment_status);
    }

    public function test_staff_guards(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner);
        $base = ['name' => 'নতুন', 'phone' => '01911111111', 'role' => 'stock', 'is_active' => '1'];

        $this->post(route('admin.staff.store'), $base)->assertSessionHasErrors('password');
        $this->post(route('admin.staff.store'), ['role' => 'customer', 'password' => 'secret123'] + $base)->assertSessionHasErrors('role');
        $this->post(route('admin.staff.store'), $base + ['password' => 'secret123'])->assertRedirect(route('admin.staff.index'));

        $new = User::where('phone', '01911111111')->firstOrFail();
        $this->assertTrue($new->is_active);

        // phone numbers are normalised so that phone login works
        $this->post(route('admin.staff.store'), ['phone' => '+880 1922-222222', 'password' => 'secret123'] + $base)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['phone' => '01922222222']);
        $this->put(route('admin.staff.update', $new), ['phone' => '০১৯৩৩৩৩৩৩৩৩'] + $base)->assertSessionHasNoErrors();
        $this->assertSame('01933333333', $new->fresh()->phone);

        $hash = $new->password;
        $this->put(route('admin.staff.update', $new), ['name' => 'বদল', 'password' => ''] + $base)->assertSessionHas('success');
        $this->assertSame($hash, $new->fresh()->password);

        $self = ['name' => $owner->name, 'phone' => $owner->phone, 'role' => 'owner', 'is_active' => '1'];
        $this->put(route('admin.staff.update', $owner), ['role' => 'manager'] + $self)->assertSessionHas('error');
        $this->put(route('admin.staff.update', $owner), ['is_active' => '0'] + $self)->assertSessionHas('error');
        $this->delete(route('admin.staff.destroy', $owner))->assertSessionHas('error');
        $this->assertSame('owner', $owner->fresh()->role);
        $this->assertTrue($owner->fresh()->is_active);

        $customer = $this->user('customer');
        $this->get(route('admin.staff.edit', $customer))->assertForbidden();
        $this->put(route('admin.staff.update', $customer), $base)->assertForbidden();
        $this->delete(route('admin.staff.destroy', $customer))->assertForbidden();
        $this->assertModelExists($customer);

        $this->delete(route('admin.staff.destroy', $new))->assertSessionHas('success');
        $this->assertModelMissing($new);
    }

    public function test_sales_count_only_completed_orders_by_completion_date_and_csv_is_safe(): void
    {
        Order::query()->delete();
        $this->order(['status' => 'completed', 'completed_at' => '2026-03-10 12:00:00', 'total' => 700]);
        $this->order(['status' => 'pending', 'total' => 999]);
        $evil = $this->order(['status' => 'completed', 'completed_at' => '2026-03-11 12:00:00', 'total' => 300]);
        $evil->items()->update(['product_name' => '=HYPERLINK("x")']);
        $this->actingAs($this->user('owner'));
        $range = ['from' => '2026-03-01', 'to' => '2026-03-31'];

        $this->get(route('admin.reports.index', $range))->assertOk()->assertViewHas('totalSales', 1000.0)->assertViewHas('completedOrders', 2);

        // March 2026 starts on a Sunday, so it spans five Saturday-based weeks.
        foreach (['daily' => 31, 'weekly' => 5, 'monthly' => 1] as $period => $count) {
            $this->get(route('admin.reports.index', $range + ['period' => $period]))
                ->assertViewHas('rows', fn ($rows) => $rows->count() === $count && $rows->sum('amount') == 1000);
        }

        $csv = $this->get(route('admin.reports.export', $range + ['type' => 'products']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
        $this->assertStringContainsString('2026-03-10', $this->get(route('admin.reports.export', $range))->assertOk()->streamedContent());
        $this->get(route('admin.reports.export', $range + ['type' => 'stock']))->assertOk()->streamedContent();
        $this->get(route('admin.reports.index', ['from' => '2026-04-01', 'to' => '2026-03-01']))->assertSessionHasErrors('from');
    }

    public function test_settings_and_logo_upload(): void
    {
        $this->actingAs($this->user('owner'));
        // never overwrite the real logo from a test
        $realPublic = public_path();
        $public = storage_path('framework/testing/public-'.uniqid());
        File::ensureDirectoryExists($public);
        $this->app->usePublicPath($public);

        try {
            $this->put(route('admin.settings.update'), [
                'shop_name' => 'নতুন নাম', 'free_delivery_above' => '', 'bkash_number' => '01700-111111',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
            ])->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success');

            $this->assertFileExists($public.'/images/logo.png');
            $this->assertSame('নতুন নাম', Setting::get('shop_name'));
            $this->assertSame('0', Setting::get('free_delivery_above'));

            $this->put(route('admin.settings.update'), ['shop_name' => 'x', 'logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])
                ->assertSessionHasErrors('logo');
        } finally {
            $this->app->usePublicPath($realPublic);
            File::deleteDirectory($public);
        }
    }
}
