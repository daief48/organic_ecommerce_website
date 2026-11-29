<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    /** Looks an order up only when both the order number and its phone number match. */
    public function index(Request $request)
    {
        // Bengali digits are accepted, as in the phone field
        $number = is_string($request->query('order_number'))
            ? strtoupper(trim(strtr($request->query('order_number'), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])))
            : '';
        $phone = CheckoutController::normalisePhone($request->query('phone'));
        $searched = $number !== '' && $phone !== '';

        $order = $searched
            ? Order::with('items', 'histories')->where('order_number', $number)->where('phone', $phone)->first()
            : null;

        return view('shop.track', [
            'number' => $number,
            'phone' => $phone,
            'order' => $order,
            'searched' => $searched,
            'incomplete' => ! $searched && ($request->has('order_number') && $request->has('phone')),
        ]);
    }
}
