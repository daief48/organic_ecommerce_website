<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\RiskService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'payment' => ['nullable', Rule::in(['unverified', 'refund'])],
        ]);

        $query = Order::query()
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                // stored numbers are latin digits without +88 or separators
                $phone = '%'.addcslashes(CheckoutController::normalisePhone($term) ?: $term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('order_number', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('phone', 'like', $phone));
            })
            ->when($filters['payment'] ?? null, fn ($q, $payment) => $payment === 'refund' ? $q->awaitingRefund() : $q->awaitingVerification())
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to));

        $counts = (clone $query)->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        $orders = $query
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        $unverifiedCount = Order::awaitingVerification()->count();
        $refundCount = Order::awaitingRefund()->count();
        $risks = app(RiskService::class)->assessMany($orders->getCollection());

        return view('admin.orders.index', compact('orders', 'counts', 'filters', 'unverifiedCount', 'refundCount', 'risks'));
    }

    public function show(Order $order)
    {
        $order->load(['items', 'histories.user', 'zone', 'deliveryPerson', 'user']);
        // the assigned rider stays listed even if disabled since, so saving does not unassign silently
        $riders = User::where(fn ($q) => $q->where('role', 'delivery')->where('is_active', true))
            ->when($order->delivery_user_id, fn ($q, $id) => $q->orWhere('id', $id))
            ->orderBy('name')->get();

        $risk = app(RiskService::class)->assess($order);
        $pastOrders = Order::where('phone', $order->phone)->where('id', '!=', $order->id)->latest('id')->take(5)->get();

        return view('admin.orders.show', compact('order', 'riders', 'risk', 'pastOrders'));
    }

    public function invoice(Order $order)
    {
        $order->load(['items', 'zone']);

        return view('admin.orders.invoice', compact('order'));
    }

    public function status(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'note' => ['nullable', 'string', 'max:200'],
            'cancel_reason' => ['nullable', 'required_if:status,cancelled', Rule::in(array_keys(Order::CANCEL_REASONS))],
        ], [
            'cancel_reason.required_if' => 'বাতিলের কারণ বাছুন।',
        ]);

        try {
            $orders->changeStatus($order, $data['status'], $request->user(), $data['note'] ?? null, $data['cancel_reason'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'অর্ডারের অবস্থা হালনাগাদ হয়েছে: '.$order->status_label);
    }

    public function assign(Request $request, Order $order)
    {
        $data = $request->validate([
            'delivery_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'delivery')->where('is_active', true)],
            'courier_name' => ['nullable', 'string', 'max:100'],
        ], [
            'delivery_user_id.exists' => 'সক্রিয় ডেলিভারি কর্মী নির্বাচন করুন।',
        ]);

        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'সম্পন্ন বা বাতিল অর্ডারে ডেলিভারি পরিবর্তন করা যাবে না।');
        }
        if (! empty($data['delivery_user_id']) && ! empty($data['courier_name'])) {
            return back()->with('error', 'ডেলিভারি কর্মী অথবা কুরিয়ার — যেকোনো একটি দিন।');
        }

        $order->update([
            'delivery_user_id' => $data['delivery_user_id'] ?? null,
            'courier_name' => $data['courier_name'] ?? null,
        ]);

        return back()->with('success', 'ডেলিভারির দায়িত্ব সংরক্ষণ করা হয়েছে।');
    }

    /** Record the outcome of a confirmation call. */
    public function call(Request $request, Order $order)
    {
        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'সম্পন্ন বা বাতিল অর্ডারে কলের তথ্য রাখা যাবে না।');
        }

        $data = $request->validate([
            'call_status' => ['required', Rule::in(array_keys(Order::CALL_STATUSES))],
            'call_note' => ['nullable', 'string', 'max:200'],
        ]);

        $order->update([
            'call_status' => $data['call_status'],
            'call_note' => $data['call_note'] ?? null,
            'called_at' => now(),
            'call_attempts' => $order->call_attempts + 1,
        ]);

        return back()->with('success', 'ফোন কলের তথ্য সংরক্ষণ করা হয়েছে।');
    }

    /** Mark a bKash / Nagad payment, or the advance of a cash on delivery order, as verified. */
    public function payment(Request $request, Order $order)
    {
        $verified = DB::transaction(function () use ($request, $order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            $advance = $locked->advanceIsPending();
            if (($locked->payment_method === 'cod' && ! $advance) || $locked->payment_status === 'paid' || $locked->status === 'cancelled') {
                return false;
            }

            $locked->update($advance ? ['advance_verified_at' => now()] : ['payment_status' => 'paid']);
            $locked->histories()->create([
                'status' => $locked->status,
                'user_id' => $request->user()->id,
                'note' => $advance
                    ? 'অগ্রিম '.money($locked->advance_amount).' যাচাই করা হয়েছে'
                    : $locked->payment_method_label.' পেমেন্ট যাচাই করা হয়েছে',
            ]);

            return true;
        });

        return $verified
            ? back()->with('success', 'পেমেন্ট যাচাই করা হয়েছে।')
            : back()->with('error', 'এই অর্ডারের পেমেন্ট যাচাই করা যাবে না।');
    }
}
