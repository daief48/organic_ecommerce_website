<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Starting catalogue and accounts. Run DemoSeeder afterwards for sample orders and reviews. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['মালিক', '01700000001', 'owner@imayra.test', 'owner'],
            ['ব্যবস্থাপক', '01700000002', 'manager@imayra.test', 'manager'],
            ['স্টক কর্মী', '01700000003', 'stock@imayra.test', 'stock'],
            ['ডেলিভারি কর্মী', '01700000004', 'delivery@imayra.test', 'delivery'],
            ['রহিম উদ্দিন', '01700000005', 'customer@imayra.test', 'customer'],
        ] as [$name, $phone, $email, $role]) {
            User::create(compact('name', 'phone', 'email', 'role') + ['password' => 'password', 'address' => 'ঢাকা']);
        }

        foreach ([
            'shop_name' => 'Imayra Bee & Honey Farm',
            'phone' => '01700-000000',
            'email' => 'hello@imayra.test',
            'address' => 'ঢাকা, বাংলাদেশ',
            'footer_text' => 'মৌ খামার থেকে সরাসরি আপনার ঘরে — খাঁটি মধু ও প্রাকৃতিক খাবার।',
            'announcement' => '🐝 ১৫০০ টাকার বেশি অর্ডারে ডেলিভারি ফ্রি!',
            'free_delivery_above' => '1500',
            'bkash_number' => '01700-000000',
            'nagad_number' => '01700-000000',
        ] as $key => $value) {
            Setting::put($key, $value);
        }

        DeliveryZone::create(['name' => 'ঢাকা সিটির ভেতরে', 'fee' => 60]);
        DeliveryZone::create(['name' => 'ঢাকার আশেপাশে', 'fee' => 100]);
        DeliveryZone::create(['name' => 'ঢাকার বাইরে (কুরিয়ার)', 'fee' => 130]);

        Coupon::create(['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'min_order' => 500, 'max_discount' => 150]);
        Coupon::create(['code' => 'HONEY50', 'type' => 'fixed', 'value' => 50, 'min_order' => 800]);

        Banner::create(['title' => 'মৌ খামার থেকে সরাসরি', 'highlight' => 'খাঁটি প্রাকৃতিক মধু', 'subtitle' => 'মধু, ঘি ও প্রাকৃতিক খাবার এখন ঘরে বসেই অর্ডার করুন।', 'button_text' => 'পণ্য দেখুন', 'link' => '/products', 'sort_order' => 1]);

        $categories = [];
        foreach ([
            'honey' => ['মধু ও ঘি', '🍯', '#fbefc9'],
            'fruits' => ['মৌসুমি ফল', '🥭', '#fde6cc'],
            'vegetables' => ['তাজা সবজি', '🥬', '#e2f0dc'],
            'grains' => ['চাল-ডাল ও নিত্যপণ্য', '🌾', '#efeadb'],
            'spices' => ['মসলা, বাদাম ও শুকনো খাবার', '🥜', '#f6e1d3'],
            'dairy' => ['দুধ ও দুগ্ধজাত পণ্য', '🥛', '#e4eef5'],
            'care' => ['প্রাকৃতিক যত্ন', '🌿', '#e6efe6'],
        ] as $slug => [$name, $emoji, $color]) {
            $categories[$slug] = Category::create(compact('name', 'slug', 'emoji', 'color') + ['sort_order' => count($categories) + 1]);
        }

        // [category, slug, name, emoji, short, origin, storage, extra, variants [label, price, stock, compare]]
        $room = 'শুষ্ক ও ঠান্ডা জায়গায় মুখবন্ধ পাত্রে রাখুন।';
        $fridge = 'ফ্রিজে সংরক্ষণ করুন।';
        $products = [
            ['honey', 'sundarban-honey', 'সুন্দরবনের খলিশা মধু', '🍯', 'সুন্দরবনের খলিশা ফুলের হালকা সোনালি মধু।', 'সুন্দরবন, সাতক্ষীরা', $room, ['is_featured' => true, 'sold_count' => 40], [['২৫০ গ্রাম', 320, 30, null], ['৫০০ গ্রাম', 600, 25, 650], ['১ কেজি', 1150, 12, 1250]]],
            ['honey', 'mustard-honey', 'সরিষা ফুলের মধু', '🐝', 'আমাদের মৌ বাক্স থেকে সংগ্রহ করা ঘন সরিষা মধু।', 'সিরাজগঞ্জ', $room, ['is_featured' => true, 'sold_count' => 35], [['৫০০ গ্রাম', 350, 40, 400], ['১ কেজি', 650, 20, null]]],
            ['honey', 'litchi-honey', 'লিচু ফুলের মধু', '🍯', 'লিচু ফুলের সুগন্ধি ও মিষ্টি মধু।', 'দিনাজপুর', $room, ['is_featured' => true, 'sold_count' => 22], [['৫০০ গ্রাম', 450, 18, null], ['১ কেজি', 850, 4, null]]],
            ['honey', 'blackseed-honey', 'কালোজিরা ফুলের মধু', '🍯', 'গাঢ় রঙের স্বতন্ত্র স্বাদের কালোজিরা মধু।', 'শরীয়তপুর', $room, ['sold_count' => 15], [['৫০০ গ্রাম', 550, 15, null], ['১ কেজি', 1050, 8, null]]],
            ['honey', 'pure-ghee', 'খাঁটি গাওয়া ঘি', '🧈', 'দেশি গরুর দুধের সর থেকে তৈরি ঘি।', 'পাবনা', $room, ['is_featured' => true, 'sold_count' => 28], [['২৫০ গ্রাম', 450, 20, null], ['৫০০ গ্রাম', 850, 14, 900]]],
            ['fruits', 'seasonal-mango', 'হিমসাগর আম', '🥭', 'গাছপাকা মিষ্টি হিমসাগর আম।', 'চাঁপাইনবাবগঞ্জ', 'ঘরের তাপমাত্রায় রাখুন, পাকলে ফ্রিজে রাখুন।', ['is_seasonal' => true, 'season_start_month' => 5, 'season_end_month' => 7], [['৫ কেজি', 650, 20, null], ['১০ কেজি', 1200, 10, null]]],
            ['fruits', 'guava', 'দেশি পেয়ারা', '🍐', 'কচকচে তাজা পেয়ারা।', 'বরিশাল', $fridge, ['sold_count' => 9], [['১ কেজি', 180, 25, null], ['২ কেজি', 340, 15, null]]],
            ['vegetables', 'seasonal-vegetables', 'তাজা মৌসুমি সবজি', '🥦', 'বাছাই করা তাজা সবজির ঝুড়ি।', 'মানিকগঞ্জ', $fridge, ['is_featured' => true, 'harvest_date' => today()->subDay(), 'sold_count' => 30], [['৫০০ গ্রাম', 70, 30, null], ['১ কেজি', 120, 40, null], ['২ কেজি', 230, 20, null]]],
            ['vegetables', 'tomato', 'দেশি টমেটো', '🍅', 'রাসায়নিকমুক্ত চাষের পাকা টমেটো।', 'যশোর', $fridge, ['harvest_date' => today()->subDays(2)], [['৫০০ গ্রাম', 60, 35, null], ['১ কেজি', 110, 25, null]]],
            ['grains', 'brown-rice', 'ঢেঁকি ছাঁটা লাল চাল', '🌾', 'পুষ্টিগুণ অটুট রাখা ঢেঁকি ছাঁটা চাল।', 'দিনাজপুর', $room, ['sold_count' => 18], [['২ কেজি', 220, 50, null], ['৫ কেজি', 520, 30, null]]],
            ['grains', 'red-lentil', 'দেশি মসুর ডাল', '🫘', 'ছোট দানার সুস্বাদু দেশি ডাল।', 'ফরিদপুর', $room, [], [['১ কেজি', 170, 45, null], ['২ কেজি', 330, 3, null]]],
            ['spices', 'turmeric', 'হলুদ গুঁড়া', '🟡', 'নিজস্ব তত্ত্বাবধানে ভাঙানো হলুদ।', 'রাঙামাটি', $room, [], [['২০০ গ্রাম', 130, 40, null], ['৫০০ গ্রাম', 300, 22, null]]],
            ['spices', 'mixed-nuts', 'মধুমাখা মিক্সড বাদাম', '🥜', 'আমাদের মধুতে ডুবানো কাজু, কাঠবাদাম ও কিসমিস।', 'নিজস্ব প্রস্তুত', $room, ['is_featured' => true, 'sold_count' => 20], [['২৫০ গ্রাম', 420, 16, 480], ['৫০০ গ্রাম', 800, 10, null]]],
            ['dairy', 'fresh-milk', 'খামারের টাটকা দুধ', '🥛', 'প্রতিদিন সকালে সংগ্রহ করা গরুর দুধ।', 'সিরাজগঞ্জ', $fridge.' দ্রুত ব্যবহার করুন।', [], [['১ লিটার', 100, 20, null]]],
            ['care', 'beeswax', 'প্রাকৃতিক মৌমোম', '🕯️', 'মৌচাক থেকে সংগ্রহ করা পরিশোধিত মোম।', 'নিজস্ব মৌ খামার', $room, [], [['১০০ গ্রাম', 200, 14, null]]],
        ];

        foreach ($products as [$category, $slug, $name, $emoji, $short, $origin, $storage, $extra, $variants]) {
            $product = Product::create($extra + [
                'category_id' => $categories[$category]->id,
                'name' => $name,
                'slug' => $slug,
                'emoji' => $emoji,
                'short_description' => $short,
                'description' => $short.' অর্ডারের আগে আপনার পছন্দমতো ওজন নির্বাচন করুন।',
                'origin' => $origin,
                'storage_instructions' => $storage,
            ]);

            foreach ($variants as $i => [$label, $price, $stock, $compare]) {
                $product->variants()->create(['label' => $label, 'price' => $price, 'stock' => $stock, 'compare_price' => $compare, 'sort_order' => $i]);
            }
        }
    }
}
