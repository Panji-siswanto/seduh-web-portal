<?php

namespace App\Livewire\Admin;

use App\Enums\SettingType;
use App\Models\SiteSetting;
use App\Services\TranslationHelperService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class SiteSettingManager extends Component
{
    /** @var array<string, mixed> */
    public array $values = [];

    /** @var array<string, string> */
    public array $valuesId = [];

    public string $newKey = '';

    public string $newValue = '';

    public string $newValueId = '';

    public string $newType = 'string';

    public string $newGroup = 'general';

    public ?string $statusMessage = null;

    public ?string $translationNotice = null;

    public function mount(): void
    {
        $this->loadSettings();
    }

    public function loadSettings(): void
    {
        $this->values = [];
        $this->valuesId = [];

        foreach (SiteSetting::orderBy('group')->orderBy('key')->get() as $setting) {
            $fieldKey = $this->fieldKey($setting->key);
            $this->values[$fieldKey] = $setting->type === SettingType::Boolean
                ? filter_var($setting->value, FILTER_VALIDATE_BOOLEAN)
                : (string) ($setting->value ?? '');
            $this->valuesId[$fieldKey] = (string) ($setting->value_id ?? '');
        }
    }

    public function autoFillSettingIndonesian(string $key): void
    {
        $translator = app(TranslationHelperService::class);
        $this->translationNotice = null;
        $fieldKey = $this->fieldKey($key);
        $source = trim((string) ($this->values[$fieldKey] ?? ''));

        if ($source === '') {
            $this->translationNotice = "Enter an English value for \"{$key}\" before clicking Auto-fill ID.";

            return;
        }

        $translated = $translator->translateToIndonesian($source);
        if ($translated === null) {
            $this->translationNotice = "Translation helper is offline for \"{$key}\". You can type the Indonesian value manually and click Save.";

            return;
        }

        $this->valuesId[$fieldKey] = $translated;
        $this->translationNotice = "Pre-filled Indonesian translation for \"{$key}\" (unsaved). Review and click Save.";
    }

    public function saveSetting(string $key): void
    {
        $setting = SiteSetting::findOrFail($key);
        $fieldKey = $this->fieldKey($key);
        $raw = $this->values[$fieldKey] ?? '';
        $rawId = trim((string) ($this->valuesId[$fieldKey] ?? ''));

        $storedValue = $setting->type === SettingType::Boolean
            ? (filter_var($raw, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false')
            : (string) $raw;

        $storedValueId = in_array($setting->type, [SettingType::String, SettingType::Text, SettingType::Json], true) && $rawId !== ''
            ? $rawId
            : null;

        $setting->update([
            'value' => $storedValue,
            'value_id' => $storedValueId,
            'updated_by' => Auth::id(),
        ]);

        $this->translationNotice = null;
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
            'newValueId' => ['nullable', 'string', 'max:2000'],
            'newType' => ['required', 'string', Rule::in($typeValues)],
            'newGroup' => ['required', 'string', 'max:50'],
        ]);

        $rawNewId = trim((string) ($validated['newValueId'] ?? ''));
        $supportsTranslation = in_array($validated['newType'], [SettingType::String->value, SettingType::Text->value, SettingType::Json->value], true);

        SiteSetting::create([
            'key' => $validated['newKey'],
            'value' => $validated['newType'] === SettingType::Boolean->value
                ? (filter_var($validated['newValue'], FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false')
                : ($validated['newValue'] ?? ''),
            'value_id' => ($supportsTranslation && $rawNewId !== '') ? $rawNewId : null,
            'type' => $validated['newType'],
            'group' => trim($validated['newGroup']),
            'updated_by' => Auth::id(),
        ]);

        $createdKey = $validated['newKey'];
        $this->newKey = '';
        $this->newValue = '';
        $this->newValueId = '';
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
