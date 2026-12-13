<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">Dismiss</button>
        </div>
    @endif

    @if ($translationNotice)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-3.5 text-sm font-medium text-amber-900 flex items-center justify-between gap-4">
            <span>{{ $translationNotice }}</span>
            <button type="button" wire:click="$set('translationNotice', null)" class="text-xs font-bold uppercase tracking-wider text-amber-800 hover:underline">Dismiss</button>
        </div>
    @endif

    {{-- Grouped Settings Editor --}}
    @foreach ($groupedSettings as $group => $settings)
        <div wire:key="setting-group-{{ $group }}" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200">
                <h3 class="font-serif text-2xl font-bold text-coffee-950 capitalize">{{ $group }} Settings</h3>
            </div>

            <div class="divide-y divide-coffee-200/70">
                @foreach ($settings as $setting)
                    @php $fieldKey = str_replace('.', '__', $setting->key); @endphp
                    <div wire:key="setting-row-{{ $fieldKey }}" class="px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="min-w-0 md:w-1/3">
                            <p class="font-mono text-xs font-bold text-coffee-950">{{ $setting->key }}</p>
                            <p class="text-[11px] text-coffee-500 mt-0.5">
                                Type: {{ $setting->type->value }}
                                @if ($setting->updatedBy)
                                    &middot; Updated by {{ $setting->updatedBy->name }}
                                @endif
                            </p>
                        </div>

                        <div class="flex-1 space-y-2">
                            <div class="flex items-center gap-3">
                                @if ($setting->type === \App\Enums\SettingType::Boolean)
                                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer flex-1">
                                        <input type="checkbox"
                                               wire:model="values.{{ $fieldKey }}"
                                               class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                                        <span>Enabled</span>
                                    </label>
                                @elseif ($setting->type === \App\Enums\SettingType::Text || $setting->type === \App\Enums\SettingType::Json)
                                    <textarea wire:model="values.{{ $fieldKey }}"
                                              rows="2"
                                              class="flex-1 rounded-xl border-coffee-200 bg-cream-100 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                                @elseif ($setting->type === \App\Enums\SettingType::Integer)
                                    <input type="number"
                                           wire:model="values.{{ $fieldKey }}"
                                           class="flex-1 rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @else
                                    <input type="text"
                                           wire:model="values.{{ $fieldKey }}"
                                           class="flex-1 rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @endif

                                @if (in_array($setting->type, [\App\Enums\SettingType::String, \App\Enums\SettingType::Text], true))
                                    <button type="button"
                                            wire:click="autoFillSettingIndonesian('{{ $setting->key }}')"
                                            class="px-3 py-2 rounded-xl bg-coffee-900 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                                        Auto-fill ID
                                    </button>
                                @endif

                                <button type="button"
                                        wire:click="saveSetting('{{ $setting->key }}')"
                                        class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shrink-0">
                                    Save
                                </button>
                            </div>

                            @if (in_array($setting->type, [\App\Enums\SettingType::String, \App\Enums\SettingType::Text, \App\Enums\SettingType::Json], true))
                                <div class="flex items-start gap-2">
                                    <span class="px-1.5 py-0.5 mt-1 rounded bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase shrink-0">ID</span>
                                    @if ($setting->type === \App\Enums\SettingType::Text || $setting->type === \App\Enums\SettingType::Json)
                                        <textarea wire:model="valuesId.{{ $fieldKey }}"
                                                  rows="2"
                                                  placeholder="Indonesian translation (optional — falls back to EN if empty)..."
                                                  class="flex-1 rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600"></textarea>
                                    @else
                                        <input type="text"
                                               wire:model="valuesId.{{ $fieldKey }}"
                                               placeholder="Indonesian translation (optional)..."
                                               class="flex-1 rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Add New Setting Form --}}
    <form wire:submit="createSetting" class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-4">
        <h3 class="font-serif text-2xl font-bold text-coffee-950">Add New Setting Key</h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Key</label>
                <input type="text" wire:model="newKey" placeholder="store.whatsapp" class="w-full rounded-xl border-coffee-200 bg-cream-100 font-mono text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                @error('newKey') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Value (EN)</label>
                <input type="text" wire:model="newValue" placeholder="62812..." class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-seaweed-700 mb-1.5">Value (ID Optional)</label>
                <input type="text" wire:model="newValueId" placeholder="Opsional..." class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Type</label>
                <select wire:model="newType" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                    @foreach ($settingTypes as $type)
                        <option value="{{ $type->value }}">{{ ucfirst($type->value) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Group</label>
                <input type="text" wire:model="newGroup" placeholder="general" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                + Add Setting
            </button>
        </div>
    </form>
</div>
