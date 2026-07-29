<div class="container mt-14 mb-20">
    <x-navigation.breadcrumb />
    <div class="flex flex-col gap-4 mt-4">

        <!-- Sessions -->
        <div class="bg-background-secondary border border-neutral rounded-lg p-5">
            <h5 class="text-xs font-mono uppercase tracking-wider text-muted mb-3">{{ __('account.sessions') }}</h5>
            @foreach (Auth::user()->sessions as $session)
            <div class="flex flex-row items-center justify-between py-3 border-b border-neutral last:border-0">
                <div>
                    <p class="text-sm">{{ $session->ip_address }} &middot;
                        {{ $session->last_activity->diffForHumans() }}</p>
                    <p class="text-xs text-muted">{{ $session->formatted_device }}</p>
                </div>
                @if(!$session->is_current_device)
                <x-button.secondary wire:click="logoutSession('{{ $session->id }}')" class="text-sm !w-fit">
                    {{ __('account.logout_sessions') }}
                </x-button.secondary>
                @else
                <span class="text-xs text-muted italic">{{ __('account.current_device') }}</span>
                @endif
            </div>
            @endforeach
        </div>

        <!-- Change password -->
        <div class="bg-background-secondary border border-neutral rounded-lg p-5">
            <h5 class="text-xs font-mono uppercase tracking-wider text-muted mb-3">{{ __('account.change_password') }}</h5>
            <form wire:submit="changePassword">
                <div class="grid grid-cols-2 gap-4">
                    <x-form.input divClass="col-span-2" name="current_password" type="password"
                        :label="__('account.input.current_password')"
                        :placeholder="__('account.input.current_password_placeholder')" wire:model="current_password"
                        required />
                    <x-form.input name="password" type="password" :label="__('account.input.new_password')"
                        :placeholder="__('account.input.new_password_placeholder')" wire:model="password" required />
                    <x-form.input name="password_confirmation" type="password" :label="__('account.input.confirm_password')"
                        :placeholder="__('account.input.confirm_password_placeholder')" wire:model="password_confirmation"
                        required />
                </div>

                <x-button.primary type="submit" class="w-full mt-4">
                    {{ __('account.change_password') }}
                </x-button.primary>
            </form>
        </div>

        <div class="bg-background-secondary border border-neutral rounded-lg p-5">
            <!-- Two factor authentication -->
            <h5 class="text-xs font-mono uppercase tracking-wider text-muted mb-3">{{ __('account.two_factor_authentication') }}</h5>
            @if ($twoFactorEnabled)
            <p class="text-sm text-muted">{{ __('account.two_factor_authentication_enabled') }}</p>
            <x-button.secondary class="w-full mt-4" x-on:click="$store.confirmation.confirm({
                                title: '{{ __('account.two_factor_authentication_disable') }}',
                                message: '{{ __('account.two_factor_authentication_disable_description') }}',
                                confirmText: '{{ __('account.confirm') }}',
                                cancelText: '{{ __('account.cancel') }}',
                                callback: () => $wire.disableTwoFactor()
                            })">
                {{ __('account.two_factor_authentication_disable') }}
            </x-button.secondary>
            @else
            <p class="text-sm text-muted">{{ __('account.two_factor_authentication_description') }}</p>
            <x-button.primary wire:click="enableTwoFactor" class="w-full mt-4">
                {{ __('account.two_factor_authentication_enable') }}
            </x-button.primary>
            @if ($showEnableTwoFactor)
            <x-modal :title="__('account.two_factor_authentication_enable')" open="true">
                <p class="text-muted">{{ __('account.two_factor_authentication_enable_description') }}</p>
                <div class="flex flex-col items-center mt-4">
                    <img src="{{ $twoFactorData['image'] }}" alt="QR code" class="w-64 h-64 rounded-md" />
                    <p class="text-muted mt-2 text-sm text-center">
                        {{ __('account.two_factor_authentication_secret') }}<br />{{ $twoFactorData['secret'] }}</p>
                </div>
                <form wire:submit.prevent="enableTwoFactor">
                    <x-form.input divClass="mt-8" name="two_factor_code" type="text"
                        :label="__('account.input.two_factor_code')"
                        :placeholder="__('account.input.two_factor_code_placeholder')" wire:model="twoFactorCode"
                        required />
                    <x-button.primary class="w-full mt-4" type="submit">
                        {{ __('account.two_factor_authentication_enable') }}
                    </x-button.primary>
                </form>
                <x-slot name="closeTrigger">
                    <button @click="document.location.reload()" class="text-muted">
                        <x-ri-close-fill class="size-6" />
                    </button>
                </x-slot>
            </x-modal>
            @endif
            @endif
        </div>
    </div>
</div>
