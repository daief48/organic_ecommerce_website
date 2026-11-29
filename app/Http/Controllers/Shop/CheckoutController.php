<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\AdvanceRequired;
use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Services\Cart;
use App\Services\OrderService;
use App\Services\RiskService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public const PHONE_REGEX = '/^01\d{9}$/';

    /** Session key holding the ids of orders placed from this browser session. */
    private const PLACED = 'placed_orders';

    /** Bengali digits to latin, drop separators and the +88 country prefix. */
    public static function normalisePhone(mixed $phone): string
    {
        if (! is_scalar($phone)) {
            return '';
        }

        $phone = strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $phone = preg_replace('/[\s\-()]+/', '', $phone);

        return preg_replace('/^\+?88(?=01)/', '', $phone);
    }

    public function index(Cart $cart)
    {
        if ($redirect = $this->blocked($cart)) {
            return $redirect;
        }

        return view('shop.checkout', [
            'cart' => $cart,
            'items' => $cart->items(),
            'zones' => DeliveryZone::active()->get(),
            'methods' => $this->paymentMethods(),
            'user' => auth()->user(),
            // only the size rule can be shown up front; the others depend on the phone number
            'advanceThreshold' => app(RiskService::class)->advanceThreshold(),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders)
    {
        if ($redirect = $this->blocked($cart)) {
            return $redirect;
        }

        $request->merge(['phone' => self::normalisePhone($request->input('phone'))]);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.self::PHONE_REGEX],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'delivery_zone_id' => ['required', 'integer', Rule::exists('delivery_zones', 'id')->where('is_active', true)],
            'payment_method' => ['required', Rule::in(array_keys($this->paymentMethods()))],
            'transaction_id' => ['nullable', 'required_if:payment_method,bkash,nagad', 'string', 'min:6', 'max:60', 'regex:/^[A-Za-z0-9]+$/'],
            'note' => ['nullable', 'string', 'max:500'],
            // the totals the page showed, per delivery zone
            'quoted' => ['nullable', 'array'],
            'quoted.*' => ['numeric'],
            'advance_method' => ['nullable', 'required_with:advance_transaction_id', Rule::in(array_keys(array_diff_key($this->paymentMethods(), ['cod' => 0])))],
            'advance_transaction_id' => ['nullable', 'string', 'min:6', 'max:60', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'address.min' => 'পূর্ণ ঠিকানা লিখুন (কমপক্ষে ১০ অক্ষর)।',
            'transaction_id.required_if' => 'বিকাশ/নগদ পেমেন্টের ট্রানজ্যাকশন আইডি দিন।',
            'transaction_id.min' => 'ট্রানজ্যাকশন আইডিটি সঠিক নয়।',
            'transaction_id.regex' => 'ট্রানজ্যাকশন আইডিতে শুধু ইংরেজি অক্ষর ও সংখ্যা দিন।',
            'advance_method.required_with' => 'অগ্রিম কোন মাধ্যমে পাঠিয়েছেন তা বাছুন।',
            'advance_transaction_id.min' => 'ট্রানজ্যাকশন আইডিটি সঠিক নয়।',
            'advance_transaction_id.regex' => 'ট্রানজ্যাকশন আইডিতে শুধু ইংরেজি অক্ষর ও সংখ্যা দিন।',
        ]);

        try {
            $order = $orders->place($data + ['ip_address' => $request->ip()], $request->user());
        } catch (AdvanceRequired $e) {
            return redirect()->route('checkout.index')->withInput()
                ->with('advance_required', $e->amount)
                ->withErrors(['advance_transaction_id' => $e->getMessage()]);
        } catch (DomainException $e) {
            return redirect()->route('checkout.index')->withInput()->with('error', $e->getMessage());
        }

        $request->session()->push(self::PLACED, $order->id);

        return redirect()->route('checkout.success', $order);
    }

    public function success(Request $request, Order $order)
    {
        $placedHere = in_array($order->id, $request->session()->get(self::PLACED, []), true);
        $owner = $request->user() && (int) $order->user_id === $request->user()->id;

        // 404 rather than 403: do not confirm that an order number exists
        abort_unless($placedHere || $owner, 404);

        return view('shop.success', ['order' => $order->load('items', 'zone')]);
    }

    /** Checkout needs a non-empty cart in which every line can still be ordered. */
    private function blocked(Cart $cart)
    {
        if ($cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'আপনার কার্ট খালি।');
        }
        if ($cart->items()->contains(fn ($item) => ! $item->available)) {
            return redirect()->route('cart.index')->with('error', 'কার্টের কিছু পণ্য এখন পর্যাপ্ত নেই। পরিমাণ ঠিক করে আবার চেষ্টা করুন।');
        }

        return null;
    }

    /** bKash / Nagad are manual transfers, so they are offered only when a receiving number is set. */
    private function paymentMethods(): array
    {
        return array_filter(
            Order::PAYMENT_METHODS,
            fn ($method) => $method === 'cod' || filled(setting($method.'_number')),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
