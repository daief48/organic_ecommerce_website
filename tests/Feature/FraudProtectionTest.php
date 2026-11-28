<?php

namespace Tests\Feature;

use App\Models\BlockedPhone;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\RiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FraudProtectionTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '01812345678';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // several tests post to checkout more often than one minute allows
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed();
    }

    /** The test app is reused between requests; drop the per-request cart cache like a real request would. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function variant(): ProductVariant
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('slug', 'sundarban-honey'))->firstOrFail();
        $variant->update(['stock' => 100, 'price' => 600]);

        return $variant;
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'করিম',
            'phone' => self::PHONE,
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা',
            'delivery_zone_id' => DeliveryZone::where('fee', 60)->value('id'),
            'payment_method' => 'cod',
        ];
    }

    /** Fill a fresh cart and submit the checkout. 1 item = 660 total, 4 items = 2400 (free delivery). */
    private function checkout(array $overrides = [], int $quantity = 1): TestResponse
    {
        $variant = $this->variant();
        $this->withSession(['cart' => [$variant->id => $quantity]]);

        return $this->post(route('checkout.store'), $this->payload($overrides));
    }

    private function assertAccepted(TestResponse $response): Order
    {
        $order = Order::latest('id')->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('checkout.success', $order));

        return $order;
    }

    private function assertRefused(TestResponse $response, int $expectedOrders = 0): void
    {
        $response->assertRedirect(route('checkout.index'))->assertSessionHas('error');
        $this->assertSame($expectedOrders, Order::count());
    }

    private function assertAdvanceDemanded(TestResponse $response, float $amount, int $expectedOrders = 0): void
    {
        $response->assertRedirect(route('checkout.index'))
            ->assertSessionHas('advance_required', $amount)
            ->assertSessionHasErrors('advance_transaction_id');
        $this->assertSame($expectedOrders, Order::count());
    }

    /** An order that already exists in the shop, created without going through checkout. */
    private function existing(array $attributes = []): Order
    {
        return Order::create($attributes + [
            'order_number' => 'T'.Str::upper(Str::random(10)),
            'customer_name' => 'করিম',
            'phone' => self::PHONE,
            'address' => 'বাড়ি ১, রোড ২, মিরপুর, ঢাকা',
            'subtotal' => 600,
            'delivery_fee' => 60,
            'total' => 660,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);
    }

    private function fault(string $reason = 'refused', array $attributes = []): Order
    {
        return $this->existing($attributes + ['status' => 'cancelled', 'cancel_reason' => $reason]);
    }

    private function setStatus(Order $order, string $status, array $extra = []): TestResponse
    {
        return $this->actingAs($this->user('owner'))->patch(route('admin.orders.status', $order), ['status' => $status] + $extra);
    }

    private function risk(Order $order): array
    {
        return app(RiskService::class)->assess($order->fresh());
    }

    /* ---------- Transaction ids ---------- */

    public function test_a_transaction_id_can_pay_for_one_order_only_whatever_the_letter_case(): void
    {
        $first = $this->assertAccepted($this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'abc123xyz9']));
        $this->assertSame('ABC123XYZ9', $first->transaction_id);

        foreach (['ABC123XYZ9', 'abc123xyz9', 'Abc123Xyz9', '  abc123XYZ9  '] as $trx) {
            $this->assertRefused($this->checkout(['phone' => '01911111111', 'payment_method' => 'bkash', 'transaction_id' => $trx]), 1);
        }
        // the other wallet does not make it a new transaction
        $this->assertRefused($this->checkout(['payment_method' => 'nagad', 'transaction_id' => 'ABC123XYZ9']), 1);    }

    public function test_a_transaction_id_can_not_be_shared_between_a_full_payment_and_an_advance(): void
    {
        $this->assertAccepted($this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'FULL123456']));

        $this->assertRefused($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'full123456'], 4), 1);

        $advance = $this->assertAccepted($this->checkout(['advance_method' => 'nagad', 'advance_transaction_id' => 'adv7654321'], 4));
        $this->assertSame('ADV7654321', $advance->transaction_id);

        $this->assertRefused($this->checkout(['phone' => '01911111111', 'payment_method' => 'nagad', 'transaction_id' => 'ADV7654321']), 2);
        $this->assertRefused($this->checkout(['phone' => '01911111111', 'advance_method' => 'bkash', 'advance_transaction_id' => 'ADV7654321'], 4), 2);
    }

    public function test_a_cash_on_delivery_order_without_advance_stores_no_transaction_id(): void
    {
        // a stray full-payment id must not be stored, or it would block its real owner later
        $order = $this->assertAccepted($this->checkout(['transaction_id' => 'IGNORED123']));

        $this->assertNull($order->transaction_id);
        $this->assertNull($order->advance_method);
        $this->assertSame(0.0, (float) $order->advance_amount);
    }

    /* ---------- Pending order limit ---------- */

    public function test_a_phone_may_only_have_the_allowed_number_of_pending_orders(): void
    {
        $orders = [];
        for ($i = 0; $i < 3; $i++) {
            $orders[] = $this->assertAccepted($this->checkout());
        }

        $this->assertRefused($this->checkout(), 3);
        $this->assertRefused($this->checkout(['phone' => '+৮৮০১৮১২-৩৪৫৬৭৮']), 3);
        // paying online does not lift the limit
        $this->assertRefused($this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'LIMIT12345']), 3);
        // another number is not affected
        $this->assertAccepted($this->checkout(['phone' => '01911111111']));

        $orders[0]->update(['status' => 'confirmed']);
        $this->assertAccepted($this->checkout());
    }

    public function test_the_pending_limit_follows_the_setting(): void
    {
        Setting::put('max_pending_orders', '1');

        $this->assertAccepted($this->checkout());
        $this->assertRefused($this->checkout(), 1);
    }

    /* ---------- Blocked numbers ---------- */

    public function test_a_blocked_phone_can_not_use_cash_on_delivery_however_it_is_written(): void
    {
        $this->actingAs($this->user('owner'))
            ->post(route('admin.blocked.store'), ['phone' => '+৮৮০ ১৮১২-৩৪৫৬৭৮', 'reason' => 'ভুয়া অর্ডার'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(BlockedPhone::has(self::PHONE));
        auth()->logout();

        foreach ([self::PHONE, '+8801812345678', '8801812345678', '০১৮১২৩৪৫৬৭৮', '+৮৮০১৮১২৩৪৫৬৭৮', '018 1234-5678', '(018)12345678'] as $phone) {
            $this->assertRefused($this->checkout(['phone' => $phone]));
        }
        // an advance does not buy cash on delivery back
        $this->assertRefused($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'BLOCK12345'], 4));

        // full payment up front is still accepted
        $order = $this->assertAccepted($this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'BLOCK67890']));
        $this->assertSame(self::PHONE, $order->phone);
        $this->assertSame('pending_verification', $order->payment_status);
    }

    public function test_a_blocked_phone_is_refused_when_no_wallet_number_is_set(): void
    {
        BlockedPhone::create(['phone' => self::PHONE]);
        Setting::put('bkash_number', null);
        Setting::put('nagad_number', null);

        $this->assertRefused($this->checkout());
    }

    /* ---------- Advance payment ---------- */

    public function test_a_large_cash_on_delivery_order_needs_the_delivery_fee_in_advance(): void
    {
        $this->assertAdvanceDemanded($this->checkout([], 4), 60.0);
        // half an answer is not enough
        $this->assertAdvanceDemanded($this->checkout(['advance_method' => 'bkash'], 4), 60.0);
        $this->checkout(['advance_transaction_id' => 'NOMETHOD12'], 4)->assertSessionHasErrors('advance_method');
        $this->checkout(['advance_method' => 'cod', 'advance_transaction_id' => 'CODCOD1234'], 4)->assertSessionHasErrors('advance_method');
        $this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'x1'], 4)->assertSessionHasErrors('advance_transaction_id');
        $this->assertSame(0, Order::count());

        // the amount follows the delivery zone
        $outside = DeliveryZone::where('fee', 130)->value('id');
        $this->assertAdvanceDemanded($this->checkout(['delivery_zone_id' => $outside], 4), 130.0);

        // paying in full needs no advance
        $paid = $this->assertAccepted($this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'BIGFULL123'], 4));
        $this->assertSame(0.0, (float) $paid->advance_amount);
    }

    public function test_the_size_rule_applies_only_above_the_threshold_and_zero_switches_it_off(): void
    {
        Setting::put('advance_cod_above', '660');
        $this->assertSame(0.0, (float) $this->assertAccepted($this->checkout())->advance_amount); // exactly 660

        Setting::put('advance_cod_above', '659');
        $this->assertAdvanceDemanded($this->checkout(), 60.0, 1);

        Setting::put('advance_cod_above', '0');
        $this->assertSame(0.0, (float) $this->assertAccepted($this->checkout([], 4))->advance_amount);
    }

    public function test_an_advance_is_deducted_only_after_staff_verify_it(): void
    {
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'ADVANCE123'], 4));

        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(60.0, (float) $order->advance_amount);
        $this->assertSame('bkash', $order->advance_method);
        $this->assertSame('ADVANCE123', $order->transaction_id);
        $this->assertSame(2400.0, (float) $order->total);
        $this->assertNull($order->advance_verified_at);
        $this->assertTrue($order->advanceIsPending());
        $this->assertSame(2400.0, $order->amount_due);
        $this->assertTrue(Order::awaitingVerification()->whereKey($order->id)->exists());

        $this->actingAs($this->user('manager'))->patch(route('admin.orders.payment', $order))->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->advance_verified_at);
        $this->assertFalse($order->advanceIsPending());
        $this->assertSame('unpaid', $order->payment_status); // the rest is still to be collected
        $this->assertSame(2340.0, $order->amount_due);
        $this->assertFalse(Order::awaitingVerification()->whereKey($order->id)->exists());

        // verifying twice must not mark the whole order paid
        $this->patch(route('admin.orders.payment', $order))->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        foreach (['confirmed', 'packing', 'out_for_delivery', 'completed'] as $status) {
            $this->setStatus($order, $status)->assertSessionHas('success');
        }
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(0.0, $order->amount_due);
    }

    public function test_an_order_can_not_be_confirmed_while_its_advance_is_unverified(): void
    {
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'WAITING123'], 4));

        $this->setStatus($order, 'confirmed')->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);
        // nor can the step be skipped
        $this->setStatus($order, 'packing')->assertSessionHas('error');
        $this->setStatus($order, 'out_for_delivery')->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);

        $this->patch(route('admin.orders.payment', $order))->assertSessionHas('success');
        $this->setStatus($order, 'confirmed')->assertSessionHas('success');
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_an_order_with_a_fake_advance_can_still_be_cancelled(): void
    {
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'FAKEADV123'], 4));

        $this->setStatus($order, 'cancelled', ['cancel_reason' => 'fake'])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('fake', $order->cancel_reason);
        $this->assertSame(0.0, $order->amount_due);
        $this->assertFalse(Order::awaitingVerification()->whereKey($order->id)->exists());
        $this->patch(route('admin.orders.payment', $order))->assertSessionHas('error');
        $this->assertNull($order->fresh()->advance_verified_at);
    }

    public function test_customer_fault_cancellations_make_an_advance_necessary(): void
    {
        foreach (Order::FAULT_REASONS as $i => $reason) {
            $phone = '0191000000'.$i;
            $this->fault($reason, ['phone' => $phone]);

            $this->assertAdvanceDemanded($this->checkout(['phone' => $phone]), 60.0, $i + 1);
        }

        // also when the size rule is off, and however the number is written
        Setting::put('advance_cod_above', '0');
        $this->assertAdvanceDemanded($this->checkout(['phone' => '+৮৮০১৯১০০০০০০০']), 60.0, 3);

        $order = $this->assertAccepted($this->checkout(['phone' => '01910000000', 'advance_method' => 'nagad', 'advance_transaction_id' => 'HISTORY123']));
        $this->assertSame(60.0, (float) $order->advance_amount);
        $this->assertSame(660.0, $order->amount_due);
    }

    public function test_cancellations_that_were_not_the_customers_fault_do_not_count(): void
    {
        foreach (['customer_request', 'stock', 'other'] as $reason) {
            $this->fault($reason);
        }

        $this->assertSame(0.0, (float) $this->assertAccepted($this->checkout())->advance_amount);
    }

    public function test_a_good_record_outweighs_an_old_fault(): void
    {
        $this->fault();
        $this->existing(['status' => 'completed']);
        $this->assertTrue(app(RiskService::class)->needsAdvance(self::PHONE, 660)); // one each

        $this->existing(['status' => 'completed']);
        $this->assertFalse(app(RiskService::class)->needsAdvance(self::PHONE, 660));
        $this->assertSame(0.0, (float) $this->assertAccepted($this->checkout())->advance_amount);
    }

    public function test_no_advance_is_asked_when_there_is_no_number_to_send_it_to(): void
    {
        Setting::put('bkash_number', null);
        Setting::put('nagad_number', '');
        $this->fault();

        $order = $this->assertAccepted($this->checkout(['advance_method' => null], 4));

        $this->assertSame(0.0, (float) $order->advance_amount);
        $this->assertSame(2400.0, $order->amount_due);
    }

    public function test_one_wallet_number_is_enough_and_only_that_wallet_is_accepted(): void
    {
        Setting::put('bkash_number', null);

        $this->assertAdvanceDemanded($this->checkout([], 4), 60.0);
        $this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'ONEWALLET1'], 4)->assertSessionHasErrors('advance_method');
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'nagad', 'advance_transaction_id' => 'ONEWALLET1'], 4));
        $this->assertSame('nagad', $order->advance_method);
    }

    public function test_the_customer_can_not_set_the_advance_or_verification_fields(): void
    {
        $order = $this->assertAccepted($this->checkout([
            'advance_method' => 'bkash', 'advance_transaction_id' => 'TAMPER1234',
            'advance_amount' => 2400, 'advance_verified_at' => now()->toDateTimeString(),
            'payment_status' => 'paid', 'status' => 'confirmed', 'cancel_reason' => 'stock', 'call_status' => 'confirmed',
        ], 4));

        $this->assertSame(60.0, (float) $order->advance_amount);
        $this->assertNull($order->advance_verified_at);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->cancel_reason);
        $this->assertNull($order->call_status);
    }

    /* ---------- Cancel reasons ---------- */

    public function test_the_admin_cancel_reason_is_stored(): void
    {
        $order = $this->existing();

        $this->setStatus($order, 'cancelled', ['cancel_reason' => 'made_up'])->assertSessionHasErrors('cancel_reason');
        $this->assertSame('pending', $order->fresh()->status);

        $this->setStatus($order, 'cancelled', ['cancel_reason' => 'unreachable'])->assertSessionHas('success');
        $this->assertSame('unreachable', $order->fresh()->cancel_reason);

        $silent = $this->existing();
        $this->setStatus($silent, 'cancelled')->assertSessionHasErrors('cancel_reason');
        $this->assertSame('pending', $silent->fresh()->status);

        $confirmed = $this->existing();
        $this->setStatus($confirmed, 'confirmed', ['cancel_reason' => 'fake']);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
        $this->assertNull($confirmed->fresh()->cancel_reason);
    }

    public function test_a_customer_cancelling_is_recorded_as_their_request_and_is_not_a_fault(): void
    {
        $customer = $this->user('customer');
        $order = $this->existing(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->post(route('account.orders.cancel', $order), ['cancel_reason' => 'stock'])
            ->assertSessionHas('success');

        $this->assertSame('customer_request', $order->fresh()->cancel_reason);
        $this->assertSame(0, app(RiskService::class)->history(self::PHONE)['fault']);
        $this->assertFalse(app(RiskService::class)->needsAdvance(self::PHONE, 660));
    }

    /* ---------- Confirmation calls ---------- */

    public function test_staff_can_log_confirmation_calls(): void
    {
        $order = $this->existing();
        $this->actingAs($this->user('manager'));

        $this->patch(route('admin.orders.call', $order), ['call_status' => 'bogus'])->assertSessionHasErrors('call_status');
        $this->patch(route('admin.orders.call', $order), ['call_status' => 'callback', 'call_note' => str_repeat('a', 201)])->assertSessionHasErrors('call_note');
        $this->assertSame(0, (int) $order->fresh()->call_attempts);

        $this->patch(route('admin.orders.call', $order), ['call_status' => 'no_answer'])->assertSessionHas('success');
        $this->patch(route('admin.orders.call', $order), ['call_status' => 'confirmed', 'call_note' => 'কাল পাঠাতে বলেছেন'])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('confirmed', $order->call_status);
        $this->assertSame('কাল পাঠাতে বলেছেন', $order->call_note);
        $this->assertSame(2, (int) $order->call_attempts);
        $this->assertNotNull($order->called_at);
        // logging a call never moves the order by itself
        $this->assertSame('pending', $order->status);
    }

    public function test_only_owner_and_manager_can_log_calls_or_verify_payments(): void
    {
        $order = $this->existing(['advance_amount' => 60, 'advance_method' => 'bkash', 'transaction_id' => 'ROLES12345']);

        $this->patch(route('admin.orders.call', $order), ['call_status' => 'confirmed'])->assertRedirect(route('login'));

        foreach (['stock', 'delivery', 'customer'] as $role) {
            $this->actingAs($this->user($role));
            $this->patch(route('admin.orders.call', $order), ['call_status' => 'confirmed'])->assertForbidden();
            $this->patch(route('admin.orders.payment', $order))->assertForbidden();
        }

        $this->assertNull($order->fresh()->call_status);
        $this->assertNull($order->fresh()->advance_verified_at);
    }

    /* ---------- Block list ---------- */

    public function test_owner_and_manager_can_block_and_unblock_numbers(): void
    {
        $manager = $this->user('manager');
        $this->actingAs($manager);

        $this->get(route('admin.blocked.index'))->assertOk();
        $this->post(route('admin.blocked.store'), ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post(route('admin.blocked.store'), ['phone' => ['01812345678']])->assertSessionHasErrors('phone');
        $this->assertSame(0, BlockedPhone::count());

        $this->post(route('admin.blocked.store'), ['phone' => '+8801812345678', 'reason' => 'প্রথম কারণ'])->assertSessionHas('success');
        $this->actingAs($this->user('owner'))
            ->post(route('admin.blocked.store'), ['phone' => '০১৮১২৩৪৫৬৭৮', 'reason' => 'নতুন কারণ'])->assertSessionHas('success');

        $this->assertSame(1, BlockedPhone::count());
        $blocked = BlockedPhone::firstOrFail();
        $this->assertSame(self::PHONE, $blocked->phone);
        $this->assertSame('নতুন কারণ', $blocked->reason);
        $this->assertSame($this->user('owner')->id, $blocked->user_id);

        $this->delete(route('admin.blocked.destroy', $blocked))->assertSessionHas('success');
        $this->assertFalse(BlockedPhone::has(self::PHONE));

        auth()->logout();
        $this->assertAccepted($this->checkout());
    }

    public function test_other_roles_can_not_touch_the_block_list(): void
    {
        $blocked = BlockedPhone::create(['phone' => self::PHONE]);

        $this->get(route('admin.blocked.index'))->assertRedirect(route('login'));
        $this->post(route('admin.blocked.store'), ['phone' => '01911111111'])->assertRedirect(route('login'));
        $this->delete(route('admin.blocked.destroy', $blocked))->assertRedirect(route('login'));

        foreach (['stock', 'delivery', 'customer'] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('admin.blocked.index'))->assertForbidden();
            $this->post(route('admin.blocked.store'), ['phone' => '01911111111'])->assertForbidden();
            $this->delete(route('admin.blocked.destroy', $blocked))->assertForbidden();
        }

        $this->assertSame([self::PHONE], BlockedPhone::pluck('phone')->all());
    }

    /* ---------- Risk levels ---------- */

    public function test_the_ip_address_of_an_order_is_recorded(): void
    {
        $this->assertSame('127.0.0.1', $this->assertAccepted($this->checkout(['ip_address' => '8.8.8.8']))->ip_address);
    }

    public function test_an_ordinary_order_is_low_risk(): void
    {
        $risk = $this->risk($this->existing());

        $this->assertSame('low', $risk['level']);
        $this->assertSame([], $risk['reasons']);
        $this->assertFalse($risk['blocked']);
    }

    public function test_one_weak_signal_is_medium_risk(): void
    {
        $this->assertSame('medium', $this->risk($this->existing(['phone' => '01910000001', 'address' => 'ঢাকা']))['level']);
        $this->assertSame('medium', $this->risk($this->existing(['phone' => '01910000002', 'total' => 2400]))['level']);

        $this->fault('refused', ['phone' => '01910000003', 'created_at' => now()->subMonth()]);
        $this->assertSame('medium', $this->risk($this->existing(['phone' => '01910000003']))['level']);
    }

    public function test_blocked_numbers_and_repeated_faults_are_high_risk(): void
    {
        BlockedPhone::create(['phone' => '01910000001']);
        $risk = $this->risk($this->existing(['phone' => '01910000001']));
        $this->assertSame('high', $risk['level']);
        $this->assertTrue($risk['blocked']);

        $this->fault('refused', ['created_at' => now()->subMonth()]);
        $this->fault('fake', ['created_at' => now()->subMonth()]);
        $risk = $this->risk($this->existing());
        $this->assertSame('high', $risk['level']);
        $this->assertSame(2, $risk['history']['fault']);
    }

    public function test_bursts_from_one_phone_or_one_connection_raise_the_risk(): void
    {
        $first = $this->existing(['ip_address' => '10.0.0.1']);
        $this->existing();
        $this->assertSame('low', $this->risk($first)['level']);
        $this->existing();
        $this->assertSame('medium', $this->risk($first)['level']);

        $order = $this->existing(['phone' => '01910000000', 'ip_address' => '10.0.0.2']);
        foreach (['01910000001', '01910000002'] as $phone) {
            $this->existing(['phone' => $phone, 'ip_address' => '10.0.0.2']);
        }
        $this->assertSame('low', $this->risk($order)['level']);
        $this->existing(['phone' => '01910000003', 'ip_address' => '10.0.0.2']);
        $this->assertSame('medium', $this->risk($order)['level']);
    }

    /* ---------- Gaps found in review ---------- */

    public function test_a_hyphenated_transaction_id_is_not_accepted(): void
    {
        $this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'ABC-123XYZ9'])->assertSessionHasErrors('transaction_id');
        $this->checkout(['payment_method' => 'bkash', 'transaction_id' => '------'])->assertSessionHasErrors('transaction_id');
        $this->assertSame(0, Order::where('phone', self::PHONE)->count());
    }

    public function test_an_advance_that_is_no_longer_needed_is_still_recorded(): void
    {
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'EXTRA12345']));

        $this->assertSame('EXTRA12345', $order->transaction_id);
        $this->assertSame(60.0, (float) $order->advance_amount);
        $this->assertTrue($order->advanceIsPending());
    }

    public function test_a_signed_in_customer_keeps_their_history_on_another_number(): void
    {
        $customer = $this->user('customer');
        $this->existing(['user_id' => $customer->id, 'phone' => '01911111111', 'status' => 'cancelled', 'cancel_reason' => 'refused']);

        $this->assertTrue(app(RiskService::class)->needsAdvance('01922222222', 500, $customer->id));
        $this->assertFalse(app(RiskService::class)->needsAdvance('01922222222', 500));
    }

    public function test_the_advance_amount_can_be_set_in_the_settings(): void
    {
        Setting::put('advance_amount', '500');
        $order = $this->assertAccepted($this->checkout(['advance_method' => 'bkash', 'advance_transaction_id' => 'FIXED12345'], 4));
        $this->assertSame(500.0, (float) $order->advance_amount);

        $risk = app(RiskService::class);
        $this->assertSame(300.0, $risk->advanceAmount(60, 300), 'never more than the order total');
        Setting::put('advance_amount', '0');
        $this->assertSame(60.0, $risk->advanceAmount(60, 2400));
    }

    public function test_the_owner_can_save_the_advance_amount(): void
    {
        $this->actingAs($this->user('owner'));
        $this->put(route('admin.settings.update'), ['shop_name' => 'Shop', 'advance_amount' => '250'])->assertSessionHasNoErrors();
        $this->assertSame('250', setting('advance_amount'));
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('value="250"', false);
        $this->put(route('admin.settings.update'), ['shop_name' => 'Shop', 'advance_amount' => '-1'])->assertSessionHasErrors('advance_amount');
        $this->put(route('admin.settings.update'), ['shop_name' => 'Shop', 'advance_amount' => ''])->assertSessionHasNoErrors();
        $this->assertNull(setting('advance_amount'));
    }
}
