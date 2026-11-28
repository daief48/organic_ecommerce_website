<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Shop\CheckoutController;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->latest()->latest('id')->paginate(10),
            'activeCount' => $user->orders()->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'completedCount' => $user->orders()->where('status', 'completed')->count(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->merge([
            'phone' => CheckoutController::normalisePhone($request->input('phone')),
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) ?: null : $request->input('email'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.CheckoutController::PHONE_REGEX, Rule::unique('users', 'phone')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'phone.unique' => 'এই মোবাইল নম্বরটি অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।',
            'email.unique' => 'এই ইমেইলটি অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।',
        ]);

        $user->update($data);

        return redirect()->route('account.index')->with('success', 'প্রোফাইল হালনাগাদ হয়েছে।');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'বর্তমান পাসওয়ার্ড দিন।',
            'current_password.current_password' => 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'password.confirmed' => 'দুইবার লেখা পাসওয়ার্ড মেলেনি।',
            'password.different' => 'নতুন পাসওয়ার্ডটি আগেরটির থেকে ভিন্ন হতে হবে।',
        ]);

        // a new remember token signs out "remember me" cookies on other devices
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return redirect()->route('account.index')->with('success', 'পাসওয়ার্ড পরিবর্তন হয়েছে।');
    }

    public function showOrder(Request $request, Order $order)
    {
        $this->ensureOwner($request, $order);

        return view('account.order', ['order' => $order->load('items', 'histories', 'zone')]);
    }

    public function cancelOrder(Request $request, Order $order, OrderService $orders)
    {
        $this->ensureOwner($request, $order);

        try {
            // lock first: staff may confirm the order between the check and the cancel
            DB::transaction(function () use ($request, $order, $orders) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);

                if (! $locked->canCustomerCancel()) {
                    throw new DomainException('অর্ডারটি আর বাতিল করা যাবে না। প্রয়োজনে আমাদের সাথে যোগাযোগ করুন।');
                }

                $orders->changeStatus($locked, 'cancelled', $request->user(), 'গ্রাহক বাতিল করেছেন', 'customer_request');
            });
        } catch (DomainException $e) {
            return redirect()->route('account.orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->route('account.orders.show', $order)->with('success', 'অর্ডারটি বাতিল করা হয়েছে।');
    }

    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === $request->user()->id, 404);
    }
}
