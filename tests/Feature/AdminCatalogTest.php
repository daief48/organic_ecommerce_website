<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Banner;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function productData(Product $product, array $override = []): array
    {
        return array_merge([
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'is_active' => 1,
            'variants' => $product->variants()->get()->map(fn ($v) => [
                'id' => $v->id, 'label' => $v->label, 'price' => $v->price, 'low_stock_threshold' => 5, 'is_active' => 1,
            ])->all(),
        ], $override);
    }

    public function test_all_pages_render(): void
    {
        Review::create(['product_id' => Product::first()->id, 'user_id' => $this->user('customer')->id, 'rating' => 4, 'comment' => 'ভালো']);
        $this->actingAs($this->user('manager'));

        $urls = [];
        foreach (['categories' => Category::first(), 'products' => Product::first(), 'coupons' => Coupon::first(), 'banners' => Banner::first(), 'zones' => DeliveryZone::first()] as $name => $model) {
            $urls[] = route("admin.$name.index", ['q' => 'a', 'status' => 'active']);
            $urls[] = route("admin.$name.index");
            $urls[] = route("admin.$name.create");
            $urls[] = route("admin.$name.edit", $model);
        }
        $urls[] = route('admin.products.index', ['flag' => 'low', 'category' => Category::first()->id]);
        $urls[] = route('admin.reviews.index', ['q' => 'ভালো', 'status' => 'pending', 'rating' => 4]);
        $urls[] = route('admin.stock.index', ['level' => 'low', 'q' => 'মধু']);
        $urls[] = route('admin.stock.index', ['level' => 'out']);
        $urls[] = route('admin.stock.history', ['type' => 'in', 'from' => '2026-01-01', 'to' => '2026-12-31', 'q' => 'মধু']);

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_access_by_role(): void
    {
        $this->actingAs($this->user('stock'));
        $this->get(route('admin.stock.index'))->assertOk()->assertDontSee(route('admin.products.index'));
        $this->get(route('admin.stock.history'))->assertOk();
        foreach (['products', 'categories', 'coupons', 'banners', 'zones', 'reviews'] as $name) {
            $this->get(route("admin.$name.index"))->assertForbidden();
        }

        $this->actingAs($this->user('customer'))->get(route('admin.stock.index'))->assertForbidden();
    }

    public function test_product_create_update_delete_with_images_and_stock_log(): void
    {
        $this->actingAs($this->user('owner'));
        $data = [
            'category_id' => Category::first()->id,
            'name' => '🍯',
            'is_active' => 1,
            'is_seasonal' => 1,
            'season_start_month' => 11,
            'season_end_month' => 2,
            'image' => UploadedFile::fake()->image('a.jpg'),
            'certificate_image' => UploadedFile::fake()->image('c.png'),
            'variants' => [3 => ['label' => '১ কেজি', 'price' => 500, 'compare_price' => 600, 'low_stock_threshold' => 2, 'is_active' => 1, 'stock' => 7]],
        ];

        $this->post(route('admin.products.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));

        $product = Product::latest('id')->first();
        $this->assertStringStartsWith('product-', $product->slug);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertExists($product->certificate_image);
        $variant = $product->variants()->first();
        $this->assertSame(7, $variant->stock);
        $this->assertDatabaseHas('stock_movements', ['product_variant_id' => $variant->id, 'type' => 'in', 'quantity' => 7, 'balance_after' => 7]);

        // replacing an image removes the old file; submitted stock for an existing variant is ignored
        $old = $product->image;
        $update = $this->productData($product, ['image' => UploadedFile::fake()->image('b.jpg')]);
        $update['variants'][0]['stock'] = 999;
        $this->put(route('admin.products.update', $product), $update)->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $product->refresh();
        Storage::disk('public')->assertExists($product->image);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(1, StockMovement::where('product_variant_id', $variant->id)->count());

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($product->image);
        Storage::disk('public')->assertMissing($product->certificate_image);
    }

    public function test_variant_ownership_removal_and_validation(): void
    {
        $this->actingAs($this->user('owner'));
        [$product, $other] = Product::with('variants')->orderBy('id')->take(2)->get()->all();

        $data = $this->productData($product);
        $data['variants'][0]['id'] = $other->variants->first()->id;
        $this->put(route('admin.products.update', $product), $data)->assertSessionHasErrors('variants.0.id');
        $this->assertSame($other->id, $other->variants->first()->fresh()->product_id);

        $data = $this->productData($product);
        $data['variants'][0]['compare_price'] = 1;
        $this->from(route('admin.products.edit', $product))->put(route('admin.products.update', $product), $data)->assertSessionHasErrors('variants.0.compare_price');
        // the form re-renders from old input
        $this->get(route('admin.products.edit', $product))->assertOk();

        $this->put(route('admin.products.update', $product), $this->productData($product, ['slug' => $other->slug]))->assertSessionHasErrors('slug');

        [$ordered, $unused] = [$product->variants[0], $product->variants[1]];
        $order = Order::create(['order_number' => 'T1', 'customer_name' => 'x', 'phone' => '01800000000', 'address' => 'x', 'subtotal' => 1, 'total' => 1]);
        $order->items()->create(['product_id' => $product->id, 'product_variant_id' => $ordered->id, 'product_name' => 'x', 'variant_label' => 'x', 'price' => 1, 'quantity' => 1, 'line_total' => 1]);

        $this->put(route('admin.products.update', $product), $this->productData($product, [
            'variants' => [['label' => 'নতুন', 'price' => 10, 'low_stock_threshold' => 1, 'is_active' => 1]],
        ]))->assertSessionHasNoErrors();

        $this->assertFalse($ordered->fresh()->is_active);
        $this->assertModelMissing($unused);

        $this->delete(route('admin.products.destroy', $product));
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_category_slug_and_delete_guard(): void
    {
        $this->actingAs($this->user('owner'));
        $used = Product::first()->category;
        $this->delete(route('admin.categories.destroy', $used))->assertSessionHas('error');
        $this->assertModelExists($used);

        $this->post(route('admin.categories.store'), ['name' => 'Honey', 'color' => '#ffffff'])->assertSessionHasNoErrors();
        $category = Category::latest('id')->first();
        $this->assertSame('honey-2', $category->slug);
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_stock_adjustments_are_logged(): void
    {
        $this->actingAs($this->user('stock'));
        $variant = Product::first()->variants()->first();
        $start = $variant->stock;
        $url = route('admin.stock.adjust', $variant);

        $this->post($url, ['mode' => 'add', 'quantity' => 5, 'note' => 'চালান'])->assertSessionHas('success');
        $this->post($url, ['mode' => 'remove', 'quantity' => 2])->assertSessionHas('success');
        $this->assertSame($start + 3, $variant->fresh()->stock);
        $this->post($url, ['mode' => 'set', 'quantity' => 1])->assertSessionHas('success');
        $this->assertSame(1, $variant->fresh()->stock);
        $this->post($url, ['mode' => 'remove', 'quantity' => 2])->assertSessionHas('error');
        $this->post($url, ['mode' => 'set', 'quantity' => 1])->assertSessionHas('error');
        $this->post($url, ['mode' => 'add', 'quantity' => 0])->assertSessionHasErrors('quantity');

        $this->assertSame(['in', 'out', 'adjust'], StockMovement::where('product_variant_id', $variant->id)->orderBy('id')->pluck('type')->all());
        $this->get(route('admin.stock.history', ['variant' => $variant->id]))->assertOk()->assertSee('চালান');
    }

    public function test_active_coupon_filter_lists_only_usable_coupons(): void
    {
        Coupon::query()->delete();
        $make = fn (string $code, array $extra = []) => Coupon::create(array_merge(['code' => $code, 'type' => 'fixed', 'value' => 5, 'min_order' => 0, 'is_active' => true], $extra));
        $make('OPEN');
        $make('TODAY', ['starts_at' => today(), 'ends_at' => today(), 'usage_limit' => 2, 'used_count' => 1]);
        $make('OFF', ['is_active' => false]);
        $make('LATER', ['starts_at' => today()->addDay()]);
        $make('OVER', ['ends_at' => today()->subDay()]);
        $make('USEDUP', ['usage_limit' => 2, 'used_count' => 2]);

        $this->actingAs($this->user('manager'))->get(route('admin.coupons.index', ['status' => 'active']))
            ->assertViewHas('coupons', fn ($coupons) => $coupons->pluck('code')->sort()->values()->all() === ['OPEN', 'TODAY'])
            ->assertViewHas('stats', fn ($stats) => $stats['active'] === 2);
    }

    public function test_coupon_banner_zone_and_review_actions(): void
    {
        $this->actingAs($this->user('manager'));

        $this->post(route('admin.coupons.store'), ['code' => 'big', 'type' => 'percent', 'value' => 101])->assertSessionHasErrors('value');
        $this->post(route('admin.coupons.store'), ['code' => 'big', 'type' => 'fixed', 'value' => 101, 'starts_at' => '2026-12-02', 'ends_at' => '2026-12-01'])->assertSessionHasErrors('ends_at');
        $this->post(route('admin.coupons.store'), ['code' => 'welcome10', 'type' => 'fixed', 'value' => 5])->assertSessionHasErrors('code');
        $this->post(route('admin.coupons.store'), ['code' => 'new5', 'type' => 'fixed', 'value' => 5, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('coupons', ['code' => 'NEW5']);

        foreach (['javascript:alert(1)', 'JavaScript://x', 'data:text/html,x', '//evil.test', '/\\evil.test', 'products'] as $link) {
            $this->post(route('admin.banners.store'), ['title' => 't', 'link' => $link])->assertSessionHasErrors('link');
        }
        foreach (['/products?category=honey', 'https://example.test/a'] as $link) {
            $this->post(route('admin.banners.store'), ['title' => 't', 'link' => $link])->assertSessionHasNoErrors();
        }

        $this->post(route('admin.zones.store'), ['name' => 'নতুন', 'fee' => 80, 'is_active' => 1])->assertSessionHasNoErrors();
        $zone = DeliveryZone::latest('id')->first();
        $this->put(route('admin.zones.update', $zone), ['name' => 'নতুন', 'fee' => 90])->assertSessionHasNoErrors();
        $this->assertFalse($zone->fresh()->is_active);
        $this->delete(route('admin.zones.destroy', $zone));
        $this->assertModelMissing($zone);

        $review = Review::create(['product_id' => Product::first()->id, 'user_id' => $this->user('customer')->id, 'rating' => 5]);
        $this->patch(route('admin.reviews.approve', $review));
        $this->assertTrue($review->fresh()->is_approved);
        $this->patch(route('admin.reviews.approve', $review));
        $this->assertFalse($review->fresh()->is_approved);
        $this->delete(route('admin.reviews.destroy', $review));
        $this->assertModelMissing($review);
    }
}
