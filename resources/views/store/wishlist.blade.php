<x-layouts.store title="পছন্দের তালিকা">
    <x-shop-banner title="পছন্দের তালিকা" eyebrow="আপনার জন্য" :image="asset('images/hero/honey-spoon.jpg')" />

    <div class="container-page pt-4">
        @if ($products->isEmpty())
            <div class="card card-body honeycomb-band !bg-leaf-50 py-16 text-center">
                <span class="mx-auto grid size-28 place-items-center rounded-full bg-white text-clay-500 shadow-lift ring-8 ring-sun-100" aria-hidden="true"><x-icon name="heart" class="pop size-14 fill-current" /></span>
                <h2 class="mt-7 font-display text-2xl text-leaf-900">তালিকাটি এখনো খালি</h2>
                <p class="mt-2 text-sm text-ink/60">পণ্যের হৃদয় চিহ্নে চাপ দিয়ে এখানে জমিয়ে রাখুন।</p>
                <div class="mt-6"><a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">পণ্য দেখুন <x-icon name="arrow" class="size-4" /></a></div>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-leaf-100 bg-white px-4 py-3 shadow-soft">
                <p class="flex items-center gap-2 text-sm font-semibold text-leaf-900"><x-icon name="heart" class="size-4 fill-current text-clay-500" /> {{ bn($products->total()) }}টি পণ্য</p>
                <a href="{{ route('products.index') }}" class="btn btn-outline btn-sm">আরও কেনাকাটা <x-icon name="arrow" class="size-3.5" /></a>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.store>
