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

    protected $fillable = [
        'order_number', 'user_id', 'customer_name', 'phone', 'email', 'address', 'delivery_zone_id',
        'subtotal', 'discount', 'delivery_fee', 'total', 'coupon_code', 'payment_method', 'payment_status',
        'transaction_id', 'status', 'delivery_user_id', 'courier_name', 'note', 'completed_at',
    ];

    protected function casts(): array { return ['completed_at' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function histories() { return $this->hasMany(OrderStatusHistory::class)->orderBy('id'); }
    public function zone() { return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id'); }
    public function deliveryPerson() { return $this->belongsTo(User::class, 'delivery_user_id'); }

    public function getStatusLabelAttribute(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function getPaymentMethodLabelAttribute(): string { return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method; }
    public function getPaymentStatusLabelAttribute(): string { return self::PAYMENT_STATUSES[$this->payment_status] ?? $this->payment_status; }

    public function nextStatuses(): array { return self::TRANSITIONS[$this->status] ?? []; }
    public function canCustomerCancel(): bool { return $this->status === 'pending'; }
}
