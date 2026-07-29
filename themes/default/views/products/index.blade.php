<div class="container mt-14 mb-20">
    <div class="flex flex-col lg:grid lg:grid-cols-4 gap-6">
        <div class="flex flex-col gap-4">
            <div>
                <div class="text-xs font-mono uppercase tracking-wider text-muted mb-2">Category</div>
                <h1 class="text-2xl font-bold">{{ $category->name }}</h1>
                @if($category->description)
                <article class="prose dark:prose-invert prose-sm mt-2 text-muted">
                    {!! $category->description !!}
                </article>
                @endif
            </div>
            <div class="flex flex-col gap-1 bg-background-secondary border border-neutral p-3 rounded-lg">
                <div class="text-xs font-mono uppercase tracking-wider text-muted px-2 pt-1 pb-2">All categories</div>
                @foreach ($categories as $ccategory)
                <a href="{{ route('category.show', ['category' => $ccategory->slug]) }}" wire:navigate
                    class="px-2 py-2 rounded-md text-sm hover:bg-background transition {{ $category->id == $ccategory->id ? 'font-semibold text-primary' : 'text-base' }}">
                    {{ $ccategory->name }}
                </a>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col gap-8 lg:col-span-3">
            @if (count($childCategories) >= 1)
            <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-5">
                @foreach ($childCategories as $childCategory)
                <div class="flex flex-col bg-background-secondary border border-neutral hover:border-primary p-5 rounded-lg transition">
                    @if(theme('small_images', false))
                    <div class="flex gap-x-3 items-center">
                        @endif
                        @if ($childCategory->image)
                        <img src="{{ Storage::url($childCategory->image) }}" alt="{{ $childCategory->name }}"
                            class="aspect-square rounded-md {{ theme('small_images', false) ? 'w-14 h-fit' : 'w-full object-cover object-center mb-3' }}">
                        @endif
                        <h2 class="text-lg font-bold">{{ $childCategory->name }}</h2>
                        @if(theme('small_images', false))
                    </div>
                    @endif
                    @if(theme('show_category_description', true) && $childCategory->description)
                    <article class="mt-2 prose dark:prose-invert prose-sm text-muted">
                        {!! $childCategory->description !!}
                    </article>
                    @endif
                    <a href="{{ route('category.show', ['category' => $childCategory->slug]) }}" wire:navigate class="mt-4">
                        <x-button.primary>
                            {{ __('common.button.view') }}
                        </x-button.primary>
                    </a>
                </div>
                @endforeach
            </div>
            @endif

            <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-5">
                @foreach ($products as $product)
                <div class="flex flex-col bg-background-secondary border border-neutral hover:border-primary p-5 rounded-lg transition">
                    @if ($product->image)
                    <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}"
                        class="aspect-square rounded-md w-full object-cover object-center mb-4">
                    @endif

                    <div class="text-xs font-mono uppercase tracking-wider text-muted mb-1">{{ $category->name }}</div>
                    <h2 class="text-lg font-bold mb-1">{{ $product->name }}</h2>

                    @if(theme('direct_checkout', false) && $product->description)
                    <article class="prose dark:prose-invert prose-sm text-muted mb-2">
                        {!! $product->description !!}
                    </article>
                    @endif

                    <div class="mt-1 mb-4 flex items-baseline gap-1">
                        <span class="text-2xl font-bold">{{ $product->price()->formatted->price }}</span>
                    </div>

                    <div class="mt-auto flex items-center gap-2">
                        @if($product->stock !== 0 && $product->price()->available && theme('direct_checkout', false))
                        <a href="{{ route('products.checkout', ['category' => $product->category, 'product' => $product->slug]) }}"
                            wire:navigate class="flex-grow">
                            <x-button.primary class="w-full">
                                {{ __('product.add_to_cart') }}
                            </x-button.primary>
                        </a>
                        @else
                        <a href="{{ route('products.show', ['category' => $product->category, 'product' => $product->slug]) }}"
                            wire:navigate class="flex-grow">
                            <x-button.primary class="w-full">
                                {{ __('common.button.view') }}
                            </x-button.primary>
                        </a>
                        @if ($product->stock !== 0 && $product->price()->available)
                        <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}"
                            wire:navigate>
                            <x-button.secondary>
                                <x-ri-shopping-bag-4-fill class="size-6" />
                            </x-button.secondary>
                        </a>
                        @endif
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
