<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\ProductVariant;
use DomainException;
use Illuminate\Support\Collection;

/** Session based shopping cart: session('cart') = [variantId => quantity]. */
class Cart
{
    public const MAX_QTY = 50;

    private ?Collection $items = null;

    private function raw(): array { return session('cart', []); }

    private function save(array $cart): void
    {
        session(['cart' => $cart]);
        $this->items = null;
    }

    /** Throws DomainException with a Bengali message when the item can not be added. */
    public function add(int $variantId, int $quantity = 1): void
    {
        $this->set($variantId, ($this->raw()[$variantId] ?? 0) + max(1, $quantity));
    }

    /** Set an exact quantity. Zero or less removes the line. */
    public function set(int $variantId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($variantId);

            return;
        }

        $variant = ProductVariant::with('product.category')->find($variantId);

        if (! self::orderable($variant)) {
            throw new DomainException('পণ্যটি এখন অর্ডার করা যাচ্ছে না।');
        }
        if ($quantity > $variant->stock) {
            throw new DomainException($variant->stock > 0 ? 'মজুতে আছে মাত্র '.bn($variant->stock).'টি।' : 'পণ্যটি স্টকে নেই।');
        }

        $cart = $this->raw();
        $cart[$variantId] = min($quantity, self::MAX_QTY);
        $this->save($cart);
    }

    public function remove(int $variantId): void
    {
        $cart = $this->raw();
        unset($cart[$variantId]);
        $this->save($cart);
    }

    public function clear(): void
    {
        session()->forget(['cart', 'coupon']);
        $this->items = null;
    }

    /**
     * Collection of objects: variant, product, quantity, price (float), line_total (float), available (bool).
     */
    public function items(): Collection
    {
        if ($this->items) {
            return $this->items;
        }

        $cart = $this->raw();
        $variants = ProductVariant::with('product.category')->findMany(array_keys($cart))->keyBy('id');

        return $this->items = collect($cart)
            ->map(function ($quantity, $id) use ($variants) {
                $variant = $variants->get($id);

                return $variant ? (object) [
                    'variant' => $variant,
                    'product' => $variant->product,
                    'quantity' => (int) $quantity,
                    'price' => (float) $variant->price,
                    'line_total' => (float) $variant->price * $quantity,
                    'available' => self::orderable($variant) && $variant->stock >= $quantity,
                ] : null;
            })
            ->filter()
            ->values();
    }

    /** Whether this packet may be sold now; a hidden category hides its products from the shop too. */
    public static function orderable(?ProductVariant $variant): bool
    {
        return $variant && $variant->is_active && $variant->product->isOrderable() && $variant->product->category?->is_active;
    }

    /** Counted from the lines, so a packet deleted meanwhile does not linger in the header badge. */
    public function count(): int { return $this->raw() ? (int) $this->items()->sum('quantity') : 0; }

    public function isEmpty(): bool { return $this->items()->isEmpty(); }

    public function subtotal(): float { return (float) $this->items()->sum('line_total'); }

    public function applyCoupon(string $code): void
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon) {
            throw new DomainException('কুপন কোডটি সঠিক নয়।');
        }
        if ($error = $coupon->errorFor($this->subtotal())) {
            throw new DomainException($error);
        }

        session(['coupon' => $coupon->code]);
    }

    public function removeCoupon(): void { session()->forget('coupon'); }

    /** The applied coupon, only while it is still valid for the current subtotal. */
    public function coupon(): ?Coupon
    {
        $code = session('coupon');
        $coupon = $code ? Coupon::where('code', $code)->first() : null;

        return $coupon && ! $coupon->errorFor($this->subtotal()) ? $coupon : null;
    }

    public function discount(): float { return $this->coupon()?->discountFor($this->subtotal()) ?? 0.0; }

    /** Delivery fee for a zone fee, honouring the free delivery setting. */
    public function deliveryFee(float $zoneFee): float
    {
        $freeAbove = (float) setting('free_delivery_above', '0');

        return $freeAbove > 0 && $this->subtotal() >= $freeAbove ? 0.0 : $zoneFee;
    }
}
