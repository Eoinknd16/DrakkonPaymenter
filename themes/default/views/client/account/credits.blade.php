<div class="container mt-14 mb-20">
    <x-navigation.breadcrumb />
    <div class="mt-4">
        <h4 class="text-xl font-bold mb-3">{{ __('account.credits') }}</h4>
        @if (Auth::user()->credits->count() > 0)
        <div class="flex flex-wrap gap-3">
            @foreach (Auth::user()->credits as $credit)
            <div class="flex flex-col bg-background-secondary border border-neutral w-fit rounded-lg px-5 py-3 items-center gap-1">
                <h5 class="text-xs font-mono uppercase tracking-wider text-muted">{{ $credit->currency->code }}</h5>
                <p class="text-lg font-bold">{{ $credit->formattedAmount }}</p>
            </div>
            @endforeach
        </div>
        @else
        <div class="bg-background-secondary border border-neutral p-6 rounded-lg text-center">
            <p class="text-sm text-muted">{{ __('account.no_credit') }}</p>
        </div>
        @endif

        <h4 class="text-xs font-mono uppercase tracking-wider text-muted mb-3 mt-8">{{ __('account.add_credit') }}</h4>

        <div class="bg-background-secondary border border-neutral rounded-lg p-5">
            <form wire:submit.prevent="addCredit">
                <!-- Currency and amount -->
                <div class="grid grid-cols-2 gap-4">
                    <x-form.select name="currency" :label="__('account.input.currency')" wire:model.live="currency" required>
                        @foreach(\App\Models\Currency::all() as $currency)
                        <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input x-mask:dynamic="$money($input, '.', '', 2)" name="amount" type="number"
                        :label="__('account.input.amount')" :placeholder="__('account.input.amount_placeholder')"
                        wire:model.live.debounce.250ms="amount" required />

                    <x-form.select name="gateway" :label="__('product.payment_method')" wire:model.live="gateway" required>
                        @foreach($gateways as $gatewayy)
                        <option value="{{ $gatewayy->id }}" wire:key="{{ $gatewayy->id }}" @if($gatewayy->id == $gateway) selected @endif>{{ $gatewayy->name }}</option>
                        @endforeach
                    </x-form.select>
                </div>


                <x-button.primary type="submit" class="w-full mt-4">
                    {{ __('account.add_credit') }}
                </x-button.primary>
            </form>
        </div>
    </div>
</div>
