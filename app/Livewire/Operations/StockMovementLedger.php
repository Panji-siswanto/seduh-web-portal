<?php

namespace App\Livewire\Operations;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class StockMovementLedger extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage-inventory'), 403);
    }

    public string $search = '';

    public string $typeFilter = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    #[On('stock-adjusted')]
    public function refreshLedger(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function render()
    {
        $movements = StockMovement::query()
            ->with([
                'productVariant.product',
                'productVariant.optionValues',
                'restockItem.restock',
                'orderItem.order',
                'performer',
            ])
            ->when($this->typeFilter !== 'all', fn ($query) => $query->where('type', $this->typeFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('reason', 'like', $term)
                        ->orWhereHas('productVariant', function ($variantQuery) use ($term) {
                            $variantQuery->withTrashed()->where(function ($inner) use ($term) {
                                $inner->where('sku', 'like', $term)
                                    ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', $term));
                            });
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'ledgerPage');

        return view('livewire.operations.stock-movement-ledger', [
            'movements' => $movements,
            'movementTypes' => StockMovementType::cases(),
        ]);
    }
}
