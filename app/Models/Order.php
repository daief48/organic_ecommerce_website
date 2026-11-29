<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'অর্ডার এসেছে',
        'confirmed' => 'যাচাই ও নিশ্চিত',
        'packing' => 'প্যাকেট তৈরি হচ্ছে',
        'out_for_delivery' => 'ডেলিভারিতে',
        'completed' => 'সম্পন্ন',
        'cancelled' => 'বাতিল',
    ];

    /** Allowed next statuses. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['packing', 'cancelled'],
        'packing' => ['out_for_delivery', 'cancelled'],
        'out_for_delivery' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const PAYMENT_METHODS = ['cod' => 'ক্যাশ অন ডেলিভারি', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ'];

    public const PAYMENT_STATUSES = ['unpaid' => 'অপরিশোধিত', 'pending_verification' => 'যাচাই বাকি', 'paid' => 'পরিশোধিত'];

    /** Why an order was cancelled. */
    public const CANCEL_REASONS = [
        'refused' => 'পার্সেল নেননি',
        'unreachable' => 'ফোনে পাওয়া যায়নি',
        'fake' => 'ভুয়া অর্ডার',
        'customer_request' => 'গ্রাহক নিজে বাতিল করেছেন',
        'stock' => 'পণ্য দেওয়া সম্ভব হয়নি',
        'other' => 'অন্যান্য',
    ];

    /** Cancel reasons that count against the customer. */
    public const FAULT_REASONS = ['refused', 'unreachable', 'fake'];

    public const CALL_STATUSES = ['confirmed' => 'ফোনে নিশ্চিত করেছেন', 'no_answer' => 'ফোন ধরেননি', 'callback' => 'পরে ফোন দিতে বলেছেন'];

    /** What was decided about the money of a cancelled order. */
    public const REFUND_STATUSES = ['refunded' => 'ফেরত দেওয়া হয়েছে', 'kept' => 'ফেরত দেওয়া হবে না', 'not_received' => 'টাকা আসেনি'];

    public const REFUND_METHODS = ['bkash' => 'বিকাশ', 'nagad' => 'নগদ', 'cash' => 'নগদ টাকা (হাতে)'];

    protected $fillable = [
        'order_number', 'user_id', 'customer_name', 'phone', 'email', 'address', 'delivery_zone_id',
        'subtotal', 'discount', 'delivery_fee', 'total', 'coupon_code', 'payment_method', 'payment_status',
        'transaction_id', 'status', 'delivery_user_id', 'courier_name', 'note', 'completed_at',
        'ip_address', 'advance_amount', 'advance_method', 'advance_verified_at',
        'call_status', 'call_note', 'called_at', 'call_attempts', 'cancel_reason',
        'refund_status', 'refund_amount', 'refund_method', 'refund_trx', 'refund_note', 'refunded_at', 'refund_user_id',
    ];

    protected function casts(): array { return ['completed_at' => 'datetime', 'advance_verified_at' => 'datetime', 'called_at' => 'datetime', 'refunded_at' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function histories() { return $this->hasMany(OrderStatusHistory::class)->orderBy('id'); }
    public function zone() { return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id'); }
    public function deliveryPerson() { return $this->belongsTo(User::class, 'delivery_user_id'); }

    public function getStatusLabelAttribute(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function getPaymentMethodLabelAttribute(): string { return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method; }
    public function getPaymentStatusLabelAttribute(): string { return self::PAYMENT_STATUSES[$this->payment_status] ?? $this->payment_status; }

    public function getCallStatusLabelAttribute(): ?string { return self::CALL_STATUSES[$this->call_status] ?? null; }
    public function getCancelReasonLabelAttribute(): ?string { return self::CANCEL_REASONS[$this->cancel_reason] ?? null; }

    /** An advance was sent but staff have not matched it with the bKash / Nagad statement yet. */
    public function advanceIsPending(): bool { return (float) $this->advance_amount > 0 && ! $this->advance_verified_at; }

    /** Money still to be collected from the customer. Only a verified advance is deducted. */
    public function getAmountDueAttribute(): float
    {
        if ($this->payment_status === 'paid' || $this->status === 'cancelled') {
            return 0.0;
        }

        return max(0.0, (float) $this->total - ($this->advance_verified_at ? (float) $this->advance_amount : 0.0));
    }

    /** Open orders with a payment or advance that staff still have to verify. */
    public function scopeAwaitingVerification($q)
    {
        return $q->where('status', '!=', 'cancelled')->where(fn ($w) => $w->where('payment_status', 'pending_verification')
            ->orWhere(fn ($a) => $a->where('advance_amount', '>', 0)->whereNull('advance_verified_at')->where('payment_status', 'unpaid')));
    }

    public function refundUser() { return $this->belongsTo(User::class, 'refund_user_id'); }

    /** Money staff have confirmed arriving. */
    public function getMoneyReceivedAttribute(): float
    {
        if ($this->payment_status === 'paid') {
            return (float) $this->total;
        }

        return $this->advance_verified_at ? (float) $this->advance_amount : 0.0;
    }

    /** The most that could have to go back: verified money, else what the customer says they sent. */
    public function getRefundableAmountAttribute(): float
    {
        if ($this->money_received > 0) {
            return $this->money_received;
        }

        return $this->payment_status === 'pending_verification' ? (float) $this->total : (float) $this->advance_amount;
    }

    public function refundIsPending(): bool { return $this->status === 'cancelled' && ! $this->refund_status && $this->refundable_amount > 0; }

    /** Cancelled orders that took (or claim) money and have no decision yet. */
    public function scopeAwaitingRefund($q)
    {
        return $q->where('status', 'cancelled')->whereNull('refund_status')
            ->where(fn ($w) => $w->whereIn('payment_status', ['paid', 'pending_verification'])->orWhere('advance_amount', '>', 0));
    }

    public function nextStatuses(): array { return self::TRANSITIONS[$this->status] ?? []; }
    public function canCustomerCancel(): bool { return $this->status === 'pending'; }
}
