<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Services\TranslationHelperService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class CategoryManager extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage-catalogue'), 403);
    }

    public string $search = '';

    public string $sortField = 'sort_order';

    public string $sortDirection = 'asc';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $name_id = '';

    public string $slug = '';

    public string $description = '';

    public string $description_id = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?string $translationNotice = null;

    #[On('catalogue-updated')]
    public function refreshCatalogue(): void
    {
        // Triggers live re-render when sibling tabs mutate products.
    }

    public function updatedSearch(): void
    {
        $this->resetPage('categoriesPage');
    }

    public function sortBy(string $field): void
    {
        $allowed = ['sort_order', 'name', 'slug', 'active_products_count', 'is_active'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = in_array($field, ['active_products_count', 'is_active'], true) ? 'desc' : 'asc';
        }

        $this->resetPage('categoriesPage');
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->sort_order = ((int) Category::max('sort_order')) + 1;
        $this->showModal = true;
    }

    public function openEditModal(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->name_id = (string) ($category->name_id ?? '');
        $this->slug = $category->slug;
        $this->description = (string) ($category->description ?? '');
        $this->description_id = (string) ($category->description_id ?? '');
        $this->sort_order = $category->sort_order;
        $this->is_active = $category->is_active;
        $this->translationNotice = null;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->translationNotice = null;
        $this->resetValidation();
    }

    public function autoFillIndonesian(TranslationHelperService $translator): void
    {
        $this->translationNotice = null;

        $result = $translator->translateFields([
            'name_id' => $this->name,
            'description_id' => $this->description,
        ]);

        if ($result['filled'] === 0 && $result['failed'] === 0) {
            $this->translationNotice = 'Enter the English Name or Description first before clicking Auto-fill ID.';

            return;
        }

        foreach ($result['translated'] as $field => $value) {
            $this->{$field} = $value;
        }

        $this->translationNotice = $result['failed'] > 0
            ? ($result['filled'] > 0
                ? 'Partially filled Indonesian fields. Translation service could not reach all fields — review and edit before saving.'
                : 'Translation helper is currently unreachable/offline. You can type the Indonesian fields manually and click Save.')
            : 'Pre-filled Indonesian fields (unsaved). Review brand terms and click Save to persist.';
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($this->editingId)],
            'name_id' => ['nullable', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'description_id' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
        ]);

        $validated['name_id'] = trim((string) ($validated['name_id'] ?? '')) !== '' ? trim((string) $validated['name_id']) : null;
        $validated['description_id'] = trim((string) ($validated['description_id'] ?? '')) !== '' ? trim((string) $validated['description_id']) : null;

        if ($this->editingId) {
            $category = Category::findOrFail($this->editingId);
            $category->update($validated);
            $this->statusMessage = "Category \"{$category->name}\" updated.";
        } else {
            $category = Category::create($validated);
            $this->statusMessage = "Category \"{$category->name}\" created.";
        }

        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);

        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Category \"{$category->name}\" is now ".($category->is_active ? 'active' : 'hidden').'.';
    }

    public function deleteCategory(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);

        if ($category->products()->withTrashed()->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete \"{$category->name}\" because it still has products (active or archived). Reassign products first or hide this category instead.";

            return;
        }

        $name = $category->name;
        $category->delete();

        $this->dispatch('catalogue-updated');
        $this->errorMessage = null;
        $this->statusMessage = "Category \"{$name}\" deleted.";
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->name_id = '';
        $this->slug = '';
        $this->description = '';
        $this->description_id = '';
        $this->sort_order = 0;
        $this->is_active = true;
        $this->translationNotice = null;
    }

    public function render()
    {
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $categoriesQuery = Category::query()
            ->withCount(['products as active_products_count'])
            ->withCount(['products as total_products_count' => fn ($q) => $q->withTrashed()])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            });

        match ($this->sortField) {
            'name' => $categoriesQuery->orderBy('name', $direction),
            'slug' => $categoriesQuery->orderBy('slug', $direction),
            'active_products_count' => $categoriesQuery->orderBy('active_products_count', $direction),
            'is_active' => $categoriesQuery->orderBy('is_active', $direction),
            default => $categoriesQuery->orderBy('sort_order', $direction),
        };

        $categories = $categoriesQuery
            ->orderBy('name')
            ->paginate(10, ['*'], 'categoriesPage');

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
        ]);
    }
}
