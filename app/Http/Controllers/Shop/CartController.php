<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\Cart;
use DomainException;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return view('shop.cart', ['cart' => $cart, 'items' => $cart->items()]);
    }

    public function add(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
        ]);

        try {
            $cart->add((int) $data['variant_id'], (int) ($data['quantity'] ?? 1));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', 'পণ্যটি কার্টে যোগ হয়েছে।');
    }

    public function update(Request $request, Cart $cart, int $variant)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);

        try {
            $cart->set($variant, (int) $data['quantity']);
        } catch (DomainException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'কার্ট হালনাগাদ হয়েছে।');
    }

    public function remove(Cart $cart, int $variant)
    {
        $cart->remove($variant);

        return redirect()->route('cart.index')->with('success', 'পণ্যটি কার্ট থেকে সরানো হয়েছে।');
    }

    public function applyCoupon(Request $request, Cart $cart)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        try {
            $cart->applyCoupon($data['code']);
        } catch (DomainException $e) {
            return redirect()->route('cart.index')->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'কুপন প্রয়োগ হয়েছে।');
    }

    public function removeCoupon(Cart $cart)
    {
        $cart->removeCoupon();

        return redirect()->route('cart.index')->with('success', 'কুপন সরানো হয়েছে।');
    }
}
