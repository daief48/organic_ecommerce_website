<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    /** Double click or a second admin on a stale page must not undo the approval. */
    public function test_approving_a_review_twice_keeps_it_approved(): void
    {
        $review = Review::create(['product_id' => Product::first()->id, 'user_id' => $this->user('customer')->id, 'rating' => 5, 'is_approved' => false]);
        $this->actingAs($this->user('manager'));

        $this->get(route('admin.reviews.index'))->assertSee('name="approved" value="1"', false);
        $this->patch(route('admin.reviews.approve', $review), ['approved' => 1]);
        $this->patch(route('admin.reviews.approve', $review), ['approved' => 1]);
        $this->assertTrue($review->fresh()->is_approved);

        $this->get(route('admin.reviews.index'))->assertSee('name="approved" value="0"', false);
        $this->patch(route('admin.reviews.approve', $review), ['approved' => 0]);
        $this->patch(route('admin.reviews.approve', $review), ['approved' => 0]);
        $this->assertFalse($review->fresh()->is_approved);
    }

    /** The "total" on a product's stock card is the whole product, not just the rows the filter shows. */
    public function test_stock_card_total_ignores_the_list_filter(): void
    {
        $product = Product::firstOrFail();
        $product->variants()->delete();
        $product->variants()->create(['label' => 'কম', 'price' => 10, 'stock' => 2, 'low_stock_threshold' => 5]);
        $product->variants()->create(['label' => 'বেশি', 'price' => 20, 'stock' => 100, 'low_stock_threshold' => 5]);

        $response = $this->actingAs($this->user('stock'))
            ->get(route('admin.stock.index', ['level' => 'low', 'q' => $product->name]))->assertOk();

        $response->assertSee('<b>'.bn(102).'</b><span>মোট</span>', false);
    }

    public function test_phone_search_accepts_bengali_digits(): void
    {
        $order = Order::create([
            'order_number' => 'IMQA1', 'customer_name' => 'রহিম', 'phone' => '01799887766', 'address' => 'বাড়ি ১, রোড ২, ধানমন্ডি, ঢাকা',
            'delivery_zone_id' => DeliveryZone::first()->id, 'subtotal' => 100, 'total' => 100, 'status' => 'pending',
        ]);
        $customer = $this->user('customer');
        $customer->update(['phone' => '01799887755']);
        $this->actingAs($this->user('manager'));

        $this->get(route('admin.orders.index', ['q' => '০১৭৯৯৮৮৭৭৬৬']))->assertSee($order->order_number);
        $this->get(route('admin.orders.index', ['q' => '+88 01799-887766']))->assertSee($order->order_number);
        $this->get(route('admin.orders.index', ['q' => 'রহিম']))->assertSee($order->order_number);
        $this->get(route('admin.orders.index', ['q' => '-']))->assertDontSee($order->order_number);
        $this->get(route('admin.customers.index', ['q' => '০১৭৯৯৮৮৭৭৫৫']))
            ->assertViewHas('customers', fn ($list) => $list->pluck('id')->all() === [$customer->id]);
    }

    /** Dashboard and customer list both say "registered in the last 30 days", so they must agree. */
    public function test_new_customer_count_matches_the_dashboard(): void
    {
        $this->travelTo(now()->setTime(15, 0));
        User::where('role', 'customer')->update(['created_at' => now()->subYear()]);
        // 29 calendar days back is inside the window, 30 days back is outside it, whatever the hour
        foreach (['01600000001' => today()->subDays(29)->setTime(1, 0), '01600000002' => today()->subDays(30)->setTime(20, 0)] as $phone => $at) {
            User::create(['name' => 'ক', 'phone' => $phone, 'password' => 'password', 'role' => 'customer'])
                ->forceFill(['created_at' => $at])->save();
        }
        $this->actingAs($this->user('manager'));

        $this->get(route('admin.dashboard'))->assertViewHas('newCustomers', 1);
        $this->get(route('admin.customers.index'))->assertViewHas('stats', fn ($stats) => $stats['recent'] === 1);
    }
}
