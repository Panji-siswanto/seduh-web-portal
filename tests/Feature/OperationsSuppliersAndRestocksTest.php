<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Livewire\Operations\RestockManager;
use App\Livewire\Operations\SupplierManager;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OperationsSuppliersAndRestocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_restocks_route_allows_manager_and_admin_but_blocks_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($manager)
            ->get('/manage/ops/restocks')
            ->assertOk()
            ->assertSee('Restock Batches')
            ->assertSee('Suppliers Directory');

        $this->actingAs($admin)
            ->get('/manage/ops/restocks')
            ->assertOk()
            ->assertSee('Restock Batches');

        $this->actingAs($customer)
            ->get('/manage/ops/restocks')
            ->assertForbidden();
    }

    public function test_manager_can_create_edit_toggle_and_delete_unused_supplier(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        Livewire::actingAs($manager)
            ->test(SupplierManager::class)
            ->call('openCreateModal')
            ->set('name', 'PT Rumput Laut Nusantara')
            ->set('contact_person', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('email', 'supply@rumputlaut.test')
            ->set('address', 'Jl. Kemanggisan No. 8, Jakarta Barat')
            ->call('save')
            ->assertHasNoErrors();

        $supplier = Supplier::where('name', 'PT Rumput Laut Nusantara')->firstOrFail();
        $this->assertTrue($supplier->is_active);

        Livewire::actingAs($manager)
            ->test(SupplierManager::class)
            ->call('openEditModal', $supplier->id)
            ->set('contact_person', 'Siti Rahma')
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $supplier->id);

        $supplier->refresh();
        $this->assertSame('Siti Rahma', $supplier->contact_person);
        $this->assertFalse($supplier->is_active);

        Livewire::actingAs($manager)
            ->test(SupplierManager::class)
            ->call('deleteSupplier', $supplier->id);

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_recording_restock_atomically_updates_inventory_and_writes_stock_movement(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $supplier = Supplier::create([
            'name' => 'CV Kopi Robusta Lampung',
            'is_active' => true,
        ]);

        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $duoPack = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $beforeOnHand = $variant->inventory->quantity_on_hand;

        // Shared-stock variants cannot be restocked directly; base pool must be restocked.
        Livewire::actingAs($manager)
            ->test(RestockManager::class)
            ->call('openCreateModal')
            ->set('reference_no', 'RST-SHARED-BLOCK')
            ->set('received_at', now()->format('Y-m-d\TH:i'))
            ->set('items', [
                ['product_variant_id' => (string) $duoPack->id, 'quantity' => 5, 'unit_cost' => 15000, 'expiry_date' => ''],
            ])
            ->call('save')
            ->assertHasErrors(['items.0.product_variant_id']);

        Livewire::actingAs($manager)
            ->test(RestockManager::class)
            ->call('openCreateModal')
            ->set('supplier_id', (string) $supplier->id)
            ->set('reference_no', 'rst-2026-001')
            ->set('received_at', now()->format('Y-m-d\TH:i'))
            ->set('notes', 'Morning campus restock delivery')
            ->set('items', [
                [
                    'product_variant_id' => (string) $variant->id,
                    'quantity' => 24,
                    'unit_cost' => 8500,
                    'expiry_date' => now()->addMonths(6)->format('Y-m-d'),
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $restock = Restock::where('reference_no', 'RST-2026-001')->firstOrFail();
        $this->assertSame($supplier->id, $restock->supplier_id);
        $this->assertSame($manager->id, $restock->received_by);
        $this->assertCount(1, $restock->items);

        $variant->inventory->refresh();
        $this->assertSame($beforeOnHand + 24, $variant->inventory->quantity_on_hand);
        $this->assertSame(intdiv($beforeOnHand + 24, 2), $duoPack->fresh()->available_stock);

        $movement = StockMovement::where('restock_item_id', $restock->items->first()->id)->firstOrFail();
        $this->assertSame(StockMovementType::RestockIn, $movement->type);
        $this->assertSame(24, $movement->quantity_change);
        $this->assertSame($manager->id, $movement->performed_by);
    }

    public function test_supplier_cannot_be_deleted_when_restock_batches_exist(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $supplier = Supplier::create([
            'name' => 'PT Bahan Seduh Utama',
            'is_active' => true,
        ]);

        Restock::create([
            'supplier_id' => $supplier->id,
            'received_by' => $manager->id,
            'reference_no' => 'RST-GUARD-001',
            'received_at' => now(),
        ]);

        Livewire::actingAs($manager)
            ->test(SupplierManager::class)
            ->call('deleteSupplier', $supplier->id)
            ->assertSee('Cannot delete');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_restock_rejects_duplicate_variants_in_batch_and_duplicate_reference_no(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $variant = ProductVariant::firstOrFail();

        Restock::create([
            'received_by' => $manager->id,
            'reference_no' => 'RST-DUP-001',
            'received_at' => now(),
        ]);

        Livewire::actingAs($manager)
            ->test(RestockManager::class)
            ->call('openCreateModal')
            ->set('reference_no', 'RST-DUP-001')
            ->set('received_at', now()->format('Y-m-d\TH:i'))
            ->set('items', [
                ['product_variant_id' => (string) $variant->id, 'quantity' => 5, 'unit_cost' => 9000, 'expiry_date' => ''],
                ['product_variant_id' => (string) $variant->id, 'quantity' => 3, 'unit_cost' => 9000, 'expiry_date' => ''],
            ])
            ->call('save')
            ->assertHasErrors(['reference_no', 'items.0.product_variant_id', 'items.1.product_variant_id']);
    }

    public function test_backoffice_overview_displays_operations_kpis_for_manager_and_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        // Operations\SupplierSeeder already seeds 2 active suppliers; adding 1 makes 3 active suppliers.
        Supplier::create(['name' => 'PT Kopi Kampus', 'is_active' => true]);

        Order::create([
            'order_number' => 'SDH-20261207-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Paid,
            'subtotal' => 38000,
            'discount_total' => 0,
            'grand_total' => 38000,
            'placed_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get('/manage')
            ->assertOk()
            ->assertSee('Supply &amp; Restocks', false)
            ->assertSee('3 Active Suppliers')
            ->assertSee('1 In Progress')
            ->assertSee('Rp 38.000')
            ->assertDontSee('Administration');

        $this->actingAs($admin)
            ->get('/manage')
            ->assertOk()
            ->assertSee('3 Active Suppliers')
            ->assertSee('Rp 38.000')
            ->assertSee('New Inquiries');
    }
}