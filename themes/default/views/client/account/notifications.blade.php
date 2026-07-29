<div class="container mt-14 mb-20">
    <x-navigation.breadcrumb />

    <div class="mt-4">
        <!-- Configure push notifications -->
        @if($this->supportsPush())
        <div class="bg-background-secondary border border-neutral rounded-lg p-5 mb-6" x-data="pushNotifications">
            <h2 class="text-xs font-mono uppercase tracking-wider text-muted mb-2">{{ __('account.push_notifications') }}</h2>
            <p class="text-sm text-muted mb-4">{{ __('account.push_notifications_description') }}</p>
            <x-button.primary type="button" class="!w-fit" @click="subscribe"
                x-bind:disabled="subscriptionStatus !== 'not_subscribed'">
                <x-ri-notification-line class="size-5" />
                {{ __('account.enable_push_notifications') }}
            </x-button.primary>
            <div x-show="subscriptionStatus !== 'unknown'">
                <template x-if="subscriptionStatus === 'not_supported'">
                    <p class="text-sm text-red-500 mt-2">{{ __('account.push_status.not_supported') }}</p>
                </template>
                <template x-if="subscriptionStatus === 'denied'">
                    <p class="text-sm text-red-500 mt-2">{{ __('account.push_status.denied') }}</p>
                </template>
                <template x-if="subscriptionStatus === 'subscribed'">
                    <p class="text-sm text-green-500 mt-2">{{ __('account.push_status.subscribed') }}</p>
                </template>
            </div>
        </div>
        @script
        <script>
            Alpine.data('pushNotifications', () => ({
                    subscriptionStatus: 'unknown',

                    init() {
                        console.log(this.subscriptionStatus)
                        if ('serviceWorker' in navigator && 'PushManager' in window) {
                            navigator.serviceWorker.ready.then((registration) => {
                                registration.pushManager.getSubscription().then((subscription) => {
                                    if (subscription) {
                                        this.subscriptionStatus = 'subscribed';
                                    } else {
                                        this.subscriptionStatus = Notification.permission === 'denied' ? 'denied' : 'not_subscribed';
                                    }
                                });
                            });
                        } else {
                            this.subscriptionStatus = 'not_subscribed';
                        }
                    },

                    subscribe() {
                        if ('serviceWorker' in navigator && 'PushManager' in window) {
                            navigator.serviceWorker.ready.then((registration) => {
                                registration.pushManager.getSubscription().then((subscription) => {
                                    if (subscription) {
                                        @this.call('storePushSubscription', JSON.stringify(subscription));
                                        this.subscriptionStatus = 'subscribed';
                                        return;
                                    }

                                    // Subscribe the user
                                    registration.pushManager.subscribe({
                                        userVisibleOnly: true,
                                        applicationServerKey: urlBase64ToUint8Array('{{ config('settings.vapid_public_key') }}')
                                    }).then((newSubscription) => {
                                        @this.call('storePushSubscription', JSON.stringify(newSubscription));
                                        this.subscriptionStatus = 'subscribed';
                                    }).catch((e) => {
                                        if (Notification.permission === 'denied') {
                                            this.subscriptionStatus = 'denied';
                                        } else {
                                            console.error('Failed to subscribe the user: ', e);
                                            this.subscriptionStatus = 'not_subscribed';
                                        }
                                    });
                                });
                            });
                        } else {
                            this.subscriptionStatus = 'not_supported';
                        }
                    }
                }));
                function urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding)
                        .replace(/\-/g, '+')
                        .replace(/_/g, '/');

                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);

                    for (let i = 0; i < rawData.length; ++i) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                }

        </script>
        @endscript
        @endif
        <div class="overflow-x-auto bg-background-secondary border border-neutral rounded-lg">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-neutral">
                        <th class="text-left py-4 px-6 font-semibold text-sm">
                            {{ __('account.notification') }}
                            <p class="text-xs text-muted font-normal mt-1">
                                {{ __('account.notifications_description') }}
                            </p>
                        </th>
                        <th class="text-center py-4 px-4 font-semibold text-sm">
                            <div class="flex items-center justify-center gap-2">
                                <x-ri-mail-line class="size-4" />
                                <span>{{ __('account.email_notifications') }}</span>
                            </div>
                        </th>
                        <th class="text-center py-4 px-4 font-semibold text-sm">
                            <div class="flex items-center justify-center gap-2">
                                <x-ri-notification-line class="size-4" />
                                <span>{{ __('account.in_app_notifications') }}</span>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody x-data="{ preferences: $wire.entangle('preferences') }">
                    @foreach($this->notifications as $notification)
                    <tr class="border-b border-neutral last:border-0 hover:bg-background transition-colors">
                        <td class="py-4 px-6 text-sm text-muted">
                            {{ $notification->name }}
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex justify-center items-center">
                                <x-form.toggle :disabled="!$notification->mail_controllable"
                                    wire:model.defer="preferences.{{ $notification->key }}.mail_enabled" />
                            </div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex justify-center items-center">
                                <x-form.toggle :disabled="!$notification->in_app_controllable"
                                    wire:model.defer="preferences.{{ $notification->key }}.in_app_enabled" />
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-button.primary wire:click="savePreferences" class="w-full mt-6" wire:loading.attr="disabled">
            <x-loading wire:loading wire:target="savePreferences" />
            <span wire:loading.remove wire:target="savePreferences">
                {{ __('general.save') }}
            </span>
        </x-button.primary>
    </div>
</div>
