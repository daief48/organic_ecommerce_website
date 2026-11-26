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
        $number = is_string($request->query('order_number')) ? strtoupper(trim($request->query('order_number'))) : '';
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
