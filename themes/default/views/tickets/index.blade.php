<div class="container mt-14 mb-20 space-y-3">
    <div class="flex flex-row justify-between items-center mb-1">
        <x-navigation.breadcrumb />
        <a href="{{ route('tickets.create') }}" wire:navigate>
            <x-button.primary class="w-fit flex items-center gap-2">
                <x-ri-add-line class="size-5" />
                <span>{{ __('ticket.create_ticket') }}</span>
            </x-button.primary>
        </a>
    </div>
    @forelse ($tickets as $ticket)
    <a href="{{ route('tickets.show', $ticket) }}" wire:navigate>
        <div class="bg-background-secondary border border-neutral hover:border-primary transition p-4 rounded-lg">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-3">
                    <div class="bg-background p-2 rounded-lg border border-neutral">
                        <x-ri-ticket-line class="size-5 text-primary" />
                    </div>
                    <span class="font-semibold">#{{ $ticket->id }} - {{ $ticket->subject }}</span>
                </div>
                <div class="size-5 rounded-md p-0.5
                    @if ($ticket->status == 'open') text-success bg-success/20
                    @elseif($ticket->status == 'closed') text-inactive bg-inactive/20
                    @else text-info bg-info/20
                    @endif">
                    @if ($ticket->status == 'open')
                        <x-ri-add-circle-fill />
                    @elseif($ticket->status == 'closed')
                        <x-ri-forbid-fill />
                    @elseif($ticket->status == 'replied')
                        <x-ri-chat-smile-2-fill />
                    @endif
                </div>
            </div>
            <p class="text-muted text-sm">
                {{ __('ticket.last_activity') }}
                {{ $ticket->messages()->orderBy('created_at', 'desc')->first()?->created_at->diffForHumans() }}
                {{ $ticket->department ? ' - ' . $ticket->department : '' }}
            </p>
        </div>
    </a>
    @empty
    <div class="bg-background-secondary border border-neutral p-4 rounded-lg">
        <p class="text-muted text-sm">{{ __('ticket.no_tickets') }}</p>
    </div>
    @endforelse

    {{ $tickets->links() }}
</div>
