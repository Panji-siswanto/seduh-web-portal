<?php

namespace App\Livewire\Admin;

use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Validation\Rule;
use Livewire\Component;

class FaqManager extends Component
{
    public string $newCategoryName = '';

    public string $categoryFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $faq_category_id = '';

    public string $question = '';

    public string $answer = '';

    public int $sort_order = 0;

    public bool $is_published = true;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function createCategory(): void
    {
        $this->newCategoryName = trim($this->newCategoryName);

        $validated = $this->validate([
            'newCategoryName' => ['required', 'string', 'max:80', Rule::unique('faq_categories', 'name')],
        ]);

        $cat = FaqCategory::create([
            'name' => $validated['newCategoryName'],
            'sort_order' => ((int) FaqCategory::max('sort_order')) + 1,
        ]);

        $this->newCategoryName = '';
        $this->errorMessage = null;
        $this->statusMessage = "FAQ category \"{$cat->name}\" created.";
    }

    public function deleteCategory(int $categoryId): void
    {
        $cat = FaqCategory::findOrFail($categoryId);

        if ($cat->faqs()->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete FAQ category \"{$cat->name}\" while it still contains FAQs.";

            return;
        }

        $name = $cat->name;
        $cat->delete();

        $this->errorMessage = null;
        $this->statusMessage = "FAQ category \"{$name}\" deleted.";
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $first = FaqCategory::orderBy('sort_order')->first();
        $this->faq_category_id = $this->categoryFilter !== '' ? $this->categoryFilter : ($first ? (string) $first->id : '');
        $this->sort_order = ((int) Faq::max('sort_order')) + 1;
        $this->showModal = true;
    }

    public function openEditModal(int $faqId): void
    {
        $faq = Faq::findOrFail($faqId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $faq->id;
        $this->faq_category_id = (string) $faq->faq_category_id;
        $this->question = $faq->question;
        $this->answer = $faq->answer;
        $this->sort_order = $faq->sort_order;
        $this->is_published = $faq->is_published;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'faq_category_id' => ['required', 'integer', Rule::exists('faq_categories', 'id')],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_published' => ['boolean'],
        ]);

        if ($this->editingId) {
            $faq = Faq::findOrFail($this->editingId);
            $faq->update($validated);
            $this->statusMessage = 'FAQ updated.';
        } else {
            Faq::create($validated);
            $this->statusMessage = 'FAQ created.';
        }

        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm();
    }

    public function togglePublished(int $faqId): void
    {
        $faq = Faq::findOrFail($faqId);
        $faq->update(['is_published' => ! $faq->is_published]);

        $this->errorMessage = null;
        $this->statusMessage = 'FAQ is now '.($faq->is_published ? 'published' : 'hidden').'.';
    }

    public function deleteFaq(int $faqId): void
    {
        $faq = Faq::findOrFail($faqId);
        $faq->delete();

        $this->errorMessage = null;
        $this->statusMessage = 'FAQ deleted.';
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->faq_category_id = '';
        $this->question = '';
        $this->answer = '';
        $this->sort_order = 0;
        $this->is_published = true;
    }

    public function render()
    {
        $categories = FaqCategory::withCount('faqs')->orderBy('sort_order')->orderBy('name')->get();

        $faqs = Faq::with('faqCategory')
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('faq_category_id', (int) $this->categoryFilter))
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        return view('livewire.admin.faq-manager', [
            'categories' => $categories,
            'faqs' => $faqs,
        ]);
    }
}
