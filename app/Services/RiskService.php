<?php

namespace App\Services;

use App\Models\BlockedPhone;
use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Rule based fraud signals from the shop's own orders. It informs staff and decides
 * whether an advance is needed; it never cancels anything by itself.
 */
class RiskService
{
    public const LEVELS = ['low' => 'কম ঝুঁকি', 'medium' => 'মাঝারি ঝুঁকি', 'high' => 'বেশি ঝুঁকি'];

    /** Cash on delivery orders above this total need an advance; 0 switches the rule off. */
    public function advanceThreshold(): float { return (float) setting('advance_cod_above', '2000'); }

    /** Advance the shop asks for: the amount from the settings, else the zone's delivery fee; never above the total. */
    public function advanceAmount(float $zoneFee, float $total): float
    {
        $fixed = (float) setting('advance_amount');

        return min($fixed > 0 ? $fixed : $zoneFee, $total);
    }

    public function maxPendingOrders(): int { return max(1, (int) setting('max_pending_orders', '3')); }

    /** @return array{total:int, completed:int, cancelled:int, fault:int, pending:int} */
    public function history(string $phone, ?int $exceptOrderId = null, ?int $userId = null): array
    {
        // a signed in customer keeps their history even when they type another number
        $rows = Order::where(fn ($q) => $q->where('phone', $phone)->when($userId, fn ($w) => $w->orWhere('user_id', $userId)))
            ->when($exceptOrderId, fn ($q) => $q->where('id', '!=', $exceptOrderId))
            ->get(['status', 'cancel_reason']);

        return [
            'total' => $rows->count(),
            'completed' => $rows->where('status', 'completed')->count(),
            'cancelled' => $rows->where('status', 'cancelled')->count(),
            // cancellations that were the customer's fault
            'fault' => $rows->where('status', 'cancelled')->whereIn('cancel_reason', Order::FAULT_REASONS)->count(),
            'pending' => $rows->where('status', 'pending')->count(),
        ];
    }

    /** Whether a new cash on delivery order of this size from this number needs an advance. */
    public function needsAdvance(string $phone, float $total, ?int $userId = null): bool
    {
        $threshold = $this->advanceThreshold();
        if ($threshold > 0 && $total > $threshold) {
            return true;
        }
        $history = $this->history($phone, userId: $userId);

        return $history['fault'] > 0 && $history['fault'] >= $history['completed'];
    }

    /** @return array{level:string, label:string, reasons:list<string>, history:array, blocked:bool} */
    public function assess(Order $order): array
    {
        $history = $this->history($order->phone, $order->id, $order->user_id);
        $blocked = BlockedPhone::has($order->phone);
        $score = 0;
        $reasons = [];

        if ($blocked) {
            $score += 5;
            $reasons[] = 'নম্বরটি ব্লক করা আছে';
        }
        if ($history['fault'] > 0) {
            $score += $history['fault'] >= 2 ? 3 : 2;
            $reasons[] = 'আগে '.bn($history['fault']).'টি অর্ডার গ্রাহকের কারণে বাতিল হয়েছে';
        }

        $around = [$order->created_at->copy()->subDay(), $order->created_at->copy()->addDay()];
        $samePhone = Order::where('phone', $order->phone)->where('id', '!=', $order->id)->whereBetween('created_at', $around)->count();
        if ($samePhone >= 2) {
            $score += 2;
            $reasons[] = '২৪ ঘণ্টার মধ্যে এই নম্বরে আরও '.bn($samePhone).'টি অর্ডার';
        }
        if ($order->ip_address) {
            $otherPhones = Order::where('ip_address', $order->ip_address)->where('phone', '!=', $order->phone)
                ->whereBetween('created_at', $around)->distinct()->count('phone');
            if ($otherPhones >= 3) {
                $score += 2;
                $reasons[] = 'একই ইন্টারনেট সংযোগ থেকে আরও '.bn($otherPhones).'টি নম্বরে অর্ডার';
            }
        }

        $threshold = $this->advanceThreshold();
        if ($history['completed'] === 0 && $order->payment_method === 'cod' && $threshold > 0 && (float) $order->total > $threshold) {
            $score += 1;
            $reasons[] = 'নতুন গ্রাহকের বড় ক্যাশ অন ডেলিভারি অর্ডার';
        }
        if (mb_strlen(trim($order->address)) < 20) {
            $score += 1;
            $reasons[] = 'ঠিকানা খুব ছোট';
        }
        if (! $blocked && $history['completed'] > 0 && $history['fault'] === 0) {
            $score -= 1;
        }

        $level = $score >= 3 ? 'high' : ($score >= 1 ? 'medium' : 'low');

        return ['level' => $level, 'label' => self::LEVELS[$level], 'reasons' => $reasons, 'history' => $history, 'blocked' => $blocked];
    }

    /** Assessments keyed by order id, for one page of a listing. */
    public function assessMany(Collection $orders): Collection
    {
        return $orders->mapWithKeys(fn (Order $order) => [$order->id => $this->assess($order)]);
    }
}
