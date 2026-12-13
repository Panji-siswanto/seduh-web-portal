<?php

namespace App\Livewire\Admin;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use App\Services\TranslationHelperService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class BannerManager extends Component
{
    use WithFileUploads;

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage-cms'), 403);
    }

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $title_id = '';

    public string $subtitle = '';

    public string $subtitle_id = '';

    public string $image_path = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $imageUpload = null;

    public string $link_url = '';

    public string $placement = 'hero';

    public int $sort_order = 0;

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $is_active = true;

    public ?string $statusMessage = null;

    public ?string $translationNotice = null;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->sort_order = ((int) Banner::where('placement', '!=', BannerPlacement::PromoStrip->value)->max('sort_order')) + 1;
        $this->showModal = true;
    }

    public function openEditModal(int $bannerId): void
    {
        $banner = Banner::findOrFail($bannerId);

        $this->resetValidation();
        $this->statusMessage = null;

        $this->editingId = $banner->id;
        $this->title = $banner->title;
        $this->title_id = (string) ($banner->title_id ?? '');
        $this->subtitle = (string) ($banner->subtitle ?? '');
        $this->subtitle_id = (string) ($banner->subtitle_id ?? '');
        $this->image_path = $banner->image_path;
        $this->imageUpload = null;
        $this->link_url = (string) ($banner->link_url ?? '');
        $this->placement = $banner->placement->value;
        $this->sort_order = $banner->sort_order;
        $this->starts_at = $banner->starts_at ? $banner->starts_at->format('Y-m-d\TH:i') : '';
        $this->ends_at = $banner->ends_at ? $banner->ends_at->format('Y-m-d\TH:i') : '';
        $this->is_active = $banner->is_active;
        $this->translationNotice = null;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->imageUpload = null;
        $this->translationNotice = null;
        $this->resetValidation();
    }

    public function autoFillIndonesian(TranslationHelperService $translator): void
    {
        $this->translationNotice = null;

        $result = $translator->translateFields([
            'title_id' => $this->title,
            'subtitle_id' => $this->subtitle,
        ]);

        if ($result['filled'] === 0 && $result['failed'] === 0) {
            $this->translationNotice = 'Enter the English Title or Subtitle first before clicking Auto-fill ID.';

            return;
        }

        foreach ($result['translated'] as $field => $value) {
            $this->{$field} = $value;
        }

        $this->translationNotice = $result['failed'] > 0
            ? ($result['filled'] > 0
                ? 'Partially filled Indonesian fields. Review before saving.'
                : 'Translation helper is unreachable/offline. Enter Indonesian fields manually.')
            : 'Pre-filled Indonesian fields (unsaved). Review and click Save to persist.';
    }

    public function save(): void
    {
        $placementValues = array_map(fn (BannerPlacement $p) => $p->value, $this->visualPlacements());

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'title_id' => ['nullable', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'subtitle_id' => ['nullable', 'string', 'max:255'],
            'imageUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_path' => [$this->imageUpload ? 'nullable' : 'required', 'string', 'max:255'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', 'string', Rule::in($placementValues)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ]);

        $finalImagePath = trim($this->image_path);

        if ($this->imageUpload) {
            $disk = $this->uploadDisk();
            $finalImagePath = $this->imageUpload->store('banners', $disk);
        }

        $payload = [
            'title' => $validated['title'],
            'title_id' => trim((string) ($validated['title_id'] ?? '')) !== '' ? trim((string) $validated['title_id']) : null,
            'subtitle' => $validated['subtitle'] !== '' ? $validated['subtitle'] : null,
            'subtitle_id' => trim((string) ($validated['subtitle_id'] ?? '')) !== '' ? trim((string) $validated['subtitle_id']) : null,
            'image_path' => $finalImagePath,
            'link_url' => $validated['link_url'] !== '' ? $validated['link_url'] : null,
            'placement' => $validated['placement'],
            'sort_order' => $validated['sort_order'],
            'starts_at' => $this->starts_at !== '' ? $this->starts_at : null,
            'ends_at' => $this->ends_at !== '' ? $this->ends_at : null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId) {
            $banner = Banner::findOrFail($this->editingId);
            if ($this->imageUpload && $this->isDeletableUpload($banner->image_path)) {
                Storage::disk($this->uploadDisk())->delete($banner->image_path);
            }
            $banner->update($payload);
            $this->statusMessage = "Banner \"{$banner->title}\" updated.";
        } else {
            $banner = Banner::create($payload);
            $this->statusMessage = "Banner \"{$banner->title}\" created.";
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $bannerId): void
    {
        $banner = Banner::findOrFail($bannerId);
        $banner->update(['is_active' => ! $banner->is_active]);

        $this->statusMessage = "Banner \"{$banner->title}\" is now ".($banner->is_active ? 'active' : 'hidden').'.';
    }

    public function deleteBanner(int $bannerId): void
    {
        $banner = Banner::findOrFail($bannerId);
        $title = $banner->title;

        if ($this->isDeletableUpload($banner->image_path)) {
            Storage::disk($this->uploadDisk())->delete($banner->image_path);
        }

        $banner->delete();
        $this->statusMessage = "Banner \"{$title}\" deleted.";
    }

    private function uploadDisk(): string
    {
        return config('filesystems.default') === 'local' ? 'public' : (string) config('filesystems.default');
    }

    private function isDeletableUpload(?string $path): bool
    {
        $clean = trim((string) $path);

        return $clean !== '' && ! Str::startsWith($clean, ['http://', 'https://', '/', 'seduh-assets/']);
    }

    /**
     * @return list<BannerPlacement>
     */
    private function visualPlacements(): array
    {
        return array_values(array_filter(
            BannerPlacement::cases(),
            fn (BannerPlacement $placement) => $placement !== BannerPlacement::PromoStrip
        ));
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->title = '';
        $this->title_id = '';
        $this->subtitle = '';
        $this->subtitle_id = '';
        $this->image_path = '';
        $this->imageUpload = null;
        $this->link_url = '';
        $this->placement = BannerPlacement::Hero->value;
        $this->sort_order = 0;
        $this->starts_at = '';
        $this->ends_at = '';
        $this->is_active = true;
        $this->translationNotice = null;
    }

    public function render()
    {
        return view('livewire.admin.banner-manager', [
            'banners' => Banner::where('placement', '!=', BannerPlacement::PromoStrip->value)
                ->orderBy('sort_order')
                ->latest('id')
                ->get(),
            'placements' => $this->visualPlacements(),
        ]);
    }
}

