<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $coupons = Coupon::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where('code', 'like', "%{$term}%"))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('ends_at')->orWhereDate('ends_at', '>=', today())))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->query('status') === 'expired', fn ($q) => $q->whereDate('ends_at', '<', today()))
            ->latest('id')
            ->paginate(15)->withQueryString();

        $stats = [
            'total' => Coupon::count(),
            'active' => Coupon::where('is_active', true)->where(fn ($w) => $w->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))->count(),
            'expired' => Coupon::whereDate('ends_at', '<', today())->count(),
            'used' => (int) Coupon::sum('used_count'),
        ];

        return view('admin.coupons.index', compact('coupons', 'stats'));
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'percent', 'min_order' => 0, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Coupon::create($this->validated($request, new Coupon));

        return redirect()->route('admin.coupons.index')->with('success', 'কুপন তৈরি হয়েছে।');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('success', 'কুপন হালনাগাদ হয়েছে।');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', 'কুপন মুছে ফেলা হয়েছে।');
    }

    private function validated(Request $request, Coupon $coupon): array
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01', $request->input('type') === 'percent' ? 'max:100' : 'max:99999999'],
            'min_order' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:99999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => array_merge(['nullable', 'date'], $request->filled('starts_at') ? ['after_or_equal:starts_at'] : []),
        ], ['code.regex' => 'কুপন কোডে শুধু ইংরেজি অক্ষর, সংখ্যা, - এবং _ ব্যবহার করুন।'], [
            'code' => 'কুপন কোড', 'type' => 'ছাড়ের ধরন', 'value' => 'ছাড়ের পরিমাণ', 'min_order' => 'ন্যূনতম অর্ডার',
            'max_discount' => 'সর্বোচ্চ ছাড়', 'usage_limit' => 'ব্যবহার সীমা', 'starts_at' => 'শুরুর তারিখ', 'ends_at' => 'শেষের তারিখ',
        ]);

        $data['min_order'] = $data['min_order'] ?? 0;
        // a cap only makes sense for percentage discounts
        $data['max_discount'] = $data['type'] === 'percent' ? ($data['max_discount'] ?? null) : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
