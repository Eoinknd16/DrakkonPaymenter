<div class="container mt-14 mb-20">
    <div class="flex flex-col @if ($product->image) md:grid grid-cols-2 gap-10 @endif bg-background-secondary border border-neutral p-6 rounded-lg">
        @if ($product->image)
        <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}"
            class="w-full h-96 object-contain object-center rounded-md">
        @endif
        <div class="flex flex-col">
            @if ($product->stock === 0)
            <span class="text-xs font-mono uppercase tracking-wider me-2 px-2.5 py-1 rounded bg-red-900/40 text-red-300 w-fit mb-3">
                {{ __('product.out_of_stock', ['product' => $product->name]) }}
            </span>
            @elseif($product->stock > 0)
            <span class="text-xs font-mono uppercase tracking-wider me-2 px-2.5 py-1 rounded bg-green-900/30 text-green-300 w-fit mb-3">
                {{ __('product.in_stock') }}
            </span>
            @endif
            <div class="flex flex-row justify-between items-start">
                <div>
                    <h2 class="text-2xl font-bold mb-1">{{ $product->name }}</h2>
                    <h3 class="text-xl font-bold text-primary">
                        {{ $product->price()->formatted->price }}
                    </h3>
                </div>
                @if ($product->stock !== 0 && $product->price()->available)
                <div>
                    <x-button.secondary>
                        <x-ri-shopping-bag-4-fill class="size-6" />
                    </x-button.secondary>
                </div>
                @endif
            </div>
            <article class="my-4 prose dark:prose-invert prose-sm text-muted">
                {!! $product->description !!}
            </article>

            @if ($product->stock !== 0 && $product->price()->available)
            <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}"
                wire:navigate>
                <x-button.primary>{{ __('product.add_to_cart') }}</x-button.primary>
            </a>
            @endif
        </div>
    </div>
</div>
