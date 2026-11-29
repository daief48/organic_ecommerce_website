<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $variants = ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->with('product.category')
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('products.name', 'like', "%{$term}%")->orWhere('product_variants.label', 'like', "%{$term}%")))
            ->when($request->query('category'), fn ($q, $id) => $q->where('products.category_id', $id))
            ->when($request->query('level') === 'low', fn ($q) => $q->where('product_variants.is_active', true)->whereColumn('product_variants.stock', '<=', 'product_variants.low_stock_threshold'))
            ->when($request->query('level') === 'out', fn ($q) => $q->where('product_variants.stock', '<=', 0))
            ->orderBy('products.name')->orderBy('products.id')->orderBy('product_variants.sort_order')
            ->paginate(25)->withQueryString();

        return view('admin.stock.index', [
            'variants' => $variants,
            // whole product totals: a filter or page break may show only some of its variants
            'productTotals' => ProductVariant::whereIn('product_id', $variants->pluck('product_id'))
                ->selectRaw('product_id, SUM(stock) as total')->groupBy('product_id')->pluck('total', 'product_id'),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->pluck('name', 'id'),
            'totalCount' => ProductVariant::count(),
            'unitCount' => (int) ProductVariant::sum('stock'),
            'lowCount' => ProductVariant::lowStock()->count(),
            'outCount' => ProductVariant::where('stock', '<=', 0)->count(),
        ]);
    }

    public function history(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:'.implode(',', array_keys(StockMovement::TYPES))],
            'variant' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = StockMovement::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('variant.product', fn ($p) => $p->where('name', 'like', "%{$term}%")))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['variant'] ?? null, fn ($q, $id) => $q->where('product_variant_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));

        // read-only totals over the same filters, for the summary tiles
        $addedTotal = (int) (clone $query)->where('quantity', '>', 0)->sum('quantity');
        $removedTotal = abs((int) (clone $query)->where('quantity', '<', 0)->sum('quantity'));

        $movements = $query->with(['variant.product', 'user'])->latest('id')->paginate(30)->withQueryString();

        $variant = ($filters['variant'] ?? null) ? ProductVariant::with('product')->find($filters['variant']) : null;

        return view('admin.stock.history', compact('movements', 'variant', 'addedTotal', 'removedTotal'));
    }

    public function adjust(Request $request, ProductVariant $variant, StockService $stock)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:add,remove,set'],
            'quantity' => ['required', 'integer', $request->input('mode') === 'set' ? 'min:0' : 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
            'submission' => ['nullable', 'string', 'max:64'],
        ], [], ['mode' => 'কাজের ধরন', 'quantity' => 'পরিমাণ', 'note' => 'নোট']);

        $quantity = (int) $data['quantity'];
        $note = $data['note'] ?? null;
        // the dialog sends a new token each time it opens, so a repeat of one form is told apart from a second adjustment
        $claim = isset($data['submission'])
            ? 'stock-adjust:'.sha1(json_encode([$variant->id, $data['submission'], $data['mode'], $quantity, $note]))
            : null;

        try {
            $applied = DB::transaction(function () use ($stock, $variant, $data, $quantity, $note, $claim, $request) {
                // database store on purpose: the unique key makes a simultaneous repeat wait for this
                // transaction, and a failed adjustment rolls the claim back
                if ($claim && ! Cache::store('database')->add($claim, true, now()->addDay())) {
                    return false;
                }

                [$change, $type] = match ($data['mode']) {
                    'add' => [$quantity, 'in'],
                    'remove' => [-$quantity, 'out'],
                    // lock first so the difference is computed from the current count
                    'set' => [$quantity - (int) ProductVariant::whereKey($variant->id)->lockForUpdate()->value('stock'), 'adjust'],
                };

                if ($change === 0) {
                    throw new DomainException('মজুতের পরিমাণ আগের মতোই আছে, কোনো পরিবর্তন হয়নি।');
                }

                $stock->change($variant, $change, $type, $request->user(), $note);

                return true;
            });
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $applied) {
            return back()->with('success', 'এই সমন্বয়টি আগেই সংরক্ষণ করা হয়েছে, দ্বিতীয়বার প্রয়োগ হয়নি। বর্তমান মজুত: '.bn($variant->refresh()->stock));
        }

        return back()->with('success', 'মজুত হালনাগাদ হয়েছে। বর্তমান মজুত: '.bn($variant->stock));
    }
}
