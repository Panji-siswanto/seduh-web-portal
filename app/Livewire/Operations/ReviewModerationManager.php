<?php

namespace App\Livewire\Operations;

use App\Models\Product;
use App\Models\Review;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewModerationManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $sourceFilter = 'all';

    public string $ratingFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $product_id = '';

    public string $reviewer_name = '';

    public string $reviewer_role = '';

    public int $rating = 5;

    public string $comment = '';

    public bool $is_published = true;

    public bool $is_featured = false;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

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
            $this->errorMessage = 'Verified customer purchase reviews cannot be edited. You can publish, hide, feature, or delete them.';

            return;
        }

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $review->id;
        $this->product_id = $review->product_id !== null ? (string) $review->product_id : '';
        $this->reviewer_name = (string) ($review->reviewer_name ?? '');
        $this->reviewer_role = (string) ($review->reviewer_role ?? '');
        $this->rating = (int) $review->rating;
        $this->comment = (string) ($review->comment ?? '');
        $this->is_published = $review->is_published;
        $this->is_featured = $review->is_featured;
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
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'reviewer_name' => ['required', 'string', 'min:2', 'max:120'],
            'reviewer_role' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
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
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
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
        $this->rating = 5;
        $this->comment = '';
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
                        ->orWhere('comment', 'like', $term)
                        ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', $term))
                        ->orWhereHas('orderItem', fn ($oq) => $oq->where('product_name', 'like', $term)
                            ->orWhereHas('order.user', fn ($uq) => $uq->where('name', 'like', $term)));
                });
            })
            ->latest('id')
            ->paginate(10, ['*'], 'reviewsPage');

        return view('livewire.operations.review-moderation-manager', [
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
