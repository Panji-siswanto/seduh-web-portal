<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">Dismiss</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800 flex items-center justify-between gap-4">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-xs font-bold uppercase tracking-wider text-red-700 hover:underline">Dismiss</button>
        </div>
    @endif

    {{-- Filters --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 max-w-3xl">
        <input type="search"
               wire:model.live.debounce.300ms="search"
               placeholder="Search name or email..."
               class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

        <select wire:model.live="roleFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            <option value="all">All Roles</option>
            @foreach ($availableRoles as $role)
                <option value="{{ $role }}">{{ ucfirst($role) }}</option>
            @endforeach
        </select>

        <select wire:model.live="statusFilter" class="rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            <option value="all">All Statuses</option>
            <option value="active">Active Only</option>
            <option value="inactive">Deactivated Only</option>
        </select>
    </div>

    {{-- Users Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-bold">User</th>
                        <th class="px-5 py-3.5 text-left font-bold">Verification</th>
                        <th class="px-5 py-3.5 text-left font-bold">Spatie Role</th>
                        <th class="px-5 py-3.5 text-center font-bold">Account Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($users as $user)
                        @php
                            $currentRole = $user->roles->first()?->name ?? 'customer';
                            $isSelf = $user->id === Auth::id();
                        @endphp
                        <tr wire:key="user-row-{{ $user->id }}" class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-coffee-950">
                                    {{ $user->name }}
                                    @if ($isSelf)
                                        <span class="ml-1.5 px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase">You</span>
                                    @endif
                                </div>
                                <div class="text-xs text-coffee-600">{{ $user->email }}</div>
                                @php
                                    $userPhone = $user->contactPhone();
                                    $userWaUrl = $user->whatsappUrl();
                                @endphp
                                @if ($userPhone)
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-mono text-coffee-500">{{ $userPhone }}</span>
                                        @if ($userWaUrl)
                                            <a href="{{ $userWaUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider hover:bg-seaweed-200 transition">
                                                WhatsApp &nearr;
                                            </a>
                                        @endif
                                    </div>
                                @endif
                                @if ($user->info?->gender || $user->info?->birth_date)
                                    <div class="text-[11px] text-coffee-500 mt-0.5">
                                        {{ $user->info?->gender?->label() }}
                                        @if ($user->info?->gender && $user->info?->birth_date)
                                            &middot;
                                        @endif
                                        @if ($user->info?->birth_date)
                                            {{ $user->info->birth_date->format('d M Y') }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs">
                                @if ($user->hasVerifiedEmail())
                                    <span class="px-2.5 py-1 rounded-full bg-seaweed-50 text-seaweed-800 font-semibold">Verified</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 font-semibold">Unverified</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <select wire:change="updateRole({{ $user->id }}, $event.target.value)"
                                        @disabled($isSelf)
                                        class="rounded-xl border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600 disabled:opacity-60">
                                    @foreach ($availableRoles as $role)
                                        <option value="{{ $role }}" @selected($currentRole === $role)>{{ ucfirst($role) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleActive({{ $user->id }})"
                                        @disabled($isSelf)
                                        class="px-3 py-1 rounded-full text-xs font-bold transition disabled:opacity-60 {{ $user->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-red-100 text-red-800 hover:bg-red-200' }}">
                                    {{ $user->is_active ? 'Active' : 'Deactivated' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-coffee-600">
                                No users match your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
