<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaStorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2026-11-27 10:00:00');
    }

    private function customer(): User
    {
        return User::where('role', 'customer')->firstOrFail();
    }

    /** The header search box echoes ?q= on every page. */
    public function test_array_search_parameter_does_not_break_other_pages(): void
    {
        foreach (['home', 'about', 'contact', 'cart.index'] as $route) {
            $this->get(route($route).'?q[]=x')->assertOk();
        }
        $this->get(route('products.show', 'guava').'?q[a]=x')->assertOk();
    }

    public function test_removing_the_only_item_of_the_last_wishlist_page_does_not_show_an_empty_list(): void
    {
        $this->actingAs($user = $this->customer());
        $user->wishlist()->attach(Product::orderBy('id')->take(13)->pluck('id'));
        $oldest = Product::orderBy('id')->firstOrFail();
        $secondPage = route('wishlist.index', ['page' => 2]);

        // the oldest product is alone on page 2
        $this->from($secondPage)->post(route('wishlist.toggle', $oldest))->assertRedirect($secondPage);

        $this->followingRedirects()->get($secondPage)
            ->assertOk()
            ->assertDontSee('তালিকাটি এখনো খালি')
            ->assertSee('পছন্দের তালিকা থেকে সরানো হয়েছে।') // the message survives the extra redirect
            ->assertSee(Product::orderBy('id')->skip(1)->firstOrFail()->name);
    }

    public function test_a_page_past_the_end_of_the_product_list_goes_to_the_last_page(): void
    {
        $target = $this->get(route('products.index', ['page' => 9, 'sort' => 'popular']))->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('sort=popular', $target);
        $this->assertStringEndsWith('page=2', $target);
        $this->get($target)->assertOk()->assertDontSee('কোনো পণ্য পাওয়া যায়নি');

        // no results at all stays a normal "nothing found" page
        $this->get(route('products.index', ['q' => 'nothing-matches-this', 'page' => 3]))
            ->assertRedirect(route('products.index', ['q' => 'nothing-matches-this', 'page' => 1]));
        $this->get(route('products.index', ['q' => 'nothing-matches-this', 'page' => 1]))
            ->assertOk()->assertSee('কোনো পণ্য পাওয়া যায়নি');
    }

    /** Browsers count a line break as one character in maxlength but submit it as two (CRLF). */
    public function test_line_breaks_count_as_one_character_in_long_text(): void
    {
        $text = fn (int $length) => str_repeat("ক\r\n", 10).str_repeat('ক', $length - 20);

        $this->post(route('contact.send'), ['name' => 'করিম', 'phone' => '01711222333', 'message' => $text(2000)])
            ->assertSessionHasNoErrors();
        $this->assertSame(2000, mb_strlen(ContactMessage::sole()->message));

        $product = Product::where('slug', 'guava')->firstOrFail();
        $user = $this->customer();
        $order = Order::create([
            'order_number' => 'QA1', 'user_id' => $user->id, 'customer_name' => $user->name, 'phone' => $user->phone,
            'address' => 'ঢাকা', 'subtotal' => 180, 'total' => 180, 'status' => 'completed',
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $product->variants()->first()->id,
            'product_name' => $product->name, 'variant_label' => '১ কেজি', 'price' => 180, 'quantity' => 1, 'line_total' => 180,
        ]);

        $this->actingAs($user)->post(route('reviews.store', $product), ['rating' => 5, 'comment' => $text(1000)])
            ->assertSessionHasNoErrors();
        $this->assertSame(1000, mb_strlen(Review::sole()->comment));

        // still limited, and odd input is still rejected rather than crashing
        $this->post(route('reviews.store', $product), ['rating' => 5, 'comment' => $text(1001)])->assertSessionHasErrors('comment');
        $this->post(route('contact.send'), ['name' => 'করিম', 'phone' => '01711222333', 'message' => ['x']])->assertSessionHasErrors('message');
    }

    public function test_home_offers_never_advertise_a_zero_percent_discount(): void
    {
        // ৳ 1 off ৳ 321 rounds to 0%
        \App\Models\ProductVariant::query()->update(['compare_price' => null]);
        Product::where('slug', 'tomato')->firstOrFail()->variants()->first()->update(['price' => 60, 'compare_price' => 80]);
        Product::where('slug', 'guava')->firstOrFail()->variants()->first()->update(['price' => 320, 'compare_price' => 321]);

        $offers = $this->get(route('home'))->assertOk()->viewData('offers');

        $this->assertNotEmpty($offers);
        foreach ($offers as $offer) {
            $this->assertGreaterThan(0, $offer->discountPercent());
        }
    }
}
