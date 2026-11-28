<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        $zones = DeliveryZone::query()
            ->withCount('orders')
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->query('status'), fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('fee')->orderBy('id')
            ->paginate(15)->withQueryString();

        $stats = [
            'total' => DeliveryZone::count(),
            'active' => DeliveryZone::where('is_active', true)->count(),
            'minFee' => DeliveryZone::where('is_active', true)->min('fee'),
        ];

        return view('admin.zones.index', compact('zones', 'stats'));
    }

    public function create()
    {
        return view('admin.zones.form', ['zone' => new DeliveryZone(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        DeliveryZone::create($this->validated($request, new DeliveryZone));

        return redirect()->route('admin.zones.index')->with('success', 'ডেলিভারি এলাকা যোগ করা হয়েছে।');
    }

    public function edit(DeliveryZone $zone)
    {
        return view('admin.zones.form', ['zone' => $zone->loadCount('orders')]);
    }

    public function update(Request $request, DeliveryZone $zone)
    {
        $zone->update($this->validated($request, $zone));

        return redirect()->route('admin.zones.index')->with('success', 'ডেলিভারি এলাকা হালনাগাদ হয়েছে।');
    }

    public function destroy(DeliveryZone $zone)
    {
        // deleting would blank the zone on past orders
        if ($zone->orders()->exists()) {
            return back()->with('error', 'এই এলাকায় অর্ডার আছে, তাই মুছে ফেলা যাবে না। প্রয়োজনে নিষ্ক্রিয় করুন।');
        }

        $zone->delete();

        return redirect()->route('admin.zones.index')->with('success', 'ডেলিভারি এলাকা মুছে ফেলা হয়েছে।');
    }

    private function validated(Request $request, DeliveryZone $zone): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('delivery_zones', 'name')->ignore($zone->id)],
            'fee' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [], ['name' => 'এলাকার নাম', 'fee' => 'ডেলিভারি চার্জ']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
