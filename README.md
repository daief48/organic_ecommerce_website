# Imayra Bee & Honey Farm — অনলাইন দোকান

Laravel 12 · PHP 8.2 · MySQL/MariaDB · Tailwind 4 · Alpine.js. Single-vendor shop with a Bengali interface.

## চালানোর নিয়ম

1. XAMPP থেকে MySQL চালু করুন।
2. প্রজেক্ট ফোল্ডারে: `php artisan serve --port=8765`
3. ব্রাউজারে: http://127.0.0.1:8765

## নতুন কম্পিউটারে সেটআপ

```
composer install
npm install
npm run build
copy .env.example .env        (তারপর DB তথ্য ঠিক করুন)
php artisan key:generate
(ডাটাবেস তৈরি করুন: imayra_farm)
php artisan migrate --seed
php artisan shop:product-photos   # নমুনা পণ্যে ফ্রি-লাইসেন্স ছবি বসায় (migrate:fresh করলে আবার চালান)
php artisan storage:link
```

নমুনা অর্ডার ও মতামত (শুধু পরীক্ষার জন্য): `php artisan db:seed --class=DemoSeeder`

## লোগো

যেকোনো একটি উপায়:
- অ্যাডমিন → সেটিংস → লোগো আপলোড
- `php artisan shop:logo "path\to\logo.jpg"`

চারপাশের সাদা অংশ নিজে থেকেই কেটে যায়।

## ইমেইল (SMTP) সেটআপ

গ্রাহক চেকআউটে ইমেইল দিলে অর্ডার করার সময় এবং অর্ডারের অবস্থা বদলালে ইমেইল যায়। শুরুতে `MAIL_MAILER=log` থাকে, অর্থাৎ মেইল পাঠানো হয় না, শুধু `storage/logs/laravel.log` ফাইলে লেখা হয়। আসল মেইল পাঠাতে `.env` ফাইলে আপনার মেইল সেবার তথ্য দিন:

```
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=orders@yourdomain.com
MAIL_PASSWORD="আপনার পাসওয়ার্ড"
MAIL_FROM_ADDRESS="orders@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
MAIL_TIMEOUT=10
```

- পোর্ট 587 হলে `MAIL_SCHEME=null`, পোর্ট 465 হলে `MAIL_SCHEME=smtps`।
- `MAIL_FROM_ADDRESS` অবশ্যই বদলান। বেশিরভাগ সেবায় এটি `MAIL_USERNAME`-এর ঠিকানা বা যাচাই করা ডোমেইনের হতে হয়।
- Gmail ব্যবহার করলে `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, আর সাধারণ পাসওয়ার্ডের বদলে Google অ্যাকাউন্টের App Password দিন।
- মেইলে প্রেরকের নাম আসে `MAIL_FROM_NAME` থেকে; অ্যাডমিন সেটিংসে দোকানের নাম বদলালে এটি নিজে থেকে বদলায় না।
- `MAIL_TIMEOUT`: মেইল সার্ভার সাড়া না দিলে কত সেকেন্ড অপেক্ষা করা হবে।

`.env` বদলানোর পর `php artisan config:clear` চালান, তারপর পরীক্ষা করুন:

```
php artisan shop:test-mail you@example.com
```

পাঠাতে না পারলে কমান্ডটি কারণ দেখায়। মেইল না গেলেও অর্ডার আটকায় না, তবে চেকআউট কিছুটা ধীর হতে পারে; ব্যর্থতার বিবরণ লগ ফাইলে থাকে।

## পরীক্ষামূলক অ্যাকাউন্ট (পাসওয়ার্ড: `password`)

| ভূমিকা | মোবাইল | কী করতে পারেন |
|---|---|---|
| মালিক | 01700000001 | সব কিছু |
| ব্যবস্থাপক | 01700000002 | পণ্য, অর্ডার, গ্রাহক, প্রচার |
| স্টক কর্মী | 01700000003 | মজুত |
| ডেলিভারি কর্মী | 01700000004 | নিজের ডেলিভারি |
| গ্রাহক | 01700000005 | কেনাকাটা, অর্ডার দেখা |

## লাইভ করার আগে অবশ্যই

- `php artisan migrate:fresh --seed` দিয়ে নমুনা অর্ডার মুছুন (সব ডাটা মুছে যায়), তারপর সব পাসওয়ার্ড বদলান ও অপ্রয়োজনীয় অ্যাকাউন্ট মুছুন।
- পণ্য, দাম, উৎস, ছবি, ফোন, ঠিকানা, বিকাশ/নগদ নম্বর আসল তথ্য দিয়ে বদলান (এখনকার সব তথ্য নমুনা)।
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, আসল `APP_URL`, শক্ত DB পাসওয়ার্ড, আসল SMTP (উপরে "ইমেইল (SMTP) সেটআপ" দেখুন; এখন ইমেইল শুধু লগে লেখা হয়)।

## সীমাবদ্ধতা

- বিকাশ/নগদ: কোনো পেমেন্ট গেটওয়ে নেই। গ্রাহক Transaction ID দেন, অ্যাডমিন যাচাই করে "পরিশোধিত" করেন। যাচাই না করা অর্ডারও পাঠানো যায় (সতর্কবার্তা দেখায়)।
- SMS নোটিফিকেশন নেই।
- দ্বিতীয় ধাপের সুবিধা (সরবরাহকারী, নিয়মিত সরবরাহ, পুরস্কার পয়েন্ট, স্বয়ংক্রিয় প্রচার, বিস্তারিত ট্র্যাকিং) করা হয়নি।

## টেস্ট

`php artisan test`
