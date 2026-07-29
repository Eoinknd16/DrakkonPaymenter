<div class="container mt-14 mb-20">
    @if($invoice = $service->invoices()->where('status', 'pending')->first())
    <div class="w-full mb-4">
        <div class="bg-yellow-600/20 border-l-4 border-yellow-500 text-yellow-300 p-4 rounded-lg">
            <p class="font-medium">
                {{ __('services.outstanding_invoice') }}
                <a href="{{ route('invoices.show', $invoice)}}"
                    class="underline hover:text-yellow-100 underline-offset-2">{{ __('services.view_and_pay') }}</a>.
            </p>
        </div>
    </div>
    @endif

    @if($service->pterodactyl_id)
    <div class="bg-background-secondary border border-neutral p-6 rounded-lg mb-4">
        <div class="flex items-center justify-between mb-4">
            <div class="text-xs font-mono uppercase tracking-wider text-muted">Game server</div>
            @if(isset($service->pterodactyl_data['is_online']))
            <span class="text-xs font-mono uppercase tracking-wider px-2.5 py-1 rounded {{ $service->pterodactyl_data['is_online'] ? 'bg-green-900/30 text-green-300' : 'bg-red-900/40 text-red-300' }}">
                {{ $service->pterodactyl_data['is_online'] ? 'Online' : 'Offline' }}
            </span>
            @endif
        </div>

        <a href="https://panel.drakkon-hosting.com/server/{{ $service->pterodactyl_id }}" target="_blank">
            <x-button.primary class="w-fit">
                Open Server in Panel
            </x-button.primary>
        </a>

        @if(isset($service->pterodactyl_data['allocations'][0]['ip']))
        <div class="mt-4">
            <div class="text-sm text-muted mb-1">Server IP</div>
            <div class="flex gap-2">
                <input id="server-ip" type="text" readonly
                    value="{{ $service->pterodactyl_data['allocations'][0]['ip'] }}:{{ $service->pterodactyl_data['allocations'][0]['port'] }}"
                    class="flex-grow bg-background border border-neutral rounded px-3 py-2 text-sm font-mono">
                <x-button.secondary class="w-fit" onclick="copyIP()">Copy</x-button.secondary>
            </div>
        </div>
        <script>
            function copyIP() {
                var ip = document.getElementById('server-ip');
                ip.select();
                ip.setSelectionRange(0, 99999);
                navigator.clipboard.writeText(ip.value);
            }
        </script>
        @endif

        <div class="mt-4 flex flex-row gap-2 flex-wrap">
            <form method="POST" action="/pterodactyl/server/{{ $service->pterodactyl_id }}/start" class="inline">
                @csrf
                <x-button.primary class="w-fit" type="submit">Start</x-button.primary>
            </form>
            <form method="POST" action="/pterodactyl/server/{{ $service->pterodactyl_id }}/stop" class="inline">
                @csrf
                <x-button.secondary class="w-fit" type="submit">Stop</x-button.secondary>
            </form>
            <form method="POST" action="/pterodactyl/server/{{ $service->pterodactyl_id }}/restart" class="inline">
                @csrf
                <x-button.secondary class="w-fit" type="submit">Restart</x-button.secondary>
            </form>
        </div>
    </div>
    @endif

    <div class="bg-background-secondary border border-neutral p-6 rounded-lg">
        <div class="flex flex-col md:flex-row justify-between">
            <h1 class="text-xl font-bold">{{ __('services.services') }}</h1>
        </div>
        <div class="grid md:grid-cols-2 gap-6 my-4">
            <div>
                <h4 class="text-xs font-mono uppercase tracking-wider text-muted mb-2">{{ __('services.product_details') }}</h4>
                <div class="mt-2 space-y-1.5">
                    @include('services.partials.label')
                    <div class="flex items-center text-sm">
                        <span class="mr-2 text-muted">{{ __('services.price') }}:</span>
                        <span>{{ $service->formattedPrice }}</span>
                    </div>
                    @if($service->plan->type == 'recurring')
                    <div class="flex items-center text-sm">
                        <span class="mr-2 text-muted">{{ __('services.billing_cycle') }}:</span>
                        <span>{{ __('services.every_period', [
                            'period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '',
                            'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit),
                            $service->plan->billing_period)
                            ])
                            }}</span>
                    </div>
                    @if($service->expires_at)
                    <div class="flex items-center text-sm">
                        <span class="mr-2 text-muted">{{ __('services.renews_on') }}:</span>
                        <span>
                            {{ $service->expires_at->format('M d, Y') }}
                        </span>
                    </div>
                    @endif
                    @endif
                    <div class="flex items-center text-sm">
                        <span class="mr-2 text-muted">{{ __('services.status') }}:</span>
                        @if($service->cancellation && $service->status == 'active')
                        <span class="font-semibold text-orange-500">
                            {{ __('services.statuses.cancellation_pending') }}
                        </span>
                        @else
                        <span
                            class="font-semibold @if ($service->status == 'active') text-green-500 @elseif($service->status == 'cancelled') text-red-500  @else text-orange-500 @endif">
                            {{ __('services.statuses.' . $service->status) }}
                        </span>
                        @endif
                    </div>
                    @include('services.partials.billing-agreement')
                    @foreach ($fields as $field)
                    <div class="flex items-center text-sm">
                        <span class="mr-2 text-muted">{{ $field['label'] }}:</span>
                        <span>{{ $field['text'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @if($service->cancellable || $service->upgradable || count($buttons) > 0)
            <div>
                <h4 class="text-xs font-mono uppercase tracking-wider text-muted mb-2">{{ __('services.actions') }}</h4>
                <div class="mt-2 flex flex-row gap-2 flex-wrap">
                    @if($service->upgradable)
                    <a href="{{ route('services.upgrade', $service->id) }}">
                        <x-button.primary class="h-fit !w-fit">
                            <span>{{ __('services.upgrade') }}</span>
                        </x-button.primary>
                    </a>
                    @endif
                    @if($service->upgrade()->where('status', 'pending')->exists())
                    <x-button.primary class="h-fit !w-fit"
                        @click="Alpine.store('notifications').addNotification([{message: '{{ __('services.upgrade_pending') }}', type: 'error'}])">
                        <span>{{ __('services.upgrade') }}</span>
                    </x-button.primary>
                    @endif
                    @if($service->cancellable)
                    <x-button.danger class="h-fit !w-fit" wire:click="$set('showCancel', true)">
                        <span wire:loading.remove wire:target="$set('showCancel', true)">{{ __('services.cancel')
                            }}</span>
                        <x-loading target="$set('showCancel', true)" />
                    </x-button.danger>
                    @endif
                    @if($showCancel)
                    <x-modal open="true"
                        title="{{ __('services.cancellation', ['service' => $service->product->name]) }}"
                        width="max-w-3xl">
                        <livewire:services.cancel :service="$service" />
                        <x-slot name="closeTrigger">
                            <div class="flex gap-4">
                                <button wire:click="$set('showCancel', false)" @click="open = false"
                                    class="text-primary-100">
                                    <x-ri-close-fill class="size-6" />
                                </button>
                            </div>
                        </x-slot>
                    </x-modal>
                    @endif
                </div>
                <div class="mt-2 flex flex-row gap-2 flex-wrap">
                    @foreach ($buttons as $button)
                    @if (isset($button['function']))
                    <x-button.primary class="h-fit !w-fit" wire:click="goto('{{ $button['function'] }}')">
                        {{ $button['label'] }}
                    </x-button.primary>
                    @else
                    <a href="{{ $button['url'] }}"
                        @if(!empty($button['target'])) target="{{ $button['target'] }}" @endif
                        @if(($button['target'] ?? null) === '_blank') rel="noopener noreferrer" @endif>
                        <x-button.primary class="h-fit !w-fit">
                            {{ $button['label'] }}
                        </x-button.primary>
                    </a>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    @if (count($views) > 0)
    <div class="bg-background-secondary border border-neutral rounded-lg mt-4 p-4">
        @if (count($views) > 1)
        <div class="flex w-fit mb-2 flex-row flex-wrap border-b border-neutral">
            @foreach ($views as $view)
            <button wire:click="changeView('{{ $view['name'] }}')"
                class="px-4 py-2 -mb-px focus:outline-none text-sm {{ $view['name'] == $currentView ? 'border-b-2 border-primary font-semibold text-primary' : 'text-muted' }}">
                {{ $view['label'] }}
            </button>
            @endforeach
        </div>
        @endif

        <x-loading target="changeView" />
        <div wire:loading.remove wire:target="changeView">
            {!! $extensionView !!}
        </div>
    </div>
    @endif
</div>
