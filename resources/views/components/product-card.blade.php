{{-- Needs product with category and activeVariants eager loaded --}}
@props(['product'])
@php
    $variant = $product->default_variant;
    $orderable = $variant && $variant->stock > 0 && $product->isOrderable();
    $wished = auth()->check() && auth()->user()->wishlist->contains($product->id);
@endphp
<article class="card product-card group relative flex flex-col p-2.5 hover:-translate-y-2 hover:shadow-lift">
    <div class="relative overflow-hidden rounded-2xl">
        <a href="{{ route('products.show', $product) }}" class="block"><x-product-art :product="$product" class="aspect-[4/3]" /></a>
        {{-- slides up on hover; touch screens simply tap the photo --}}
        <span class="pointer-events-none absolute inset-x-0 bottom-0 hidden translate-y-full bg-gradient-to-t from-leaf-900/85 to-transparent pb-3 pt-8 text-center text-xs font-bold text-white transition duration-300 group-hover:translate-y-0 sm:block" aria-hidden="true">বিস্তারিত দেখুন →</span>
        <div class="absolute left-2 top-2 flex flex-col items-start gap-1">
            @if ($variant?->discountPercent())<span class="badge bg-clay-500 text-white">{{ bn($variant->discountPercent()) }}% ছাড়</span>@endif
            @if (! $product->isInSeason())<span class="badge badge-gray">মৌসুম নেই</span>@endif
        </div>
        <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="absolute right-2 top-2">
            @csrf
            <button class="grid size-9 place-items-center rounded-full bg-white/90 shadow-soft transition hover:scale-110 {{ $wished ? 'text-clay-500' : 'text-leaf-800' }}" aria-label="পছন্দের তালিকা">
                <x-icon name="heart" class="size-4 {{ $wished ? 'fill-current' : '' }}" />
            </button>
        </form>
    </div>
    <div class="flex flex-1 flex-col px-2 pb-1 pt-3">
        <p class="self-start rounded-full bg-leaf-50 px-2.5 py-0.5 text-[11px] font-semibold text-leaf-600">{{ $product->category?->name }}</p>
        <h3 class="mt-1.5 text-base leading-snug"><a href="{{ route('products.show', $product) }}" class="hover:text-leaf-600">{{ $product->name }}</a></h3>
        <div class="mt-auto flex flex-wrap items-end justify-between gap-2 border-t border-dashed border-leaf-100 pt-3">
            <div>
                @if ($variant)
                    @if ($variant->discountPercent())<p class="text-xs text-ink/40 line-through">{{ money($variant->compare_price) }}</p>@endif
                    <p class="text-xl font-bold text-leaf-700">{{ money($variant->price) }} <span class="text-xs font-medium text-ink/50">/ {{ $variant->label }}</span></p>
                @endif
            </div>
            @if ($orderable)
                <form method="POST" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                    <button class="btn btn-primary btn-sm whitespace-nowrap" aria-label="{{ $product->name }} কার্টে যোগ"><x-icon name="plus" class="size-3.5" /> কার্টে</button>
                </form>
            @else
                <span class="badge badge-red">{{ $product->isOrderable() ? 'স্টক নেই' : 'অর্ডার বন্ধ' }}</span>
            @endif
        </div>
    </div>
</article>
