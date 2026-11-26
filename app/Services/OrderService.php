<?php

namespace App\Services;

use App\Mail\OrderStatusMail;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Order;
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
     * @param  array{customer_name:string, phone:string, email?:?string, address:string, delivery_zone_id:int, payment_method:string, transaction_id?:?string, note?:?string}  $data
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
                $variant = ProductVariant::with('product')->lockForUpdate()->find($item->variant->id);

                if (! $variant || ! $variant->is_active || ! $variant->product->isOrderable()) {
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
            if ($code = session('coupon')) {
                $coupon = Coupon::where('code', $code)->lockForUpdate()->first();
                if (! $coupon || $coupon->errorFor($subtotal)) {
                    // never charge a different total from the one the customer saw
                    session()->forget('coupon');
                    throw new DomainException('কুপনটি আর প্রযোজ্য নয়। নতুন মোট দেখে আবার অর্ডার নিশ্চিত করুন।');
                }
            }
            $discount = $coupon?->discountFor($subtotal) ?? 0;

            $deliveryFee = $this->cart->deliveryFee((float) $zone->fee);
            $method = $data['payment_method'];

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
                'total' => $subtotal - $discount + $deliveryFee,
                'coupon_code' => $coupon?->code,
                'payment_method' => $method,
                'payment_status' => $method === 'cod' ? 'unpaid' : 'pending_verification',
                'transaction_id' => $method === 'cod' ? null : ($data['transaction_id'] ?? null),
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
        });

        $this->cart->clear();
        $this->notify($order);

        return $order;
    }

    /** @throws DomainException when the transition is not allowed */
    public function changeStatus(Order $order, string $status, ?User $user = null, ?string $note = null): Order
    {
        DB::transaction(function () use ($order, $status, $user, $note) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($status, $locked->nextStatuses(), true)) {
                throw new DomainException('এই অবস্থায় পরিবর্তন করা সম্ভব নয়।');
            }

            $changes = ['status' => $status];

            if ($status === 'completed') {
                $changes['completed_at'] = now();
                if ($locked->payment_method === 'cod') {
                    $changes['payment_status'] = 'paid';
                }
            }

            if ($status === 'cancelled') {
                foreach ($locked->items()->with(['variant', 'product'])->get() as $item) {
                    if ($item->variant) {
                        $this->stock->change($item->variant, $item->quantity, 'cancel', $user, 'বাতিল '.$locked->order_number);
                    }
                    $item->product?->update(['sold_count' => max(0, $item->product->sold_count - $item->quantity)]);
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
