<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Records what happened to the money of a cancelled order. The transfer itself is made outside the site. */
class RefundController extends Controller
{
    public function store(Request $request, Order $order)
    {
        if (is_string($trx = $request->input('refund_trx'))) {
            $request->merge(['refund_trx' => strtoupper(trim($trx)) ?: null]);
        }

        $refunding = $request->input('refund_status') === 'refunded';
        $wallet = $refunding && in_array($request->input('refund_method'), ['bkash', 'nagad'], true);

        $data = $request->validate([
            'refund_status' => ['required', Rule::in(array_keys(Order::REFUND_STATUSES))],
            'refund_amount' => [Rule::requiredIf($refunding), 'nullable', 'numeric', 'min:1'],
            'refund_method' => [Rule::requiredIf($refunding), 'nullable', Rule::in(array_keys(Order::REFUND_METHODS))],
            'refund_trx' => [Rule::requiredIf($wallet), 'nullable', 'string', 'min:6', 'max:60', 'regex:/^[A-Z0-9]+$/', Rule::unique('orders', 'refund_trx')],
            'refund_note' => ['nullable', 'string', 'max:200'],
        ], [
            'refund_trx.unique' => 'এই ট্রানজ্যাকশন আইডি অন্য একটি ফেরতে ব্যবহার হয়েছে।',
            'refund_trx.required' => 'বিকাশ/নগদে ফেরত দিলে ট্রানজ্যাকশন আইডি দিন।',
            'refund_trx.regex' => 'ট্রানজ্যাকশন আইডিতে শুধু ইংরেজি অক্ষর ও সংখ্যা দিন।',
        ], [
            'refund_status' => 'সিদ্ধান্ত', 'refund_amount' => 'ফেরতের পরিমাণ', 'refund_method' => 'ফেরতের মাধ্যম',
            'refund_trx' => 'ট্রানজ্যাকশন আইডি', 'refund_note' => 'নোট',
        ]);

        $error = DB::transaction(function () use ($request, $order, $data, $refunding, $wallet) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (! $locked->refundIsPending()) {
                return 'এই অর্ডারে ফেরতের কোনো সিদ্ধান্ত বাকি নেই।';
            }

            $status = $data['refund_status'];
            $amount = $refunding ? round((float) $data['refund_amount'], 2) : 0.0;
            $limit = $locked->refundable_amount;
            $note = trim((string) ($data['refund_note'] ?? ''));

            if ($amount > $limit) {
                return 'নেওয়া টাকার ('.money($limit).') চেয়ে বেশি ফেরত লেখা যাবে না।';
            }
            if ($status === 'not_received' && $locked->money_received > 0) {
                return 'টাকা যাচাই করা হয়েছিল, তাই "টাকা আসেনি" লেখা যাবে না।';
            }
            // keeping any of the customer's money always needs a reason on record
            if (($status === 'kept' || ($refunding && $amount < $limit)) && $note === '') {
                return 'পুরো টাকা ফেরত না দিলে নোটে কারণ লিখুন।';
            }

            $locked->update([
                'refund_status' => $status,
                'refund_amount' => $amount,
                'refund_method' => $refunding ? $data['refund_method'] : null,
                'refund_trx' => $wallet ? $data['refund_trx'] : null,
                'refund_note' => $note ?: null,
                'refunded_at' => now(),
                'refund_user_id' => $request->user()->id,
            ]);
            $locked->histories()->create([
                'status' => $locked->status,
                'user_id' => $request->user()->id,
                'note' => $refunding ? money($amount).' ফেরত দেওয়া হয়েছে' : Order::REFUND_STATUSES[$status],
            ]);

            return null;
        });

        return $error
            ? back()->withInput()->with('error', $error)
            : back()->with('success', 'ফেরতের হিসাব সংরক্ষণ করা হয়েছে।');
    }

    /** Owner only: clear a wrong entry so it can be written again. The history keeps both. */
    public function destroy(Request $request, Order $order)
    {
        abort_unless($request->user()->role === 'owner', 403);

        $cleared = DB::transaction(function () use ($request, $order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if (! $locked->refund_status) {
                return false;
            }

            $old = Order::REFUND_STATUSES[$locked->refund_status].($locked->refund_amount > 0 ? ' ('.money($locked->refund_amount).($locked->refund_trx ? ', '.$locked->refund_trx : '').')' : '');
            $locked->update(['refund_status' => null, 'refund_amount' => 0, 'refund_method' => null, 'refund_trx' => null, 'refund_note' => null, 'refunded_at' => null, 'refund_user_id' => null]);
            $locked->histories()->create(['status' => $locked->status, 'user_id' => $request->user()->id, 'note' => 'ফেরতের আগের হিসাব মুছে ফেলা হয়েছে: '.$old]);

            return true;
        });

        return $cleared
            ? back()->with('success', 'ফেরতের হিসাব মুছে ফেলা হয়েছে। সঠিক তথ্য আবার লিখুন।')
            : back()->with('error', 'মোছার মতো কোনো হিসাব নেই।');
    }
}
