<?php

namespace App\Livewire\Admin;

use App\Enums\SettingType;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class SiteSettingManager extends Component
{
    /** @var array<string, mixed> */
    public array $values = [];

    public string $newKey = '';

    public string $newValue = '';

    public string $newType = 'string';

    public string $newGroup = 'general';

    public ?string $statusMessage = null;

    public function mount(): void
    {
        $this->loadSettings();
    }

    public function loadSettings(): void
    {
        $this->values = [];

        foreach (SiteSetting::orderBy('group')->orderBy('key')->get() as $setting) {
            $fieldKey = $this->fieldKey($setting->key);
            $this->values[$fieldKey] = $setting->type === SettingType::Boolean
                ? filter_var($setting->value, FILTER_VALIDATE_BOOLEAN)
                : (string) ($setting->value ?? '');
        }
    }

    public function saveSetting(string $key): void
    {
        $setting = SiteSetting::findOrFail($key);
        $raw = $this->values[$this->fieldKey($key)] ?? '';

        $storedValue = $setting->type === SettingType::Boolean
            ? (filter_var($raw, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false')
            : (string) $raw;

        $setting->update([
            'value' => $storedValue,
            'updated_by' => Auth::id(),
        ]);

        $this->statusMessage = "Setting \"{$setting->key}\" saved.";
    }

    public function fieldKey(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function createSetting(): void
    {
        $this->newKey = strtolower(trim($this->newKey));
        $typeValues = array_map(fn (SettingType $t) => $t->value, SettingType::cases());

        $validated = $this->validate([
            'newKey' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('site_settings', 'key')],
            'newValue' => ['nullable', 'string', 'max:2000'],
            'newType' => ['required', 'string', Rule::in($typeValues)],
            'newGroup' => ['required', 'string', 'max:50'],
        ]);

        SiteSetting::create([
            'key' => $validated['newKey'],
            'value' => $validated['newType'] === SettingType::Boolean->value
                ? (filter_var($validated['newValue'], FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false')
                : ($validated['newValue'] ?? ''),
            'type' => $validated['newType'],
            'group' => trim($validated['newGroup']),
            'updated_by' => Auth::id(),
        ]);

        $createdKey = $validated['newKey'];
        $this->newKey = '';
        $this->newValue = '';
        $this->newType = SettingType::String->value;
        $this->newGroup = 'general';

        $this->loadSettings();
        $this->statusMessage = "Setting \"{$createdKey}\" created.";
    }

    public function render()
    {
        return view('livewire.admin.site-setting-manager', [
            'groupedSettings' => SiteSetting::with('updatedBy')->orderBy('group')->orderBy('key')->get()->groupBy('group'),
            'settingTypes' => SettingType::cases(),
        ]);
    }
}
