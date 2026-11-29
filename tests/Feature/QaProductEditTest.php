<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Stale product edit forms: two admins editing the same product. */
class QaProductEditTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        $this->actingAs(User::where('role', 'owner')->firstOrFail());
        $this->product = Product::orderBy('id')->firstOrFail();
    }

    /** Open the edit page and return what the browser would submit unchanged. */
    private function openForm(): array
    {
        $response = $this->get(route('admin.products.edit', $this->product))->assertOk();
        $product = $response->viewData('product');

        $data = [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'emoji' => $product->emoji,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'is_active' => (int) $product->is_active,
            'is_featured' => (int) $product->is_featured,
            'variants' => $response->viewData('rows')->map(fn ($r) => [
                'id' => $r['id'], 'label' => $r['label'], 'price' => $r['price'], 'compare_price' => $r['compare_price'],
                'low_stock_threshold' => $r['low_stock_threshold'], 'is_active' => (int) $r['is_active'],
            ])->all(),
        ];

        // the hidden field exactly as rendered in the page
        if (preg_match('/name="form_version" value="([^"]*)"/', $response->getContent(), $match)) {
            $data['form_version'] = $match[1];
        }

        return $data;
    }

    private function submit(array $data): TestResponse
    {
        return $this->from(route('admin.products.edit', $this->product))->put(route('admin.products.update', $this->product), $data);
    }

    private function addVariant(array $data, string $label = 'নতুন প্যাকেট', int $stock = 9): array
    {
        $data['variants'][] = ['label' => $label, 'price' => 90, 'low_stock_threshold' => 1, 'is_active' => 1, 'stock' => $stock];

        return $data;
    }

    private function assertRefused(TestResponse $response): void
    {
        $response->assertRedirect(route('admin.products.edit', $this->product))->assertSessionHasErrors('form_version');
    }

    public function test_stale_form_does_not_delete_a_variant_added_by_someone_else(): void
    {
        $a = $this->openForm();
        $this->submit($this->addVariant($this->openForm()))->assertSessionHasNoErrors();
        $added = ProductVariant::where('label', 'নতুন প্যাকেট')->firstOrFail();

        $a['name'] = 'A এর নাম';
        $this->assertRefused($this->submit($a));

        $this->assertModelExists($added);
        $this->assertDatabaseHas('stock_movements', ['product_variant_id' => $added->id, 'quantity' => 9]);
        $this->assertNotSame('A এর নাম', $this->product->fresh()->name);
    }

    public function test_refused_form_keeps_typed_values_and_stays_refused_until_reopened(): void
    {
        $a = $this->openForm();
        $this->submit($this->addVariant($this->openForm()));
        $a['name'] = 'A এর লেখা নাম';
        $a['variants'][0]['price'] = 12345;
        $this->assertRefused($this->submit($a));

        $again = $this->openForm(); // the redirected page, built from old input
        $this->assertSame($a['form_version'], $again['form_version']);
        $this->assertSame(12345, (int) $again['variants'][0]['price']);

        // pressing save again on that page must not get through either
        $this->assertRefused($this->submit($again));
        $this->openForm(); // the browser follows the redirect, which uses up the old input
        $this->assertDatabaseHas('product_variants', ['label' => 'নতুন প্যাকেট']);

        // a freshly opened page works
        $fresh = $this->openForm();
        $fresh['name'] = 'A এর লেখা নাম';
        $this->submit($fresh)->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));
        $this->assertSame('A এর লেখা নাম', $this->product->fresh()->name);
        $this->assertDatabaseHas('product_variants', ['label' => 'নতুন প্যাকেট']);
    }

    public function test_refused_page_shows_the_message_and_typed_text(): void
    {
        $a = $this->openForm();
        $this->submit($this->addVariant($this->openForm()));
        $a['name'] = 'A এর লেখা নাম';

        $this->followingRedirects()->submit($a)->assertOk()
            ->assertSee('আপনার পরিবর্তন সংরক্ষণ করা হয়নি')
            ->assertSee('সর্বশেষ তথ্য নতুন ট্যাবে খুলুন')
            ->assertSee('A এর লেখা নাম');
    }

    public function test_validation_error_round_trip_does_not_make_a_stale_form_fresh(): void
    {
        $a = $this->openForm();
        $this->submit($this->addVariant($this->openForm()));

        // the redirect after a failed save re-renders from old input
        $this->withSession(['_old_input' => array_merge($a, ['name' => ''])]);
        $again = $this->openForm();

        $this->assertSame($a['form_version'], $again['form_version']);
    }

    public function test_stale_form_does_not_overwrite_other_fields_or_images(): void
    {
        $a = $this->openForm();

        $b = $this->openForm();
        $b['description'] = 'B এর বিবরণ';
        $b['variants'][0]['price'] = 777;
        $b['image'] = UploadedFile::fake()->image('b.jpg');
        $this->submit($b)->assertSessionHasNoErrors();
        $image = $this->product->fresh()->image;

        $a['image'] = UploadedFile::fake()->image('a.jpg');
        $a['remove_certificate_image'] = 1;
        $this->assertRefused($this->submit($a));

        $fresh = $this->product->fresh();
        $this->assertSame('B এর বিবরণ', $fresh->description);
        $this->assertSame($image, $fresh->image);
        $this->assertSame(777, (int) $fresh->variants()->first()->price);
        // B's picture is kept and A's upload is not left behind
        $this->assertSame([$image], Storage::disk('public')->allFiles('products'));
    }

    public function test_stale_form_after_someone_removed_a_variant_gets_the_clear_message(): void
    {
        $a = $this->openForm();
        $b = $this->openForm();
        array_pop($b['variants']);
        $this->submit($b)->assertSessionHasNoErrors();

        $this->assertRefused($this->submit($a));
    }

    public function test_stale_form_does_not_reactivate_a_deactivated_product(): void
    {
        $a = $this->openForm();
        $this->product->update(['is_active' => false]);

        $this->assertRefused($this->submit($a));
        $this->assertFalse($this->product->fresh()->is_active);
    }

    public function test_sales_and_stock_movements_do_not_cause_a_conflict(): void
    {
        $a = $this->openForm();
        $variant = $this->product->variants()->first();

        $this->travel(5)->minutes();
        app(StockService::class)->change($variant, 4, 'in');
        app(StockService::class)->change($variant, -2, 'order');
        $this->product->increment('sold_count', 2);
        $stock = $variant->fresh()->stock;

        $a['name'] = 'নতুন নাম';
        $this->submit($a)->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));
        $this->assertSame('নতুন নাম', $this->product->fresh()->name);
        $this->assertSame($stock, $variant->fresh()->stock);
    }

    public function test_normal_editing_in_sequence_works(): void
    {
        $data = $this->addVariant($this->openForm());
        $this->assertArrayHasKey('form_version', $data);
        $this->submit($data)->assertSessionHasNoErrors();

        $data = $this->openForm();
        array_pop($data['variants']);
        $this->submit($data)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('product_variants', ['label' => 'নতুন প্যাকেট']);

        // saving without changing anything, twice
        $this->submit($this->openForm())->assertSessionHasNoErrors();
        $this->submit($this->openForm())->assertSessionHasNoErrors();
    }

    public function test_empty_version_is_treated_as_stale(): void
    {
        $data = $this->openForm();
        $data['form_version'] = '';

        $this->assertRefused($this->submit($data));
    }
}
