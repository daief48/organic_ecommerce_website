{{-- staff only: risk assessment, past orders of the same number and blocking --}}
@props(['order', 'risk', 'pastOrders'])
@php $history = $risk['history']; @endphp
<section {{ $attributes->merge(['class' => 'card card-body text-sm']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="admin-heading">ঝুঁকি যাচাই</h2>
        <x-fraud-badge :level="$risk['level']" :label="$risk['label']" />
    </div>

    {{-- three step meter: how far the level goes --}}
    @php $filled = ['low' => 1, 'medium' => 2, 'high' => 3][$risk['level']]; @endphp
    <div class="ord-meter ord-meter-{{ $risk['level'] }} mt-3" aria-hidden="true">
        @for ($i = 1; $i <= 3; $i++)<span @class(['is-on' => $i <= $filled])></span>@endfor
    </div>

    @if ($risk['reasons'])
        <ul class="fraud-reasons fraud-reasons-{{ $risk['level'] }} mt-3">
            @foreach ($risk['reasons'] as $reason)
                <li>{{ $reason }}</li>
            @endforeach
        </ul>
    @else
        <p class="mt-3 flex items-center gap-2 rounded-2xl bg-leaf-50 px-4 py-3 text-leaf-800"><x-icon name="check" class="size-4" /> কোনো ঝুঁকির লক্ষণ পাওয়া যায়নি।</p>
    @endif

    <p class="mt-4 font-semibold text-leaf-900">{{ $order->user_id ? 'এই গ্রাহকের আগের হিসাব' : 'এই নম্বরের আগের হিসাব' }}</p>
    <dl class="fraud-counts mt-2">
        @foreach (['total' => 'মোট অর্ডার', 'completed' => 'সম্পন্ন', 'pending' => 'অপেক্ষমাণ', 'cancelled' => 'বাতিল', 'fault' => 'গ্রাহকের কারণে বাতিল'] as $key => $label)
            <div @class(['is-good' => $key === 'completed' && $history[$key] > 0, 'is-bad' => $key === 'fault' && $history[$key] > 0])><dt>{{ $label }}</dt><dd>{{ bn($history[$key]) }}</dd></div>
        @endforeach
    </dl>

    @if ($pastOrders->isNotEmpty())
        <p class="mt-4 font-semibold text-leaf-900">সাম্প্রতিক অর্ডার</p>
        <ul class="mt-1 divide-y divide-leaf-100">
            @foreach ($pastOrders as $past)
                <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                    <span class="min-w-0 leading-tight">
                        <a href="{{ route('admin.orders.show', $past) }}" class="break-all font-bold text-leaf-700 underline">{{ $past->order_number }}</a>
                        <span class="block text-xs text-ink/50">{{ bn_date($past->created_at) }} · {{ money($past->total) }}</span>
                        @if ($past->status === 'cancelled' && $past->cancel_reason_label)
                            <span class="block text-xs text-clay-600">{{ $past->cancel_reason_label }}</span>
                        @endif
                    </span>
                    <x-status-badge :status="$past->status" />
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-4">
        @if ($risk['blocked'])
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-clay-100 px-4 py-3 text-clay-600">
                <p class="flex items-center gap-2 font-semibold"><x-icon name="lock" class="size-4" /> এই নম্বরে ক্যাশ অন ডেলিভারি বন্ধ রাখা হয়েছে।</p>
                <a href="{{ route('admin.blocked.index', ['q' => $order->phone]) }}" class="btn btn-outline btn-sm">ব্লক তালিকায় দেখুন</a>
            </div>
        @else
            <details class="ord-more">
                <summary class="is-danger"><x-icon name="lock" class="size-4" /> এই নম্বরটি ব্লক করতে চান?</summary>
                <form method="POST" action="{{ route('admin.blocked.store') }}" class="mt-3 grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]" data-confirm="{{ $order->phone }} নম্বরটি ব্লক করবেন? এই নম্বরে আর ক্যাশ অন ডেলিভারি দেওয়া হবে না।">
                    @csrf
                    <input type="hidden" name="phone" value="{{ $order->phone }}">
                    <x-field name="reason" label="ব্লক করার কারণ (ঐচ্ছিক)" maxlength="200" />
                    <button class="btn btn-danger"><x-icon name="lock" class="size-4" /> নম্বরটি ব্লক করুন</button>
                </form>
            </details>
        @endif
    </div>
</section>
