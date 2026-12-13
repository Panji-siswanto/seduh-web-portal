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
                                               class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider hover:bg-emerald-200 transition">
                                                <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.031-1.313-5.016-4.359-5.172-4.563-.156-.203-1.234-1.641-1.234-3.125 0-1.484.781-2.219 1.063-2.516.281-.297.609-.375.813-.375.203 0 .406 0 .578.016.188.016.438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.297.5-.156.172-.313.391-.453.531-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.766-.891.969-1.203.203-.313.406-.25.688-.156.281.094 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/>
                                                </svg>
                                                <span>WhatsApp</span>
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
