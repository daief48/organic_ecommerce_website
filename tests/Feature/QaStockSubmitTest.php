<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class QaStockSubmitTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('role', 'stock')->firstOrFail());
        $this->variant = Product::first()->variants()->first();
        $this->variant->update(['stock' => 20]);
    }

    private function adjust(array $data, ?ProductVariant $variant = null)
    {
        return $this->post(route('admin.stock.adjust', $variant ?? $this->variant), $data);
    }

    private function movements(?ProductVariant $variant = null): int
    {
        return StockMovement::where('product_variant_id', ($variant ?? $this->variant)->id)->count();
    }

    public function test_the_same_submission_is_applied_once(): void
    {
        $before = $this->movements();

        foreach (['add' => 25, 'remove' => 15] as $mode => $expected) {
            $data = ['mode' => $mode, 'quantity' => $mode === 'add' ? 5 : 10, 'note' => 'চালান', 'submission' => "form-$mode"];
            $this->adjust($data)->assertSessionHas('success');
            // the browser shows the answer to the repeat, so it must not look like a failure
            $this->adjust($data)->assertSessionHas('success', fn ($m) => str_contains($m, 'আগেই') && str_contains($m, bn($expected)));
            $this->assertSame($expected, $this->variant->fresh()->stock);
        }

        $this->assertSame($before + 2, $this->movements());
    }

    public function test_a_new_submission_with_the_same_numbers_is_applied(): void
    {
        $this->adjust(['mode' => 'add', 'quantity' => 5, 'submission' => 'first']);
        $this->adjust(['mode' => 'add', 'quantity' => 5, 'submission' => 'second']);
        $this->assertSame(30, $this->variant->fresh()->stock);

        // back button, then a changed amount: this is a different instruction
        $this->adjust(['mode' => 'add', 'quantity' => 1, 'submission' => 'second']);
        $this->assertSame(31, $this->variant->fresh()->stock);

        $other = Product::first()->variants()->whereKeyNot($this->variant->id)->first();
        $start = $other->stock;
        $this->adjust(['mode' => 'add', 'quantity' => 5, 'submission' => 'first'], $other);
        $this->assertSame($start + 5, $other->fresh()->stock);
    }

    public function test_a_failed_adjustment_does_not_use_up_the_submission(): void
    {
        $data = ['mode' => 'remove', 'quantity' => 30, 'submission' => 'retry'];
        $this->adjust($data)->assertSessionHas('error');
        $this->variant->update(['stock' => 40]);
        $this->adjust($data)->assertSessionHas('success');
        $this->assertSame(10, $this->variant->fresh()->stock);
    }

    // the claim must live in the database and not in the default cache, so it commits together with the stock change
    public function test_the_claim_is_stored_in_the_database(): void
    {
        $data = ['mode' => 'add', 'quantity' => 5, 'submission' => 'stored'];
        $this->adjust($data);
        Cache::flush();
        $this->adjust($data);

        $this->assertSame(25, $this->variant->fresh()->stock);
        $this->assertDatabaseCount('cache', 1);
    }

    public function test_dialog_sends_a_submission_token_and_blocks_a_second_click(): void
    {
        $this->get(route('admin.stock.index'))->assertOk()
            ->assertSee('name="submission"', false)
            ->assertSee('crypto.getRandomValues', false)
            ->assertSee('@submit="sending ? $event.preventDefault() : (sending = true)"', false)
            ->assertSee('@pageshow.window="sending = false"', false);
    }
}
