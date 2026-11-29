<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RefundTest extends TestCase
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
            'payment_method' => 'cod', 'payment_status' => 'unpaid', 'status' => 'cancelled',
        ]);
    }

    private function withAdvance(array $attributes = []): Order
    {
        return $this->order($attributes + ['advance_amount' => 60, 'advance_method' => 'bkash', 'advance_verified_at' => now(), 'transaction_id' => 'ADV'.Str::upper(Str::random(8))]);
    }

    private function refund(Order $order, array $data = [], string $role = 'manager'): TestResponse
    {
        return $this->actingAs($this->user($role))->post(route('admin.orders.refund', $order), $data + [
            'refund_status' => 'refunded', 'refund_amount' => 60, 'refund_method' => 'bkash', 'refund_trx' => 'ref'.Str::lower(Str::random(8)),
        ]);
    }

    public function test_only_cancelled_orders_that_took_money_wait_for_a_refund(): void
    {
        $advance = $this->withAdvance();
        $paid = $this->order(['payment_method' => 'bkash', 'payment_status' => 'paid', 'transaction_id' => 'PAID123456']);
        $claimed = $this->order(['payment_method' => 'bkash', 'payment_status' => 'pending_verification', 'transaction_id' => 'CLAIM12345']);
        $nothing = $this->order();
        $open = $this->withAdvance(['status' => 'pending']);

        $this->assertEqualsCanonicalizing([$advance->id, $paid->id, $claimed->id], Order::awaitingRefund()->pluck('id')->all());
        $this->assertSame(60.0, $advance->refundable_amount);
        $this->assertSame(660.0, $paid->refundable_amount);
        $this->assertFalse($nothing->refundIsPending());
        $this->assertFalse($open->refundIsPending());

        $this->actingAs($this->user('manager'))->get(route('admin.orders.index', ['payment' => 'refund']))
            ->assertOk()->assertViewHas('orders', fn ($orders) => $orders->total() === 3);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('refundsDue', 3);
    }

    public function test_a_refund_is_recorded_once_and_shown_to_the_customer(): void
    {
        $order = $this->withAdvance();
        $this->actingAs($this->user('manager'))->get(route('admin.orders.show', $order))->assertOk()->assertSee('হিসাব সংরক্ষণ করুন');

        $this->refund($order, ['refund_trx' => 'back123456'])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('refunded', $order->refund_status);
        $this->assertSame(60.0, (float) $order->refund_amount);
        $this->assertSame('BACK123456', $order->refund_trx);
        $this->assertSame($this->user('manager')->id, (int) $order->refund_user_id);
        $this->assertFalse($order->refundIsPending());
        $this->refund($order)->assertSessionHas('error');

        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('BACK123456');
        $this->get(route('track.index', ['order_number' => $order->order_number, 'phone' => $order->phone]))
            ->assertOk()->assertSee('টাকা ফেরত')->assertSee('BACK123456');
    }

    public function test_wrong_refunds_are_refused(): void
    {
        $order = $this->withAdvance();

        $this->refund($order, ['refund_amount' => 61])->assertSessionHas('error');
        $this->refund($order, ['refund_amount' => 0])->assertSessionHasErrors('refund_amount');
        $this->refund($order, ['refund_trx' => ''])->assertSessionHasErrors('refund_trx');
        $this->refund($order, ['refund_amount' => 40])->assertSessionHas('error'); // part refund needs a reason
        $this->refund($order, ['refund_status' => 'kept'])->assertSessionHas('error');
        $this->refund($order, ['refund_status' => 'not_received', 'refund_note' => 'x'])->assertSessionHas('error'); // it was verified
        $this->assertNull($order->fresh()->refund_status);

        $this->refund($this->withAdvance(['status' => 'confirmed']))->assertSessionHas('error');
    }

    public function test_one_refund_transaction_id_can_not_serve_two_orders(): void
    {
        $this->refund($this->withAdvance(), ['refund_trx' => 'SAME123456'])->assertSessionHas('success');
        $this->refund($this->withAdvance(), ['refund_trx' => 'same123456'])->assertSessionHasErrors('refund_trx');
    }

    public function test_keeping_part_or_all_and_money_that_never_came(): void
    {
        $part = $this->withAdvance();
        $this->refund($part, ['refund_amount' => 40, 'refund_note' => 'কুরিয়ার খরচ কাটা', 'refund_method' => 'cash', 'refund_trx' => ''])->assertSessionHas('success');
        $this->assertNull($part->fresh()->refund_trx);

        $kept = $this->withAdvance();
        $this->refund($kept, ['refund_status' => 'kept', 'refund_note' => 'পার্সেল নেননি'])->assertSessionHas('success');
        $this->assertSame(0.0, (float) $kept->fresh()->refund_amount);
        // the staff reason stays private
        $this->get(route('track.index', ['order_number' => $kept->order_number, 'phone' => $kept->phone]))
            ->assertOk()->assertSee('ফেরত দেওয়া হচ্ছে না')->assertDontSee('পার্সেল নেননি');

        $claimed = $this->order(['payment_method' => 'bkash', 'payment_status' => 'pending_verification', 'transaction_id' => 'NEVER12345']);
        $this->refund($claimed, ['refund_status' => 'not_received'])->assertSessionHas('success');
        $this->assertSame('not_received', $claimed->fresh()->refund_status);
    }

    public function test_access_and_owner_only_correction(): void
    {
        $order = $this->withAdvance();
        foreach (['stock', 'delivery', 'customer'] as $role) {
            $this->refund($order, [], $role)->assertForbidden();
        }
        $this->refund($order, ['refund_trx' => 'WRONG12345'])->assertSessionHas('success');

        $this->actingAs($this->user('manager'))->delete(route('admin.orders.refund.destroy', $order))->assertForbidden();
        $this->actingAs($this->user('owner'))->delete(route('admin.orders.refund.destroy', $order))->assertSessionHas('success');

        $this->assertTrue($order->fresh()->refundIsPending());
        $this->assertTrue($order->histories()->where('note', 'like', '%WRONG12345%')->exists());
    }
}
