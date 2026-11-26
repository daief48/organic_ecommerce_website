<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

/** SAMPLE data for trying out the dashboard and reports. Do not run on a live shop. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();
        $rider = User::where('role', 'delivery')->firstOrFail();
        $zones = DeliveryZone::all();
        $products = Product::with('variants')->where('is_seasonal', false)->get();
        $names = ['রহিম', 'সুমাইয়া', 'করিম', 'নাসরিন', 'তানভীর', 'মিতু'];
        $statuses = ['completed', 'completed', 'completed', 'completed', 'cancelled', 'pending', 'confirmed', 'packing', 'out_for_delivery'];

        mt_srand(7);
        for ($i = 0; $i < 60; $i++) {
            $status = $statuses[$i % count($statuses)];
            $date = in_array($status, ['completed', 'cancelled'], true) ? now()->subDays(mt_rand(1, 45))->setTime(mt_rand(9, 20), mt_rand(0, 59)) : now()->subMinutes(mt_rand(5, 600));
            $zone = $zones[$i % $zones->count()];
            $name = $names[$i % count($names)];

            $lines = $products->random(mt_rand(1, 3))->map(function ($product) {
                $variant = $product->variants->random();
                $quantity = mt_rand(1, 2);

                return [
                    'product_id' => $product->id, 'product_variant_id' => $variant->id,
                    'product_name' => $product->name, 'variant_label' => $variant->label,
                    'price' => $variant->price, 'quantity' => $quantity, 'line_total' => $variant->price * $quantity,
                ];
            });
            $subtotal = $lines->sum('line_total');

            $order = new Order([
                'order_number' => 'IMD'.(1000 + $i),
                'user_id' => $i % 6 === 0 ? $customer->id : null,
                'customer_name' => $i % 6 === 0 ? $customer->name : $name,
                'phone' => $i % 6 === 0 ? $customer->phone : '018'.str_pad((string) (11000000 + $i % 6), 8, '0', STR_PAD_LEFT),
                'address' => 'বাড়ি '.($i + 1).', রোড ৫, ঢাকা',
                'delivery_zone_id' => $zone->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $zone->fee,
                'total' => $subtotal + $zone->fee,
                'payment_method' => 'cod',
                'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
                'status' => $status,
                'delivery_user_id' => in_array($status, ['out_for_delivery', 'completed'], true) ? $rider->id : null,
                'completed_at' => $status === 'completed' ? $date->copy()->addDay()->min(now()) : null,
            ]);
            $order->created_at = $date;
            $order->updated_at = $date;
            $order->save();
            $order->items()->createMany($lines->all());
            $order->histories()->create(['status' => 'pending']);
            if ($status !== 'pending') {
                $order->histories()->create(['status' => $status]);
            }
        }

        foreach ($products->take(4) as $i => $product) {
            Review::create([
                'product_id' => $product->id,
                'user_id' => $customer->id,
                'rating' => $i % 2 ? 4 : 5,
                'comment' => '(নমুনা মতামত) পণ্যের মান ও প্যাকেজিং ভালো ছিল।',
                'is_approved' => true,
            ]);
        }
    }
}
