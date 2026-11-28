<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\BlockedPhone;
use App\Models\Order;
use Illuminate\Http\Request;

class BlockedPhoneController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->query('q')) ? CheckoutController::normalisePhone($request->query('q')) : '';

        $phones = BlockedPhone::with('user')
            ->when($q !== '', fn ($query) => $query->where('phone', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => BlockedPhone::count(),
            'recent' => BlockedPhone::where('created_at', '>=', now()->subDays(30))->count(),
            'orders' => Order::whereIn('phone', BlockedPhone::select('phone'))->count(),
        ];

        // orders placed with each number on this page, in one query
        $orderCounts = Order::whereIn('phone', $phones->pluck('phone'))
            ->selectRaw('phone, count(*) as total')
            ->groupBy('phone')
            ->pluck('total', 'phone');

        return view('admin.blocked.index', compact('phones', 'q', 'stats', 'orderCounts'));
    }

    /** Blocking an already blocked number only updates the reason. */
    public function store(Request $request)
    {
        $request->merge(['phone' => CheckoutController::normalisePhone($request->input('phone'))]);

        $data = $request->validate([
            'phone' => ['required', 'regex:'.CheckoutController::PHONE_REGEX],
            'reason' => ['nullable', 'string', 'max:200'],
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
        ], ['reason' => 'কারণ']);

        BlockedPhone::updateOrCreate(
            ['phone' => $data['phone']],
            // blocking again without a reason keeps the old one
            array_filter(['reason' => $data['reason'] ?? null]) + ['user_id' => $request->user()->id],
        );

        return back()->with('success', 'নম্বরটি ব্লক করা হয়েছে।');
    }

    public function destroy(BlockedPhone $blockedPhone)
    {
        $blockedPhone->delete();

        return back()->with('success', 'নম্বরটি আনব্লক করা হয়েছে।');
    }
}
