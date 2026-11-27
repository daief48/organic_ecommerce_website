<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ইনভয়েস {{ $order->order_number }} — {{ shop_name() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="p-3 sm:p-8 print:p-0">
    <div class="no-print mx-auto mb-4 flex max-w-3xl flex-wrap justify-end gap-2">
        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">← অর্ডারে ফিরুন</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><x-icon name="print" class="size-4" /> প্রিন্ট করুন</button>
    </div>

    <div class="ops-invoice mx-auto max-w-3xl overflow-hidden rounded-3xl border border-leaf-100 bg-white shadow-soft print:overflow-visible print:rounded-none print:border-0">
        <div class="ops-invoice-band no-print"></div>
        <div class="p-5 sm:p-10 print:p-0">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-leaf-700 pb-5">
                <div class="min-w-0">
                    <x-logo class="h-20" />
                    <p class="mt-2 font-bold">{{ shop_name() }}</p>
                    <p class="break-words text-sm text-ink/60">{{ setting('address') }}</p>
                    <p class="break-words text-sm text-ink/60">{{ setting('phone') }}@if(setting('email')) · {{ setting('email') }}@endif</p>
                </div>
                <div class="text-sm sm:text-right print:text-right">
                    <h1 class="font-display text-3xl text-leaf-700">ইনভয়েস</h1>
                    <p class="mt-1 break-all font-bold">{{ $order->order_number }}</p>
                    <p>{{ bn_date($order->created_at) }}</p>
                    <p class="mt-1"><span class="badge badge-green">{{ $order->status_label }}</span></p>
                </div>
            </header>

            <div class="grid grid-cols-2 gap-3 py-5 text-sm">
                <div class="min-w-0 break-words rounded-2xl bg-leaf-50/70 p-3 sm:p-4">
                    <p class="eyebrow">প্রাপক</p>
                    <p class="mt-1 font-semibold">{{ $order->customer_name }}</p>
                    <p>{{ $order->phone }}</p>
                    <p class="whitespace-pre-line break-words">{{ $order->address }}</p>
                </div>
                <div class="min-w-0 break-words rounded-2xl bg-leaf-50/70 p-3 text-right sm:p-4">
                    <p class="eyebrow">পেমেন্ট</p>
                    <p class="mt-1 font-semibold">{{ $order->payment_method_label }}</p>
                    <p>{{ $order->payment_status_label }}</p>
                    @if ($order->transaction_id)<p class="break-all">TrxID: {{ $order->transaction_id }}</p>@endif
                </div>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>পণ্য</th><th>দাম</th><th>পরিমাণ</th><th class="text-right">মোট</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }} <span class="text-ink/50">({{ $item->variant_label }})</span></td>
                                <td class="whitespace-nowrap">{{ money($item->price) }}</td>
                                <td>{{ bn($item->quantity) }}</td>
                                <td class="whitespace-nowrap text-right">{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <dl class="ml-auto mt-4 max-w-xs space-y-1.5 text-sm">
                <div class="flex justify-between gap-6"><dt>পণ্যের দাম</dt><dd>{{ money($order->subtotal) }}</dd></div>
                @if ($order->discount > 0)<div class="flex justify-between gap-6"><dt>ছাড়</dt><dd>− {{ money($order->discount) }}</dd></div>@endif
                <div class="flex justify-between gap-6"><dt>ডেলিভারি খরচ</dt><dd>{{ money($order->delivery_fee) }}</dd></div>
                <div class="flex justify-between gap-6 border-t-2 border-leaf-700 pt-2 text-base font-bold"><dt>সর্বমোট</dt><dd>{{ money($order->total) }}</dd></div>
                <div class="flex justify-between gap-6 rounded-xl bg-leaf-50 px-3 py-2 font-bold text-leaf-700 print:px-0"><dt>বকেয়া</dt><dd>{{ money($order->payment_status === 'paid' || $order->status === 'cancelled' ? 0 : $order->total) }}</dd></div>
            </dl>

            <p class="mt-8 border-t border-leaf-100 pt-4 text-center text-sm text-ink/60"><x-leaf class="no-print mr-1 inline size-3.5 text-leaf-500" />{{ shop_name() }} থেকে কেনাকাটার জন্য ধন্যবাদ।</p>
        </div>
    </div>
</body>
</html>
