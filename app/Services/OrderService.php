<?php

namespace App\Services;

use App\Mail\OrderStatusMail;
use App\Exceptions\AdvanceRequired;
use App\Models\BlockedPhone;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class OrderService
{
    public function __construct(private Cart $cart, private StockService $stock) {}

    /**
     * Create an order from the cart. Stock is reserved immediately.
     *
     * @param  array{customer_name:string, phone:string, email?:?string, address:string, delivery_zone_id:int, payment_method:string, transaction_id?:?string, note?:?string, quoted?:?array}  $data
     *
     * @throws DomainException
     */
    public function place(array $data, ?User $user = null): Order
    {
        if ($this->cart->isEmpty()) {
            throw new DomainException('আপনার কার্ট খালি।');
        }

        $order = DB::transaction(function () use ($data, $user) {
            $zone = DeliveryZone::active()->findOrFail($data['delivery_zone_id']);
            $lines = [];
            $subtotal = 0;

            foreach ($this->cart->items() as $item) {
                $variant = ProductVariant::with('product.category')->lockForUpdate()->find($item->variant->id);

                if (! Cart::orderable($variant)) {
                    throw new DomainException($item->product->name.' এখন অর্ডার করা যাচ্ছে না।');
                }
                if ($variant->stock < $item->quantity) {
                    throw new DomainException($variant->product->name.' ('.$variant->label.') এর পর্যাপ্ত মজুত নেই।');
                }

                $lineTotal = (float) $variant->price * $item->quantity;
                $subtotal += $lineTotal;
                $lines[] = [$variant, $item->quantity, $lineTotal];
            }

            $coupon = null;
            $couponDied = false;
            if ($code = session('coupon')) {
                $coupon = Coupon::where('code', $code)->lockForUpdate()->first();
                if (! $coupon || $coupon->errorFor($subtotal)) {
                    [$coupon, $couponDied] = [null, true];
                }
            }
            $discount = $coupon?->discountFor($subtotal) ?? 0;

            $deliveryFee = $this->cart->deliveryFee((float) $zone->fee);
            $method = $data['payment_method'];
            $total = $subtotal - $discount + $deliveryFee;

            // never charge a different total from the one the customer saw
            $seen = $data['quoted'][$zone->id] ?? null;
            $changed = $seen !== null && abs((float) $seen - $total) >= 0.005;
            // a dead coupon is harmless only when the page already showed the total without it
            if ($couponDied && ($seen === null || $changed)) {
                session()->forget('coupon');
                throw new DomainException('কুপনটি আর প্রযোজ্য নয়। নতুন মোট দেখে আবার অর্ডার নিশ্চিত করুন।');
            }
            if ($changed) {
                throw new DomainException('দাম, ডেলিভারি চার্জ বা কার্ট বদলেছে। নতুন মোট দেখে আবার অর্ডার নিশ্চিত করুন।');
            }

            $fraud = $this->checkFraudRules($data, $method, $total, (float) $zone->fee, $user);

            $order = Order::create([
                'order_number' => Str::random(20),
                'user_id' => $user?->id,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'delivery_zone_id' => $zone->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                'ip_address' => $data['ip_address'] ?? null,
                'advance_amount' => $fraud['advance'],
                'advance_method' => $fraud['advance'] > 0 ? $data['advance_method'] : null,
                'coupon_code' => $coupon?->code,
                'payment_method' => $method,
                'payment_status' => $method === 'cod' ? 'unpaid' : 'pending_verification',
                'transaction_id' => $fraud['trx'],
                'status' => 'pending',
                'note' => $data['note'] ?? null,
            ]);
            // random suffix: order numbers must not be guessable
            $order->update(['order_number' => 'IM'.(1000 + $order->id).strtoupper(Str::random(4))]);

            foreach ($lines as [$variant, $quantity, $lineTotal]) {
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'price' => $variant->price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ]);
                $this->stock->change($variant, -$quantity, 'order', $user, 'অর্ডার '.$order->order_number);
                $variant->product->increment('sold_count', $quantity);
            }

            $coupon?->increment('used_count');
            $order->histories()->create(['status' => 'pending', 'user_id' => $user?->id]);

            return $order;
        }, 3); // retried if two checkouts deadlock

        $this->cart->clear();
        $this->notify($order);

        return $order;
    }

    /**
     * Pending order limit, blocked numbers, advance requirement and reused transaction ids.
     *
     * @return array{advance: float, trx: ?string}
     */
    private function checkFraudRules(array $data, string $method, float $total, float $zoneFee, ?User $user): array
    {
        $risk = app(RiskService::class);

        if (Order::where('phone', $data['phone'])->where('status', 'pending')->lockForUpdate()->count() >= $risk->maxPendingOrders()) {
            throw new DomainException('এই নম্বরে আগের কয়েকটি অর্ডার এখনো অপেক্ষমাণ আছে। সেগুলো নিশ্চিত হওয়ার পর নতুন অর্ডার করুন, অথবা আমাদের সাথে যোগাযোগ করুন।');
        }

        $advance = 0.0;
        $trx = $method === 'cod' ? null : ($data['transaction_id'] ?? null);

        if ($method === 'cod') {
            $canPayOnline = filled(setting('bkash_number')) || filled(setting('nagad_number'));

            if (BlockedPhone::has($data['phone'])) {
                throw new DomainException($canPayOnline
                    ? 'এই অর্ডারে ক্যাশ অন ডেলিভারি দেওয়া যাচ্ছে না। বিকাশ বা নগদে পেমেন্ট করুন, অথবা আমাদের সাথে যোগাযোগ করুন।'
                    : 'এই অর্ডারটি অনলাইনে নেওয়া যাচ্ছে না। অনুগ্রহ করে আমাদের সাথে যোগাযোগ করুন।');
            }

            // without a receiving number there is no way to pay, so the rule can not apply
            $amount = $risk->advanceAmount($zoneFee, $total);
            if ($canPayOnline && $amount > 0) {
                $sent = ($data['advance_transaction_id'] ?? null) && ! empty($data['advance_method']);

                // money the customer says they sent is always recorded, even if the rule stopped applying meanwhile
                if ($sent) {
                    $trx = $data['advance_transaction_id'];
                    $advance = $amount;
                } elseif ($risk->needsAdvance($data['phone'], $total, $user?->id)) {
                    throw new AdvanceRequired($amount);
                }
            }
        }

        if ($trx !== null) {
            $trx = strtoupper(trim($trx));
            if (Order::where('transaction_id', $trx)->lockForUpdate()->exists()) {
                throw new DomainException('এই ট্রানজ্যাকশন আইডি দিয়ে আগেই একটি অর্ডার হয়েছে। সঠিক আইডি দিন, অথবা আমাদের সাথে যোগাযোগ করুন।');
            }
        }

        return ['advance' => $advance, 'trx' => $trx];
    }

    /** @throws DomainException when the transition is not allowed */
    public function changeStatus(Order $order, string $status, ?User $user = null, ?string $note = null, ?string $cancelReason = null): Order
    {
        DB::transaction(function () use ($order, $status, $user, $note, $cancelReason) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($status, $locked->nextStatuses(), true)) {
                throw new DomainException('এই অবস্থায় পরিবর্তন করা সম্ভব নয়।');
            }

            if ($status === 'confirmed' && $locked->advanceIsPending()) {
                throw new DomainException('অগ্রিম পেমেন্ট যাচাই না করে অর্ডার নিশ্চিত করা যাবে না।');
            }
            if ($status === 'confirmed' && $locked->payment_status === 'pending_verification') {
                throw new DomainException('বিকাশ/নগদ পেমেন্ট যাচাই না করে অর্ডার নিশ্চিত করা যাবে না।');
            }

            $changes = ['status' => $status];

            if ($status === 'completed') {
                $changes['completed_at'] = now();
                if ($locked->payment_method === 'cod') {
                    $changes['payment_status'] = 'paid';
                }
            }

            if ($status === 'cancelled') {
                $changes['cancel_reason'] = $cancelReason ?? 'other';
                foreach ($locked->items()->with('variant')->get() as $item) {
                    if ($item->variant) {
                        $this->stock->change($item->variant, $item->quantity, 'cancel', $user, 'বাতিল '.$locked->order_number);
                    }
                    // one statement, so a sale made at the same moment is not overwritten
                    $sold = (int) $item->quantity;
                    Product::whereKey($item->product_id)->update(['sold_count' => DB::raw("CASE WHEN sold_count > {$sold} THEN sold_count - {$sold} ELSE 0 END")]);
                }
                if ($locked->coupon_code) {
                    Coupon::where('code', $locked->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
                }
            }

            $locked->update($changes);
            $locked->histories()->create(['status' => $status, 'user_id' => $user?->id, 'note' => $note]);
        });

        $order->refresh();
        $this->notify($order);

        return $order;
    }

    /** E-mail failures must never break an order. */
    private function notify(Order $order): void
    {
        if (! $order->email) {
            return;
        }
        try {
            Mail::to($order->email)->send(new OrderStatusMail($order));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
