<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2026-11-27 10:00:00');
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function customer(): User
    {
        return User::where('role', 'customer')->firstOrFail();
    }

    private function completedOrder(User $user, Product $product, string $status = 'completed'): void
    {
        $variant = $product->variants()->first();
        $order = Order::create([
            'order_number' => 'T'.uniqid(), 'user_id' => $user->id, 'customer_name' => $user->name, 'phone' => $user->phone,
            'address' => 'ঢাকা', 'subtotal' => $variant->price, 'total' => $variant->price, 'status' => $status,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $variant->id, 'product_name' => $product->name,
            'variant_label' => $variant->label, 'price' => $variant->price, 'quantity' => 1, 'line_total' => $variant->price,
        ]);
    }

    /** Slugs of the products listed for a query string. */
    private function listed(array $query): array
    {
        return $this->get(route('products.index', $query))->assertOk()->viewData('products')->pluck('slug')->all();
    }

    public function test_public_pages_render(): void
    {
        foreach (['home', 'products.index', 'about', 'contact'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('home'))
            ->assertSee('খাঁটি প্রাকৃতিক মধু')
            ->assertSee('চলমান অফার')
            ->assertSee('হোম ডেলিভারি');

        $this->get(route('products.show', 'sundarban-honey'))
            ->assertOk()
            ->assertSee('name="variant_id"', false)
            ->assertSee('সুন্দরবন, সাতক্ষীরা')
            ->assertDontSee('আপনার মতামত দিন');
    }

    public function test_home_works_with_several_or_no_banners_and_rejects_script_links(): void
    {
        Banner::create(['title' => 'দ্বিতীয় ব্যানার', 'link' => 'javascript:alert(1)']);
        $this->get(route('home'))->assertOk()->assertSee('দ্বিতীয় ব্যানার')->assertDontSee('javascript:alert', false);

        Banner::query()->delete();
        $this->get(route('home'))->assertOk()->assertSee('মৌ খামার থেকে সরাসরি');
    }

    public function test_listing_search_filters_and_sorting(): void
    {
        $this->assertSame(['pure-ghee'], $this->listed(['q' => 'গাওয়া', 'category' => 'honey', 'min' => 400, 'max' => 500]));
        $this->assertEqualsCanonicalizing(['guava', 'seasonal-mango'], $this->listed(['category' => 'fruits']));
        // mango is out of season in November
        $this->assertSame(['guava'], $this->listed(['category' => 'fruits', 'stock' => 1]));
        $this->assertEqualsCanonicalizing(['sundarban-honey', 'mustard-honey', 'pure-ghee', 'mixed-nuts'], $this->listed(['offer' => 1]));
        $this->assertSame('tomato', $this->listed(['sort' => 'price_asc'])[0]);
        $this->assertSame('seasonal-mango', $this->listed(['sort' => 'price_desc', 'category' => 'fruits'])[0]);
        $this->assertSame('sundarban-honey', $this->listed(['sort' => 'popular'])[0]);

        $this->get(route('products.index', ['q' => 'nothing-matches-this']))->assertOk()->assertSee('কোনো পণ্য পাওয়া যায়নি');
        // malformed input must not break the page
        $this->get('/products?q[]=1&min[]=2&sort=bad&category[]=x')->assertOk();
    }

    public function test_search_suggestions(): void
    {
        $slugs = fn (array $query) => collect($this->getJson(route('search.suggest', $query))->assertOk()->json('products'))
            ->map(fn ($p) => basename($p['url']))->all();

        // empty box: best sellers and categories
        $this->assertSame('sundarban-honey', $slugs([])[0]);
        $this->assertCount(5, $slugs([]));
        $this->getJson(route('search.suggest'))->assertJsonStructure(['categories' => [['name', 'url']], 'products' => [['name', 'url', 'price', 'emoji', 'color']]]);

        $this->assertContains('pure-ghee', $slugs(['q' => 'গাওয়া']));
        $this->assertSame([], $slugs(['q' => '%%%']));
        $this->getJson('/search/suggest?q[]=x')->assertOk();

        $this->product('pure-ghee')->update(['is_active' => false]);
        $this->assertNotContains('pure-ghee', $slugs(['q' => 'গাওয়া']));
    }

    public function test_inactive_products_and_categories_are_hidden(): void
    {
        $this->product('sundarban-honey')->update(['is_active' => false]);
        Category::where('slug', 'fruits')->update(['is_active' => false]);

        $this->get(route('products.show', 'sundarban-honey'))->assertNotFound()->assertSee('পাতাটি পাওয়া যায়নি');
        $this->get(route('products.show', 'guava'))->assertNotFound();
        $this->assertNotContains('sundarban-honey', $this->listed(['sort' => 'popular']));
        $this->assertSame([], $this->listed(['category' => 'fruits']));
        $this->get(route('home'))->assertDontSee('সুন্দরবনের খলিশা মধু')->assertDontSee('দেশি পেয়ারা');
    }

    public function test_out_of_season_and_expired_products_can_not_be_ordered(): void
    {
        $this->get(route('products.show', 'seasonal-mango'))
            ->assertOk()->assertSee('এখন এই পণ্যের মৌসুম নয়')->assertDontSee('name="quantity"', false);

        $this->product('pure-ghee')->update(['expiry_date' => today()->subDay()]);
        $this->get(route('products.show', 'pure-ghee'))
            ->assertOk()->assertSee('মেয়াদ শেষ হয়ে গেছে')->assertDontSee('name="quantity"', false);
    }

    public function test_only_buyers_with_a_completed_order_can_review(): void
    {
        $product = $this->product('litchi-honey');
        $user = $this->customer();
        $url = route('reviews.store', $product);

        $this->post($url, ['rating' => 5])->assertRedirect(route('login'));
        $this->actingAs($user)->post($url, ['rating' => 5])->assertForbidden();

        $this->completedOrder($user, $product, 'pending');
        $this->post($url, ['rating' => 5])->assertForbidden();

        $this->completedOrder($user, $product);
        $this->get(route('products.show', $product))->assertSee('আপনার মতামত দিন');
        $this->post($url, ['rating' => 9])->assertSessionHasErrors('rating');
        $this->post($url, ['rating' => 4, 'comment' => 'ভালো মধু'])->assertSessionHasNoErrors()->assertRedirect();
        $this->get(route('products.show', $product))->assertSee('অনুমোদনের অপেক্ষায়');

        Review::where('user_id', $user->id)->update(['is_approved' => true]);
        $this->post($url, ['rating' => 2, 'comment' => 'বদলানো মত']);

        $this->assertSame(1, Review::where('product_id', $product->id)->count());
        $this->assertDatabaseHas('reviews', ['product_id' => $product->id, 'rating' => 2, 'is_approved' => false]);
    }

    public function test_only_approved_reviews_are_public(): void
    {
        $product = $this->product('guava');
        $review = Review::create(['product_id' => $product->id, 'user_id' => $this->customer()->id, 'rating' => 5, 'comment' => 'গোপন মতামত']);

        $this->get(route('products.show', $product))->assertDontSee('গোপন মতামত');
        $this->get(route('home'))->assertDontSee('গোপন মতামত');

        $review->update(['is_approved' => true]);
        $this->get(route('products.show', $product))->assertSee('গোপন মতামত');
        $this->get(route('home'))->assertSee('গোপন মতামত');
    }

    public function test_wishlist_toggle(): void
    {
        $product = $this->product('guava');

        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->actingAs($user = $this->customer());
        $this->get(route('wishlist.index'))->assertOk()->assertSee('তালিকাটি এখনো খালি');

        $this->post(route('wishlist.toggle', $product))->assertRedirect();
        $this->assertTrue($user->wishlist()->whereKey($product->id)->exists());
        $this->get(route('wishlist.index'))->assertSee($product->name);

        $product->update(['is_active' => false]);
        $this->get(route('wishlist.index'))->assertDontSee($product->name);
        $this->post(route('wishlist.toggle', $product))->assertRedirect(); // removing is allowed
        $this->assertFalse($user->wishlist()->whereKey($product->id)->exists());
        $this->post(route('wishlist.toggle', $product))->assertNotFound(); // adding a hidden one is not
    }

    public function test_contact_form_saves_message_and_shows_bengali_errors(): void
    {
        $this->post(route('contact.send'), [])->assertSessionHasErrors(['name' => 'নাম দেওয়া আবশ্যক।', 'phone', 'message']);

        $this->post(route('contact.send'), ['name' => 'করিম', 'phone' => '০১৭১১-২২২৩৩৩', 'message' => 'মধু চাই'])
            ->assertSessionHasNoErrors()->assertRedirect(route('contact'));

        $this->assertSame('01711-222333', ContactMessage::sole()->phone);
    }

    public function test_error_pages_render(): void
    {
        foreach ([403, 404, 419, 500] as $code) {
            $this->assertStringContainsString('Imayra', view("errors.$code")->render());
        }
    }
}
