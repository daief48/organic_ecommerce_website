{{-- confirmation call: last result, and a form while the order is still open --}}
@props(['order', 'open'])
<section {{ $attributes->merge(['class' => 'card card-body text-sm']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="admin-heading">নিশ্চিতকরণ ফোন কল</h2>
        @if ($order->call_attempts)<span class="badge badge-gray">মোট {{ bn($order->call_attempts) }} বার কল</span>@endif
    </div>

    @if ($order->call_status)
        <div class="mt-4 rounded-2xl bg-leaf-50 px-4 py-3">
            <span class="badge badge-dot {{ $order->call_status === 'confirmed' ? 'badge-green' : 'badge-yellow' }}">{{ $order->call_status_label }}</span>
            @if ($order->call_note)<p class="mt-2 break-words">{{ $order->call_note }}</p>@endif
            @if ($order->called_at)<p class="mt-1 text-xs text-ink/50">সর্বশেষ: {{ bn_date($order->called_at, true) }}</p>@endif
        </div>
    @else
        <p class="mt-4 text-ink/60">এখনো কোনো কলের তথ্য রাখা হয়নি।</p>
    @endif

    @if ($open)
        <form method="POST" action="{{ route('admin.orders.call', $order) }}" class="mt-4 space-y-3">
            @csrf @method('PATCH')
            <fieldset class="min-w-0">
                <legend class="label">কলের ফলাফল <span class="text-clay-500">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\Order::CALL_STATUSES as $key => $label)
                        <label class="ord-pill">
                            <input type="radio" name="call_status" value="{{ $key }}" class="sr-only" required @checked(old('call_status') === $key)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('call_status')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <x-field name="call_note" label="কলের নোট (ঐচ্ছিক)" maxlength="200" />
            <button class="btn btn-outline w-full"><x-icon name="phone" class="size-4" /> কলের তথ্য সংরক্ষণ করুন</button>
        </form>
    @endif
</section>
