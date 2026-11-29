<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\BlockedPhone;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        $customers = User::where('role', 'customer')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                // stored numbers are latin digits without +88 or separators
                $phone = '%'.addcslashes(CheckoutController::normalisePhone($search) ?: $search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $phone)->orWhere('email', 'like', $like));
            })
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($q) => $q->where('status', 'completed')], 'total')
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => User::where('role', 'customer')->count(),
            'recent' => User::where('role', 'customer')->where('created_at', '>=', today()->subDays(29))->count(),
            'ordered' => User::where('role', 'customer')->has('orders')->count(),
            'inactive' => User::where('role', 'customer')->where('is_active', false)->count(),
        ];

        return view('admin.customers.index', compact('customers', 'search', 'stats'));
    }

    public function show(User $customer)
    {
        abort_unless($customer->role === 'customer', 404);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest()->latest('id')->paginate(15),
            'totalOrders' => $customer->orders()->count(),
            'completedOrders' => $customer->orders()->where('status', 'completed')->count(),
            'spent' => (float) $customer->orders()->where('status', 'completed')->sum('total'),
            'lastOrderAt' => $customer->orders()->latest()->first()?->created_at,
            'isBlocked' => BlockedPhone::has(CheckoutController::normalisePhone($customer->phone)),
        ]);
    }
}
