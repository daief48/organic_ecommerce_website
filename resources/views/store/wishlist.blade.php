<x-layouts.store title="পছন্দের তালিকা">
    <div class="container-page py-10">
        <p class="eyebrow">আপনার জন্য</p>
        <h1 class="mt-2 font-display text-3xl leading-snug text-leaf-900">পছন্দের তালিকা</h1>

        @if ($products->isEmpty())
            <div class="card card-body mt-7 py-16 text-center">
                <p class="text-6xl" aria-hidden="true">💛</p>
                <h2 class="mt-4 font-display text-2xl text-leaf-900">তালিকাটি এখনো খালি</h2>
                <p class="mt-2 text-sm text-ink/60">পণ্যের হৃদয় চিহ্নে চাপ দিয়ে এখানে জমিয়ে রাখুন।</p>
                <div class="mt-6"><a href="{{ route('products.index') }}" class="btn btn-primary">পণ্য দেখুন</a></div>
            </div>
        @else
            <p class="mt-2 text-sm text-ink/60">{{ bn($products->total()) }}টি পণ্য</p>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.store>
