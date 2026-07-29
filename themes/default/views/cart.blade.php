<div class="container mt-14 mb-20" style="max-width: 1100px;">

    <div class="mb-10">
        <div class="text-xs font-mono uppercase tracking-wider text-muted mb-2">Checkout</div>
        <h1 class="text-3xl font-bold" style="letter-spacing: -0.02em;">Your Cart</h1>
    </div>

    <div class="flex flex-col md:grid md:grid-cols-3 gap-8">
        <div class="flex flex-col col-span-2 gap-4">
            @if (Cart::items()->count() === 0)
            <div class="bg-background-secondary border border-neutral rounded-xl p-12 text-center">
                <x-ri-shopping-bag-4-line class="size-10 text-muted mx-auto mb-3" />
                <h1 class="text-lg font-semibold text-muted">
                    {{ __('product.empty_cart') }}
                </h1>
            </div>
            @endif
            @foreach (Cart::items() as $item)
            <div class="flex flex-row justify-between w-full bg-background-secondary border border-neutral hover:border-primary transition-colors p-5 rounded-xl">
                <div class="flex items-start gap-4">
                    <div class="bg-background border border-neutral rounded-lg p-3 flex items-center justify-center">
                        <x-ri-server-line class="size-6 text-primary" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold">
                            {{ $item->product->name }}
                        </h2>
                        <p class="text-sm text-muted">
                            @foreach ($item->config_options as $option)
                            {{ $option['option_name'] }}: {{ $option['value_name'] }}<br>
                            @endforeach
                        </p>
                    </div>
                </div>
                <div class="flex flex-col justify-between items-end gap-4">
                    <h3 class="text-xl font-bold text-primary p-1">
                        {{ $item->price->format($item->price->total * $item->quantity) }} @if ($item->quantity > 1)
                        <span class="text-sm font-normal text-muted">({{ $item->price }} each)</span>
                        @endif
                    </h3>
                    <div class="flex flex-row gap-2">
                        @if ($item->product->allow_quantity == 'combined')
                        <div class="flex flex-row gap-1 items-center mr-4">
                            <x-button.secondary
                                wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                class="h-full !w-fit">
                                -
                            </x-button.secondary>
                            <x-form.input class="h-10 text-center" disabled divClass="!mt-0 !w-14" value="{{ $item->quantity }}" name="quantity" />
                            <x-button.secondary
                                wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }});"
                                class="h-full !w-fit">
                                +
                            </x-button.secondary>
                        </div>
                        @endif
                        <a href="{{ route('products.checkout', [$item->product->category, $item->product, 'edit' => $item->id]) }}"
                            wire:navigate>
                            <x-button.secondary class="h-fit w-fit">
                                {{ __('product.edit') }}
                            </x-button.secondary>
                        </a>
                        <x-button.danger wire:click="removeProduct({{ $item->id }})" class="h-fit !w-fit">
                            <x-loading target="removeProduct({{ $item->id }})" />
                            <div wire:loading.remove wire:target="removeProduct({{ $item->id }})">
                                {{ __('product.remove') }}
                            </div>
                        </x-button.danger>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="flex flex-col gap-4">
            @if (Cart::items()->count() > 0)
            <div class="flex flex-col gap-3 w-full bg-background-secondary border border-neutral rounded-xl p-6" style="position: sticky; top: 24px;">
                <div class="text-xs font-mono uppercase tracking-wider text-muted mb-1">
                    {{ __('product.order_summary') }}
                </div>
                <div class="font-semibold flex items-end gap-2">
                    @if(!$coupon)
                    <x-form.input wire:model="coupon" name="coupon" label="Coupon" />
                    <x-button.secondary wire:click="applyCoupon" class="h-fit !w-fit mb-0.5" wire:loading.attr="disabled">
                        <x-loading target="applyCoupon" />
                        <div wire:loading.remove wire:target="applyCoupon">
                            {{ __('product.apply') }}
                        </div>
                    </x-button.secondary>
                    @else
                    <div class="flex justify-between items-center w-full bg-background border border-neutral rounded-md px-3 py-2">
                        <h4 class="text-center w-full text-sm font-mono">{{ $coupon->code }}</h4>
                        <x-button.secondary wire:click="removeCoupon" class="h-fit !w-fit">
                            {{ __('product.remove') }}
                        </x-button.secondary>
                    </div>
                    @endif
                </div>
                <div class="font-medium flex justify-between text-sm text-muted pt-2">
                    <h4>{{ __('invoices.subtotal') }}:</h4> {{ $total->format($total->subtotal) }}
                </div>
                @if ($total->tax > 0)
                <div class="font-medium flex justify-between text-sm text-muted">
                    <h4>{{ \App\Classes\Settings::tax()->name }} ({{ \App\Classes\Settings::tax()->rate }}%):</h4> {{ $total->format($total->tax) }}
                </div>
                @endif
                <div class="flex justify-between items-baseline border-t border-neutral pt-4 mt-1">
                    <h4 class="text-sm font-semibold text-muted">{{ __('invoices.total') }}</h4>
                    <span class="text-2xl font-bold text-primary">{{ $total->format($total->total) }}</span>
                </div>

                <div class="flex flex-col gap-3 w-full mt-2">
                    @if(config('settings.tos'))
                    <x-form.checkbox wire:model="tos" name="tos">
                        {{ __('product.tos') }}
                        <a href="{{ config('settings.tos') }}" target="_blank" class="text-primary hover:text-primary/80">
                            {{ __('product.tos_link') }}
                        </a>
                    </x-form.checkbox>
                    @endif

                    <x-button.primary wire:click="checkout" class="w-full" wire:loading.attr="disabled">
                        <x-loading target="checkout" />
                        <div wire:loading.remove wire:target="checkout">
                            {{ __('product.checkout') }}
                        </div>
                    </x-button.primary>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
