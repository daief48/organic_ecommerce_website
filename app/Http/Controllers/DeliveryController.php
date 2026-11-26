<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;

/** The rider only ever sees orders assigned to them. */
class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $done = $request->query('tab') === 'done';
        $mine = fn () => Order::where('delivery_user_id', $request->user()->id);

        $orders = $mine()
            ->when($done,
                fn ($q) => $q->whereIn('status', ['completed', 'cancelled'])->latest('updated_at'),
                fn ($q) => $q->whereNotIn('status', ['completed', 'cancelled'])
                    ->orderByRaw("CASE WHEN status = 'out_for_delivery' THEN 0 ELSE 1 END")
                    ->oldest())
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('delivery.index', [
            'orders' => $orders,
            'done' => $done,
            'activeCount' => $mine()->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'completedToday' => $mine()->where('status', 'completed')->where('completed_at', '>=', today())->count(),
        ]);
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeRider($request, $order);
        $order->load(['items', 'histories', 'zone']);

        return view('delivery.show', compact('order'));
    }

    /** action=complete (out_for_delivery only) or action=note (report a problem). */
    public function status(Request $request, Order $order, OrderService $orders)
    {
        $this->authorizeRider($request, $order);

        $data = $request->validate([
            'action' => ['required', 'in:complete,note'],
            'note' => ['required_if:action,note', 'nullable', 'string', 'max:200'],
        ], [
            'note.required_if' => 'সমস্যাটি লিখুন।',
        ]);

        if ($data['action'] === 'note') {
            if (in_array($order->status, ['completed', 'cancelled'], true)) {
                return back()->with('error', 'এই অর্ডারে আর নোট যোগ করা যাবে না।');
            }
            $order->histories()->create([
                'status' => $order->status,
                'user_id' => $request->user()->id,
                'note' => 'ডেলিভারি সমস্যা: '.$data['note'],
            ]);

            return back()->with('success', 'আপনার নোট অফিসে জানানো হয়েছে।');
        }

        if ($order->status !== 'out_for_delivery') {
            return back()->with('error', 'শুধু ডেলিভারিতে থাকা অর্ডার সম্পন্ন করা যায়।');
        }

        try {
            $orders->changeStatus($order, 'completed', $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('delivery.index')->with('success', 'ডেলিভারি সম্পন্ন হিসেবে সংরক্ষণ করা হয়েছে।');
    }

    private function authorizeRider(Request $request, Order $order): void
    {
        abort_unless((int) $order->delivery_user_id === (int) $request->user()->id, 403);
    }
}
