<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Review;
use App\Services\TranslationHelperService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewModerationManager extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('moderate-reviews'), 403);
    }

    public string $search = '';

    public string $statusFilter = 'all';

    public string $sourceFilter = 'all';

    public string $ratingFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $product_id = '';

    public string $reviewer_name = '';

    public string $reviewer_role = '';

    public string $reviewer_role_id = '';

    public int $rating = 5;

    public string $comment = '';

    public string $comment_id = '';

    public bool $is_published = true;

    public bool $is_featured = false;

    public bool $showTranslationModal = false;

    public ?int $translatingReviewId = null;

    public string $translatingSourceComment = '';

    public string $translatingCommentId = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?string $translationNotice = null;

    public ?string $translationModalNotice = null;

    public function updatedSearch(): void
    {
        $this->resetPage('reviewsPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('reviewsPage');
    }

    public function updatedSourceFilter(): void
    {
        $this->resetPage('reviewsPage');
    }

    public function updatedRatingFilter(): void
    {
        $this->resetPage('reviewsPage');
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $reviewId): void
    {
        $review = Review::findOrFail($reviewId);

        if ($review->is_verified_purchase) {
            $this->statusMessage = null;
            $this->errorMessage = 'Verified customer purchase reviews cannot be edited. You can publish, hide, feature, translate (ID), or delete them.';

            return;
        }

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;
        $this->translationNotice = null;

        $this->editingId = $review->id;
        $this->product_id = $review->product_id !== null ? (string) $review->product_id : '';
        $this->reviewer_name = (string) ($review->reviewer_name ?? '');
        $this->reviewer_role = (string) ($review->reviewer_role ?? '');
        $this->reviewer_role_id = (string) ($review->reviewer_role_id ?? '');
        $this->rating = (int) $review->rating;
        $this->comment = (string) ($review->comment ?? '');
        $this->comment_id = (string) ($review->comment_id ?? '');
        $this->is_published = $review->is_published;
        $this->is_featured = $review->is_featured;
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
        if (trim($this->comment) === '' && trim($this->reviewer_role) === '') {
            $this->translationNotice = 'Enter the English comment or reviewer role first before auto-filling Indonesian.';

            return;
        }

        $anyFilled = false;

        if (trim($this->reviewer_role) !== '') {
            $translatedRole = $translator->translateToIndonesian($this->reviewer_role);
            if ($translatedRole !== null) {
                $this->reviewer_role_id = $translatedRole;
                $anyFilled = true;
            }
        }

        if (trim($this->comment) !== '') {
            $translatedComment = $translator->translateToIndonesian($this->comment);
            if ($translatedComment !== null) {
                $this->comment_id = $translatedComment;
                $anyFilled = true;
            }
        }

        $this->translationNotice = $anyFilled
            ? 'Indonesian translation pre-filled — review and click Save to persist.'
            : 'Translation service unavailable — please type the Indonesian fields manually.';
    }

    public function openTranslationModal(int $reviewId): void
    {
        $review = Review::findOrFail($reviewId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;
        $this->translationModalNotice = null;

        $this->translatingReviewId = $review->id;
        $this->translatingSourceComment = (string) ($review->comment ?? '');
        $this->translatingCommentId = (string) ($review->comment_id ?? '');
        $this->showTranslationModal = true;
    }

    public function closeTranslationModal(): void
    {
        $this->showTranslationModal = false;
        $this->translatingReviewId = null;
        $this->translatingSourceComment = '';
        $this->translatingCommentId = '';
        $this->translationModalNotice = null;
        $this->resetValidation();
    }

    public function autoFillTranslationModal(TranslationHelperService $translator): void
    {
        if (trim($this->translatingSourceComment) === '') {
            $this->translationModalNotice = 'This review has no written comment to translate.';

            return;
        }

        $translated = $translator->translateToIndonesian($this->translatingSourceComment);

        if ($translated !== null) {
            $this->translatingCommentId = $translated;
            $this->translationModalNotice = 'Indonesian translation pre-filled — review and click Save Translation to persist.';

            return;
        }

        $this->translationModalNotice = 'Translation service unavailable — please type the Indonesian translation manually.';
    }

    public function saveTranslation(): void
    {
        if (! $this->translatingReviewId) {
            return;
        }

        $validated = $this->validate([
            'translatingCommentId' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = Review::findOrFail($this->translatingReviewId);
        $trimmed = trim((string) ($validated['translatingCommentId'] ?? ''));
        $review->update([
            'comment_id' => $trimmed !== '' ? $trimmed : null,
        ]);

        $this->errorMessage = null;
        $this->statusMessage = "Indonesian translation updated for review by \"{$review->display_author}\".";
        $this->closeTranslationModal();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'reviewer_name' => ['required', 'string', 'min:2', 'max:120'],
            'reviewer_role' => ['nullable', 'string', 'max:80'],
            'reviewer_role_id' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
            'comment_id' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

        $featured = (bool) $validated['is_featured'];
        $published = $featured ? true : (bool) $validated['is_published'];

        $payload = [
            'order_item_id' => null,
            'product_id' => $validated['product_id'] !== null && $validated['product_id'] !== ''
                ? (int) $validated['product_id']
                : null,
            'reviewer_name' => trim($validated['reviewer_name']),
            'reviewer_role' => trim((string) ($validated['reviewer_role'] ?? '')) ?: null,
            'reviewer_role_id' => trim((string) ($validated['reviewer_role_id'] ?? '')) ?: null,
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
            'comment_id' => trim((string) ($validated['comment_id'] ?? '')) ?: null,
            'is_published' => $published,
            'is_featured' => $featured,
        ];

        if ($this->editingId) {
            $review = Review::findOrFail($this->editingId);

            if ($review->is_verified_purchase) {
                $this->showModal = false;
                $this->statusMessage = null;
                $this->errorMessage = 'Verified customer purchase reviews cannot be edited.';

                return;
            }

            $review->update($payload);
            $this->statusMessage = "Booth testimonial from \"{$review->reviewer_name}\" updated.";
        } else {
            $review = Review::create($payload);
            $this->statusMessage = "Booth testimonial from \"{$review->reviewer_name}\" added.";
        }

        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm();
    }

    public function togglePublished(int $reviewId): void
    {
        $review = Review::findOrFail($reviewId);
        $nextPublished = ! $review->is_published;

        $review->update([
            'is_published' => $nextPublished,
            'is_featured' => $nextPublished ? $review->is_featured : false,
        ]);

        $this->errorMessage = null;
        $this->statusMessage = 'Review is now '.($nextPublished ? 'published' : 'hidden').'.';
    }

    public function toggleFeatured(int $reviewId): void
    {
        $review = Review::findOrFail($reviewId);
        $nextFeatured = ! $review->is_featured;

        $review->update([
            'is_featured' => $nextFeatured,
            'is_published' => $nextFeatured ? true : $review->is_published,
        ]);

        $this->errorMessage = null;
        $this->statusMessage = $nextFeatured
            ? 'Review marked as featured on storefront.'
            : 'Review removed from featured showcase.';
    }

    public function deleteReview(int $reviewId): void
    {
        $review = Review::findOrFail($reviewId);
        $author = $review->display_author;
        $review->delete();

        $this->errorMessage = null;
        $this->statusMessage = "Review by \"{$author}\" deleted.";
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->product_id = '';
        $this->reviewer_name = '';
        $this->reviewer_role = 'BINUS Anggrek Student';
        $this->reviewer_role_id = '';
        $this->rating = 5;
        $this->comment = '';
        $this->comment_id = '';
        $this->translationNotice = null;
        $this->is_published = true;
        $this->is_featured = false;
    }

    public function render()
    {
        $reviews = Review::query()
            ->with(['orderItem.order.user', 'orderItem.productVariant.product', 'product'])
            ->when($this->statusFilter === 'published', fn ($q) => $q->where('is_published', true))
            ->when($this->statusFilter === 'hidden', fn ($q) => $q->where('is_published', false))
            ->when($this->statusFilter === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($this->sourceFilter === 'verified', fn ($q) => $q->verified())
            ->when($this->sourceFilter === 'manual', fn ($q) => $q->manual())
            ->when($this->ratingFilter !== '', fn ($q) => $q->where('rating', (int) $this->ratingFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('reviewer_name', 'like', $term)
                        ->orWhere('reviewer_role', 'like', $term)
                        ->orWhere('reviewer_role_id', 'like', $term)
                        ->orWhere('comment', 'like', $term)
                        ->orWhere('comment_id', 'like', $term)
                        ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', $term)->orWhere('name_id', 'like', $term))
                        ->orWhereHas('orderItem', fn ($oq) => $oq->where('product_name', 'like', $term)
                            ->orWhereHas('order.user', fn ($uq) => $uq->where('name', 'like', $term)));
                });
            })
            ->latest('id')
            ->paginate(10, ['*'], 'reviewsPage');

        return view('livewire.admin.review-moderation-manager', [
            'reviews' => $reviews,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'summary' => [
                'total' => Review::count(),
                'verified' => Review::verified()->count(),
                'manual' => Review::manual()->count(),
            ],
        ]);
    }
}
