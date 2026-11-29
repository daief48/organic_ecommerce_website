<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $start = today()->subDays(13);

        $daily = Order::where('status', 'completed')
            ->where('completed_at', '>=', $start)
            ->selectRaw('DATE(completed_at) as day, SUM(total) as amount, COUNT(*) as orders')
            ->groupByRaw('DATE(completed_at)')
            ->get()
            ->keyBy('day');

        $chart = collect(range(0, 13))->map(function ($i) use ($start, $daily) {
            $date = $start->copy()->addDays($i);
            $row = $daily->get($date->toDateString());

            return (object) ['date' => $date, 'amount' => (float) ($row->amount ?? 0), 'orders' => (int) ($row->orders ?? 0)];
        });

        return view('admin.dashboard.index', [
            'todayOrders' => Order::where('created_at', '>=', today())->count(),
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'totalSales' => (float) Order::where('status', 'completed')->sum('total'),
            'todaySales' => $chart->last()->amount,
            'yesterdaySales' => $chart[12]->amount,
            'statusCounts' => Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'lowStockItems' => ProductVariant::lowStock()->with('product')->orderBy('stock')->limit(5)->get(),
            'newCustomers' => User::where('role', 'customer')->where('created_at', '>=', today()->subDays(29))->count(),
            'lowStock' => ProductVariant::lowStock()->count(),
            'unreadMessages' => ContactMessage::where('is_read', false)->count(),
            'unverifiedPayments' => Order::awaitingVerification()->count(),
            'refundsDue' => Order::awaitingRefund()->count(),
            'pendingReviews' => Review::where('is_approved', false)->count(),
            'chart' => $chart,
            'topProducts' => OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', 'completed')
                ->where('orders.completed_at', '>=', today()->subDays(29))
                ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as amount')
                ->groupBy('order_items.product_name')
                ->orderByDesc('quantity')
                ->limit(5)
                ->get(),
            'recentOrders' => Order::latest()->latest('id')->limit(8)->get(),
        ]);
    }
}
