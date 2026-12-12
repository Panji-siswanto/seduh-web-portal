<?php

namespace App\Livewire\Operations;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class StockMovementLedger extends Component
{
    use WithPagination;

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
```

### 2. `StockMovementLedger` Blade View
- `resources/views/livewire/operations/stock-movement-ledger.blade.php`

```blade
<div class="space-y-6">
    <div class="rounded-2xl bg-cream-200/70 border border-coffee-200 px-4 py-3 text-xs text-coffee-800">
        <strong>Immutable Audit Trail:</strong> Every restock receipt, sale deduction, return, and manual stock adjustment is recorded permanently in <span class="font-mono">stock_movements</span> (read-only).
    </div>

    <div class="flex flex-col sm:flex-row gap-3 sm:max-w-xl">
        <input type="text"
               wire:model.live.debounce.300ms="search"
               placeholder="Search by SKU, product, or reason..."
               class="flex-1 rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

        <select wire:model.live="typeFilter"
                class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
            <option value="all">All Movement Types</option>
            @foreach ($movementTypes as $type)
                <option value="{{ $type->value }}">{{ str_replace('_', ' ', ucfirst($type->value)) }}</option>
            @endforeach
        </select>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Timestamp</th>
                        <th class="px-5 py-3.5">
                            <span class="inline-flex items-center gap-1 cursor-help"
                                  title="SKU (Stock Keeping Unit): Unique internal item code used to identify each variant in stock and orders.">
                                Variant &amp; SKU
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-coffee-200/80 text-coffee-700 text-[10px] font-bold">?</span>
                            </span>
                        </th>
                        <th class="px-4 py-3.5 text-center">Type</th>
                        <th class="px-4 py-3.5 text-center">Delta</th>
                        <th class="px-5 py-3.5">Reference &amp; Reason</th>
                        <th class="px-5 py-3.5">Performed By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($movements as $movement)
                        @php
                            $isPositive = $movement->quantity_change > 0;
                            $typeLabel = str_replace('_', ' ', ucfirst($movement->type->value));
                        @endphp
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-3.5 text-xs text-coffee-600 whitespace-nowrap">
                                {{ $movement->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-coffee-950">{{ $movement->productVariant?->product?->name ?? 'Archived Product' }}</p>
                                <p class="text-xs font-mono text-coffee-600">{{ $movement->productVariant?->sku }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase {{ $isPositive ? 'bg-seaweed-100 text-seaweed-800' : 'bg-amber-100 text-amber-900' }}">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono font-bold whitespace-nowrap {{ $isPositive ? 'text-seaweed-700' : 'text-red-700' }}">
                                {{ $isPositive ? '+'.$movement->quantity_change : $movement->quantity_change }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-coffee-700">
                                @if ($movement->restockItem?->restock)
                                    <span class="font-mono font-semibold text-coffee-950">{{ $movement->restockItem->restock->reference_no }}</span>
                                @elseif ($movement->orderItem?->order)
                                    <span class="font-mono font-semibold text-coffee-950">{{ $movement->orderItem->order->order_number }}</span>
                                @else
                                    <span class="font-semibold text-coffee-700">Manual Entry</span>
                                @endif
                                @if ($movement->reason)
                                    <p class="text-coffee-600 mt-0.5">{{ $movement->reason }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-coffee-700 whitespace-nowrap">
                                {{ $movement->performer?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-coffee-600">
                                No stock movements recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</div>