<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">Dismiss</button>
        </div>
    @endif

    {{-- Filters --}}
    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <input type="search"
               wire:model.live.debounce.300ms="search"
               placeholder="Search sender name, email, or message..."
               class="flex-1 rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

        <select wire:model.live="statusFilter"
                class="sm:w-48 rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            <option value="all">All Statuses</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
            @endforeach
        </select>
    </div>

    {{-- Messages Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-bold">Sender</th>
                        <th class="px-5 py-3.5 text-left font-bold">Topic &amp; Snippet</th>
                        <th class="px-5 py-3.5 text-center font-bold">Status</th>
                        <th class="px-5 py-3.5 text-left font-bold">Handled By</th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($messages as $msg)
                        <tr wire:key="msg-{{ $msg->id }}" class="hover:bg-cream-100/70 transition {{ $msg->status === \App\Enums\ContactStatus::New ? 'bg-seaweed-50/40' : '' }}">
                            <td class="px-5 py-4">
                                <div class="font-bold text-coffee-950">{{ $msg->name }}</div>
                                <div class="text-xs text-coffee-600">{{ $msg->email }}</div>
                                <div class="text-[11px] text-coffee-500 mt-0.5">{{ $msg->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2 py-0.5 rounded-full bg-cream-200 text-coffee-800 text-[10px] font-bold uppercase tracking-wider mb-1">
                                    {{ $msg->topic->value }}
                                </span>
                                <p class="text-xs text-coffee-700 line-clamp-2 max-w-md">{{ $msg->message }}</p>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ match ($msg->status) {
                                    \App\Enums\ContactStatus::New => 'bg-seaweed-600 text-cream-50',
                                    \App\Enums\ContactStatus::Read => 'bg-cream-200 text-coffee-900',
                                    \App\Enums\ContactStatus::Replied => 'bg-seaweed-100 text-seaweed-800',
                                    \App\Enums\ContactStatus::Archived => 'bg-coffee-200/70 text-coffee-700',
                                } }}">
                                    {{ $msg->status->value }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-coffee-600">
                                @if ($msg->handler)
                                    <div class="font-semibold text-coffee-900">{{ $msg->handler->name }}</div>
                                    <div>{{ $msg->handled_at?->format('d M Y H:i') }}</div>
                                @else
                                    <span class="text-coffee-400">Unhandled</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                        wire:click="viewMessage({{ $msg->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    View
                                </button>
                                @if ($msg->status !== \App\Enums\ContactStatus::Replied)
                                    <button type="button"
                                            wire:click="updateStatus({{ $msg->id }}, 'replied')"
                                            class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-xs font-semibold text-cream-50 hover:bg-seaweed-700 transition">
                                        Mark Replied
                                    </button>
                                @endif
                                @if ($msg->status !== \App\Enums\ContactStatus::Archived)
                                    <button type="button"
                                            wire:click="updateStatus({{ $msg->id }}, 'archived')"
                                            class="px-3 py-1.5 rounded-lg border border-coffee-300 text-xs font-semibold text-coffee-700 hover:bg-cream-200 transition">
                                        Archive
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-coffee-600">
                                No inquiries match your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($messages->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $messages->links() }}
            </div>
        @endif
    </div>

    {{-- Message Detail Modal --}}
    @if ($selectedMessage)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">{{ $selectedMessage->topic->value }} Inquiry</p>
                        <h3 class="font-serif text-2xl font-bold">{{ $selectedMessage->name }}</h3>
                    </div>
                    <button type="button" wire:click="closeMessage" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="text-xs text-coffee-600 flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-coffee-200">
                        <span>Email: <strong class="text-coffee-950">{{ $selectedMessage->email }}</strong></span>
                        <span>Received: {{ $selectedMessage->created_at?->format('d M Y, H:i') }}</span>
                    </div>

                    <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 text-sm text-coffee-900 whitespace-pre-line leading-relaxed">
                        {{ $selectedMessage->message }}
                    </div>

                    <div class="pt-3 border-t border-coffee-200 flex flex-wrap items-center justify-between gap-3">
                        <a href="mailto:{{ $selectedMessage->email }}?subject=Re: Seduh Inquiry"
                           class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Reply via Email
                        </a>

                        <div class="space-x-2">
                            <button type="button"
                                    wire:click="updateStatus({{ $selectedMessage->id }}, 'replied')"
                                    class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                                Mark Replied
                            </button>
                            <button type="button"
                                    wire:click="updateStatus({{ $selectedMessage->id }}, 'archived')"
                                    class="px-4 py-2 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                                Archive
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>