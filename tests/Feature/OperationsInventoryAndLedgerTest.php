<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Livewire\Operations\InventoryMonitor;
use App\Livewire\Operations\StockMovementLedger;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OperationsInventoryAndLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_route_enforces_manage_inventory_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($manager)
            ->get('/manage/ops/inventory')
            ->assertOk()
            ->assertSee('Inventory Monitor')
            ->assertSee('Stock Movements Ledger')
            ->assertSee('SDH-CUP-ICED')
            ->assertSee('SDH-POUCH-LESS')
            ->assertDontSee('Shared by:')
            ->assertDontSee('Total On Hand');

        $this->actingAs($admin)
            ->get('/manage/ops/inventory')
            ->assertOk()
            ->assertSee('Inventory Monitor');

        $this->actingAs($customer)
            ->get('/manage/ops/inventory')
            ->assertForbidden();
    }

    public function test_inventory_monitor_displays_active_cart_counts_and_low_stock_filter(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $lowVariant = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $lowVariant->id,
            'quantity' => 4,
        ]);

        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->assertSee('SDH-POUCH-LESS')
            ->assertSee('SDH-POUCH-ORIG')
            ->set('stockFilter', 'low')
            ->assertSee('SDH-POUCH-LESS')
            ->assertDontSee('SDH-POUCH-ORIG');
    }

    public function test_manager_can_update_low_stock_threshold(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $inventory = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail()->inventory;

        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->call('openThresholdModal', $inventory->id)
            ->set('low_stock_threshold', 25)
            ->call('saveThreshold')
            ->assertHasNoErrors();

        $this->assertSame(25, $inventory->fresh()->low_stock_threshold);
    }

    public function test_inbound_manual_adjustments_increment_stock_and_append_ledger(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $inventory = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail()->inventory;
        $before = $inventory->quantity_on_hand;

        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->call('openAdjustModal', $inventory->id)
            ->set('adjustmentType', StockMovementType::AdjustmentIn->value)
            ->set('adjustmentQty', 12)
            ->set('adjustmentReason', 'Physical stock opname surplus')
            ->call('saveAdjustment')
            ->assertHasNoErrors()
            ->assertDispatched('stock-adjusted');

        $this->assertSame($before + 12, $inventory->fresh()->quantity_on_hand);

        $movement = StockMovement::latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::AdjustmentIn, $movement->type);
        $this->assertSame(12, $movement->quantity_change);
        $this->assertSame($manager->id, $movement->performed_by);
        $this->assertSame('Physical stock opname surplus', $movement->reason);
    }

    public function test_outbound_adjustments_decrement_stock_and_protect_reserved_holds(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $inventory = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail()->inventory;

        $inventory->update([
            'quantity_on_hand' => 10,
            'quantity_reserved' => 6,
        ]);

        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->call('openAdjustModal', $inventory->id)
            ->set('adjustmentType', StockMovementType::Waste->value)
            ->set('adjustmentQty', 5)
            ->set('adjustmentReason', 'Damaged pouch seal')
            ->call('saveAdjustment')
            ->assertHasErrors(['adjustmentQty']);

        $this->assertSame(10, $inventory->fresh()->quantity_on_hand);

        Livewire::actingAs($manager)
            ->test(InventoryMonitor::class)
            ->call('openAdjustModal', $inventory->id)
            ->set('adjustmentType', StockMovementType::Waste->value)
            ->set('adjustmentQty', 3)
            ->set('adjustmentReason', 'Damaged pouch seal')
            ->call('saveAdjustment')
            ->assertHasNoErrors();

        $this->assertSame(7, $inventory->fresh()->quantity_on_hand);

        $movement = StockMovement::latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::Waste, $movement->type);
        $this->assertSame(-3, $movement->quantity_change);
    }

    public function test_stock_movement_ledger_filters_by_type_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();

        StockMovement::create([
            'product_variant_id' => $variant->id,
            'type' => StockMovementType::AdjustmentIn,
            'quantity_change' => 8,
            'performed_by' => $manager->id,
            'reason' => 'Cycle count gain alpha',
        ]);

        StockMovement::create([
            'product_variant_id' => $variant->id,
            'type' => StockMovementType::Waste,
            'quantity_change' => -2,
            'performed_by' => $manager->id,
            'reason' => 'Torn sachet beta',
        ]);

        Livewire::actingAs($manager)
            ->test(StockMovementLedger::class)
            ->assertSee('Cycle count gain alpha')
            ->assertSee('Torn sachet beta')
            ->set('typeFilter', StockMovementType::Waste->value)
            ->assertSee('Torn sachet beta')
            ->assertDontSee('Cycle count gain alpha')
            ->set('typeFilter', 'all')
            ->set('search', 'alpha')
            ->assertSee('Cycle count gain alpha')
            ->assertDontSee('Torn sachet beta');
    }
}