<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Sales = completed orders, dated by completed_at. */
class ReportController extends Controller
{
    private const PERIODS = ['daily' => 'দৈনিক', 'weekly' => 'সাপ্তাহিক', 'monthly' => 'মাসিক'];

    private const MAX_DAYS = 1100;

    public function index(Request $request)
    {
        [$period, $from, $to] = $this->filters($request);
        $rows = $this->salesRows($period, $from, $to);
        $placed = Order::whereBetween('created_at', [$from, $to]);

        return view('admin.reports.index', [
            'periods' => self::PERIODS,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totalSales' => (float) $rows->sum('amount'),
            'totalOrders' => (clone $placed)->count(),
            'cancelledOrders' => (clone $placed)->where('status', 'cancelled')->count(),
            'completedOrders' => (int) $rows->sum('orders'),
            'bestSellers' => $this->bestSellers($from, $to),
            'lowStock' => $this->lowStock(),
        ]);
    }

    public function export(Request $request)
    {
        [$period, $from, $to] = $this->filters($request);
        $type = $request->validate(['type' => ['nullable', Rule::in(['sales', 'products', 'stock'])]])['type'] ?? 'sales';

        [$header, $lines] = match ($type) {
            'products' => [
                ['পণ্য', 'বিক্রি হওয়া পরিমাণ', 'পণ্যমূল্য (টাকা)'],
                $this->bestSellers($from, $to, null)->map(fn ($r) => [$r->product_name, (int) $r->quantity, (float) $r->amount]),
            ],
            'stock' => [
                ['পণ্য', 'ওজন/প্যাক', 'বর্তমান মজুত', 'সতর্কসীমা'],
                $this->lowStock()->map(fn ($v) => [$v->product->name, $v->label, (int) $v->stock, (int) $v->low_stock_threshold]),
            ],
            default => [
                ['শুরু', 'শেষ', 'সম্পন্ন অর্ডার', 'বিক্রি (টাকা)'],
                $this->salesRows($period, $from, $to)->map(fn ($r) => [$r->start->toDateString(), $r->end->toDateString(), $r->orders, $r->amount]),
            ],
        };

        $name = "{$type}-report-{$from->toDateString()}-to-{$to->toDateString()}.csv";

        return response()->streamDownload(function () use ($header, $lines) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads Bengali
            fputcsv($out, $header, ',', '"', '');
            foreach ($lines as $line) {
                fputcsv($out, array_map([self::class, 'safeCell'], $line), ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stop spreadsheet programs from running text cells as formulas. */
    public static function safeCell(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^(\s*[=+\-@]|[\t\r\n])/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    /** @return array{0:string, 1:CarbonImmutable, 2:CarbonImmutable} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(self::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $to = CarbonImmutable::parse($data['to'] ?? today()->toDateString())->endOfDay();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from'])->startOfDay() : $to->subDays(29)->startOfDay();

        if ($from->gt($to)) {
            throw ValidationException::withMessages(['from' => 'শুরুর তারিখ শেষ তারিখের পরে হতে পারে না।']);
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => 'সর্বোচ্চ ৩ বছরের রিপোর্ট দেখা যাবে।']);
        }

        return [$data['period'] ?? 'daily', $from, $to];
    }

    /** One row per day / week (Saturday to Friday) / month, clipped to the range, empty periods included. */
    private function salesRows(string $period, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $daily = Order::where('status', 'completed')
            ->whereBetween('completed_at', [$from, $to])
            ->selectRaw('DATE(completed_at) as day, SUM(total) as amount, COUNT(*) as orders')
            ->groupByRaw('DATE(completed_at)')
            ->get()
            ->keyBy('day');

        $rows = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $key = match ($period) {
                'weekly' => $day->startOfWeek(CarbonInterface::SATURDAY)->toDateString(),
                'monthly' => $day->format('Y-m'),
                default => $day->toDateString(),
            };
            $rows[$key] ??= (object) ['start' => $day, 'end' => $day, 'orders' => 0, 'amount' => 0.0];
            $rows[$key]->end = $day;

            if ($sale = $daily->get($day->toDateString())) {
                $rows[$key]->orders += (int) $sale->orders;
                $rows[$key]->amount = round($rows[$key]->amount + (float) $sale->amount, 2);
            }
        }

        return collect(array_values($rows));
    }

    private function bestSellers(CarbonImmutable $from, CarbonImmutable $to, ?int $limit = 10): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->whereBetween('orders.completed_at', [$from, $to])
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as amount')
            ->groupBy('order_items.product_name')
            ->orderByDesc('quantity')->orderByDesc('amount')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get();
    }

    private function lowStock(): Collection
    {
        return ProductVariant::lowStock()->with('product')->orderBy('stock')->orderBy('id')->get();
    }
}
