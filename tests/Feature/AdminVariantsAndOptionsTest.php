<?php

namespace Tests\Feature;

use App\Livewire\Admin\OptionManager;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\VariantManager;
use App\Models\Category;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminVariantsAndOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_workspace_renders_variants_and_options_tabs_for_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/manage/admin/catalogue')
            ->assertOk()
            ->assertSee('Variants &amp; SKUs', false)
            ->assertSee('Option Types')
            ->assertDontSee('Archive-only policy active')
            ->assertSee('SDH-POUCH-ORIG')
            ->assertSee('Sweetness');
    }

    public function test_admin_can_create_edit_and_delete_unused_option_type_and_values(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->set('newTypeName', 'Pack Size')
            ->call('createType')
            ->assertHasNoErrors();

        $type = OptionType::where('name', 'Pack Size')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->set("newValueNames.{$type->id}", '10 Sachets')
            ->call('addValue', $type->id)
            ->assertHasNoErrors();

        $val = OptionValue::where('option_type_id', $type->id)->where('value', '10 Sachets')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->call('startEditValue', $val->id)
            ->set('editingValueName', '12 Sachets')
            ->set('editingValueSortOrder', 2)
            ->call('saveValue')
            ->assertHasNoErrors()
            ->call('startEditType', $type->id)
            ->set('editingTypeName', 'Box Size')
            ->call('saveType')
            ->assertHasNoErrors();

        $this->assertSame('Box Size', $type->fresh()->name);
        $this->assertSame('12 Sachets', $val->fresh()->value);

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->call('deleteValue', $val->id)
            ->call('deleteType', $type->id);

        $this->assertDatabaseMissing('option_values', ['id' => $val->id]);
        $this->assertDatabaseMissing('option_types', ['id' => $type->id]);
    }

    public function test_admin_cannot_delete_option_value_or_type_linked_to_a_variant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $serving = OptionType::where('name', 'Serving')->firstOrFail();
        $iced = OptionValue::where('option_type_id', $serving->id)->where('value', 'Iced')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->call('deleteValue', $iced->id)
            ->assertSee('Cannot delete option value')
            ->call('deleteType', $serving->id)
            ->assertSee('Cannot delete option type');

        $this->assertDatabaseHas('option_values', ['id' => $iced->id]);
        $this->assertDatabaseHas('option_types', ['id' => $serving->id]);
    }

    public function test_creating_a_variant_atomically_creates_one_to_one_inventory_and_syncs_options(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $product = Product::where('slug', 'seduh-signature-cup')->firstOrFail();
        $serving = OptionType::where('name', 'Serving')->firstOrFail();
        $sweetness = OptionType::where('name', 'Sweetness')->firstOrFail();
        $iced = OptionValue::where('option_type_id', $serving->id)->where('value', 'Iced')->firstOrFail();
        $lessSugar = OptionValue::where('option_type_id', $sweetness->id)->where('value', 'Less Sugar')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openCreateModal')
            ->set('product_id', (string) $product->id)
            ->set('sku', 'sdh-cup-iced-ls')
            ->set('price', 21000)
            ->set('weight_grams', 350)
            ->set('low_stock_threshold', 12)
            ->set("selectedOptions.{$serving->id}", (string) $iced->id)
            ->set("selectedOptions.{$sweetness->id}", (string) $lessSugar->id)
            ->call('save')
            ->assertHasNoErrors();

        $variant = ProductVariant::where('sku', 'SDH-CUP-ICED-LS')->firstOrFail();
        $this->assertSame(21000, $variant->price);
        $this->assertNotNull($variant->inventory);
        $this->assertSame(0, $variant->inventory->quantity_on_hand);
        $this->assertSame(12, $variant->inventory->low_stock_threshold);
        $this->assertCount(2, $variant->optionValues);
        $this->assertStringContainsString('Iced', $variant->label);
        $this->assertStringContainsString('Less Sugar', $variant->label);
    }

    public function test_duplicate_sku_is_rejected_even_when_existing_variant_is_archived(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $existing = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();
        $existing->delete();

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openCreateModal')
            ->set('product_id', (string) $existing->product_id)
            ->set('sku', 'SDH-CUP-HOT')
            ->set('price', 22000)
            ->set('weight_grams', 350)
            ->call('save')
            ->assertHasErrors(['sku']);
    }

    public function test_admin_can_edit_toggle_archive_and_restore_variant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $variant = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openEditModal', $variant->id)
            ->set('price', 28500)
            ->set('low_stock_threshold', 20)
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $variant->id);

        $variant->refresh();
        $this->assertSame(28500, $variant->price);
        $this->assertSame(20, $variant->inventory->low_stock_threshold);
        $this->assertFalse($variant->is_active);

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('archive', $variant->id);

        $archived = ProductVariant::withTrashed()->findOrFail($variant->id);
        $this->assertTrue($archived->trashed());
        $this->assertFalse(ProductVariant::sellable()->where('id', $variant->id)->exists());

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->set('statusFilter', 'archived')
            ->assertSee('SDH-POUCH-LESS')
            ->call('restore', $variant->id);

        $restored = ProductVariant::findOrFail($variant->id);
        $this->assertFalse($restored->trashed());
        $this->assertTrue($restored->is_active);
    }

    public function test_admin_can_link_variant_to_shared_stock_pool_with_multiplier_and_blocks_chaining(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $bundleProduct = Product::where('slug', 'seduh-duo-bundling')->firstOrFail();
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cupHot = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();

        // Attempting to link to a child variant (SDH-CUP-HOT) instead of an independent stock pool is rejected.
        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openCreateModal')
            ->set('product_id', (string) $bundleProduct->id)
            ->set('sku', 'SDH-QUAD-CHAIN')
            ->set('price', 65000)
            ->set('weight_grams', 1400)
            ->set('stock_source_variant_id', (string) $cupHot->id)
            ->set('stock_multiplier', 4)
            ->call('save')
            ->assertHasErrors(['stock_source_variant_id']);

        // Linking to independent pool SDH-CUP-ICED (50 avail) with multiplier 4 yields floor(50/4) = 12 packs.
        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openCreateModal')
            ->set('product_id', (string) $bundleProduct->id)
            ->set('sku', 'SDH-QUAD-PACK')
            ->set('price', 65000)
            ->set('weight_grams', 1400)
            ->set('stock_source_variant_id', (string) $cupIced->id)
            ->set('stock_multiplier', 4)
            ->call('save')
            ->assertHasNoErrors();

        $quad = ProductVariant::where('sku', 'SDH-QUAD-PACK')->firstOrFail();
        $this->assertSame($cupIced->id, $quad->stock_source_variant_id);
        $this->assertSame(4, $quad->stock_multiplier);
        $this->assertSame(12, $quad->available_stock);
    }

    public function test_archiving_shared_option_value_hot_keeps_cup_pool_intact_and_restores_linked_variants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $hot = OptionValue::where('value', 'Hot')->firstOrFail();
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cupHot = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();
        $cupHotLess = ProductVariant::where('sku', 'SDH-CUP-HOT-LESS')->firstOrFail();
        $duoHot = ProductVariant::where('sku', 'SDH-DUO-HOT')->firstOrFail();
        $duoHotLess = ProductVariant::where('sku', 'SDH-DUO-HOT-LESS')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->assertSee('Used by 4 variants')
            ->assertDontSee('4 SKUs')
            ->call('startEditValue', $hot->id)
            ->assertSee('Option Label')
            ->assertSee('Display Order')
            ->call('cancelEditValue')
            ->call('openArchiveValueModal', $hot->id)
            ->assertSet('showArchiveModal', true)
            ->assertSee('Uses shared stock pool')
            ->call('confirmArchiveValue')
            ->assertSet('showArchiveModal', false)
            ->assertSee('Archived');

        $this->assertSoftDeleted('option_values', ['id' => $hot->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $cupHot->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $cupHotLess->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $duoHot->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $duoHotLess->id]);
        $this->assertSame(50, $cupIced->inventory->fresh()->quantity_on_hand);
        $this->assertStringContainsString('Hot', ProductVariant::withTrashed()->with('optionValues')->findOrFail($cupHot->id)->label);

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->set('showArchived', true)
            ->assertSee('Archived')
            ->call('restoreValue', $hot->id)
            ->assertSee('Restored');

        $this->assertNotNull(OptionValue::find($hot->id));
        foreach ([$cupHot, $cupHotLess, $duoHot, $duoHotLess] as $variant) {
            $restored = ProductVariant::findOrFail($variant->id);
            $this->assertTrue($restored->is_active);
            $this->assertSame($cupIced->id, $restored->stock_source_variant_id);
        }
        $this->assertSame(50, $cupHot->fresh()->available_stock);
        $this->assertSame(25, $duoHot->fresh()->available_stock);
    }

    public function test_archiving_less_sugar_and_pool_owner_iced_preserves_stock_and_restores_all_variants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        // 1. Archiving Less Sugar preserves independent pouch stock untouched and hides all Less Sugar variants.
        $lessSugar = OptionValue::where('value', 'Less Sugar')->firstOrFail();
        $pouchOrig = ProductVariant::where('sku', 'SDH-POUCH-ORIG')->firstOrFail();
        $pouchLess = ProductVariant::where('sku', 'SDH-POUCH-LESS')->firstOrFail();
        $cupIcedLess = ProductVariant::where('sku', 'SDH-CUP-ICED-LESS')->firstOrFail();
        $duoIcedLess = ProductVariant::where('sku', 'SDH-DUO-ICED-LESS')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->call('openArchiveValueModal', $lessSugar->id)
            ->assertSet('showArchiveModal', true)
            ->assertSee('stays preserved on this variant until restored')
            ->call('confirmArchiveValue')
            ->assertSet('showArchiveModal', false);

        $this->assertSoftDeleted('option_values', ['id' => $lessSugar->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $pouchLess->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $cupIcedLess->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $duoIcedLess->id]);
        $this->assertSame(10, $pouchLess->inventory->fresh()->quantity_on_hand);
        $this->assertSame(60, $pouchOrig->inventory->fresh()->quantity_on_hand);

        // Restoring Less Sugar restores the pouch (still independent with 10 boxes) and all Less Sugar cup/duo variants.
        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->set('showArchived', true)
            ->call('restoreValue', $lessSugar->id)
            ->assertSee('Restored');

        $pouchLess->refresh();
        $this->assertFalse($pouchLess->trashed());
        $this->assertTrue($pouchLess->is_active);
        $this->assertNull($pouchLess->stock_source_variant_id);
        $this->assertSame(10, $pouchLess->inventory->fresh()->quantity_on_hand);
        $this->assertFalse($cupIcedLess->fresh()->trashed());
        $this->assertFalse($duoIcedLess->fresh()->trashed());

        // 2. Pool owner: Archiving Iced automatically hands off 50 cups & pool ownership to surviving Hot Cup.
        $iced = OptionValue::where('value', 'Iced')->firstOrFail();
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cupHot = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();
        $duoPack = ProductVariant::where('sku', 'SDH-DUO-PACK')->firstOrFail();
        $duoHot = ProductVariant::where('sku', 'SDH-DUO-HOT')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->call('openArchiveValueModal', $iced->id)
            ->assertSee('Shared stock pool will stay synced automatically')
            ->call('confirmArchiveValue')
            ->assertSet('showArchiveModal', false);

        $cupHot->refresh();
        $duoHot->refresh();
        $this->assertSoftDeleted('option_values', ['id' => $iced->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $cupIced->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $duoPack->id]);
        $this->assertNull($cupHot->stock_source_variant_id);
        $this->assertSame($cupHot->id, $duoHot->stock_source_variant_id);
        $this->assertSame(50, $cupHot->inventory->fresh()->quantity_on_hand);
        $this->assertSame(0, $cupIced->inventory->fresh()->quantity_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $cupIced->id,
            'type' => 'adjustment_out',
            'quantity_change' => -50,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $cupHot->id,
            'type' => 'adjustment_in',
            'quantity_change' => 50,
        ]);

        // Restoring Iced automatically restores SDH-CUP-ICED & SDH-DUO-PACK cleanly linked to SDH-CUP-HOT (no 2-level chains).
        Livewire::actingAs($admin)
            ->test(OptionManager::class)
            ->set('showArchived', true)
            ->call('restoreValue', $iced->id)
            ->assertSee('Restored');

        $cupIced->refresh();
        $duoPack->refresh();
        $this->assertFalse($cupIced->trashed());
        $this->assertTrue($cupIced->is_active);
        $this->assertSame($cupHot->id, $cupIced->stock_source_variant_id);
        $this->assertSame(50, $cupIced->available_stock);
        $this->assertFalse($duoPack->trashed());
        $this->assertTrue($duoPack->is_active);
        $this->assertSame($cupHot->id, $duoPack->stock_source_variant_id);
        $this->assertSame(25, $duoPack->available_stock);
    }

    public function test_admin_can_bulk_assign_variants_to_zero_variant_product_and_archive_pool_owner_safely(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $category = Category::where('slug', 'ready-to-drink')->firstOrFail();

        $product = Product::create([
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'name' => 'Test Matcha Baru',
            'slug' => 'test-matcha-baru',
            'is_active' => true,
            'is_featured' => true,
        ]);

        // 0-variant product shows sleek single-line "0 · Assign" pill and opens in-place modal without tab redirect.
        $serving = OptionType::where('name', 'Serving')->firstOrFail();
        $sweetness = OptionType::where('name', 'Sweetness')->firstOrFail();
        $iced = OptionValue::where('option_type_id', $serving->id)->where('value', 'Iced')->firstOrFail();
        $hot = OptionValue::where('option_type_id', $serving->id)->where('value', 'Hot')->firstOrFail();
        $box = OptionValue::where('option_type_id', $serving->id)->where('value', '20-Bag Box')->firstOrFail();
        $normal = OptionValue::where('option_type_id', $sweetness->id)->where('value', 'Normal')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->assertSee('Assign')
            ->call('openVariantsModal', $product->id)
            ->assertSet('showVariantsModal', true)
            ->assertSet('managingVariantsProductId', $product->id)
            ->assertSee('Iced')
            ->assertSee('Hot')
            ->assertDontSeeHtml('modal-opt-val-'.$box->id)
            ->assertSee('Rp.')
            ->set('modal_assign_price', 24000)
            ->set('modal_assign_initial_stock', 25)
            ->set('modal_assign_stock_mode', 'shared_new')
            ->set('modalSelectedOptionIds', [(string) $iced->id, (string) $normal->id])
            ->call('assignVariantsFromModal')
            ->assertHasNoErrors()
            ->assertSet('showVariantsModal', false)
            ->assertDispatched('catalogue-updated');

        $this->assertSame(1, ProductVariant::where('product_id', $product->id)->count());

        // Assigning additional variants via VariantManager skips existing combo and keeps productFilter unlocked.
        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openAssignModal', $product->id)
            ->assertSet('showAssignModal', true)
            ->assertSet('assign_product_id', (string) $product->id)
            ->assertSee('Iced')
            ->assertSee('Hot')
            ->assertDontSeeHtml('assign-opt-val-'.$box->id)
            ->assertSee('Rp.')
            ->set('assign_price', 24000)
            ->set('assign_initial_stock', 25)
            ->set('assign_stock_mode', 'shared_new')
            ->set('assignSelectedOptionIds', [(string) $iced->id, (string) $hot->id, (string) $normal->id])
            ->call('saveAssignedVariants')
            ->assertHasNoErrors()
            ->assertSet('productFilter', '')
            ->assertDispatched('catalogue-updated');

        $this->assertSame(2, ProductVariant::where('product_id', $product->id)->count());
        $this->assertTrue(
            Product::sellable()
                ->whereHas('variants', fn ($q) => $q->where('is_active', true))
                ->where('slug', 'test-matcha-baru')
                ->exists()
        );
        $this->assertSame(25, ProductVariant::where('product_id', $product->id)->firstOrFail()->available_stock);

        // Header-click sorting toggles cleanly across ProductManager and VariantManager.
        Livewire::actingAs($admin)
            ->test(ProductManager::class)
            ->call('sortBy', 'price')
            ->assertSet('sortField', 'price')
            ->assertSet('sortDirection', 'desc')
            ->call('sortBy', 'price')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'category')
            ->assertSet('sortField', 'category')
            ->assertSet('sortDirection', 'asc');

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('sortBy', 'stock')
            ->assertSet('sortField', 'stock')
            ->assertSet('sortDirection', 'desc')
            ->call('sortBy', 'stock')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'sku')
            ->assertSet('sortField', 'sku')
            ->assertSet('sortDirection', 'asc');

        // Archiving pool-owner variant SDH-CUP-ICED directly via VariantManager hands off 50 cups to surviving sibling SDH-CUP-ICED-LESS.
        $cupIced = ProductVariant::where('sku', 'SDH-CUP-ICED')->firstOrFail();
        $cupIcedLess = ProductVariant::where('sku', 'SDH-CUP-ICED-LESS')->firstOrFail();
        $cupHot = ProductVariant::where('sku', 'SDH-CUP-HOT')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('openArchiveModal', $cupIced->id)
            ->assertSet('showArchiveModal', true)
            ->call('confirmArchive')
            ->assertSet('showArchiveModal', false);

        $cupIcedLess->refresh();
        $cupHot->refresh();
        $this->assertSoftDeleted('product_variants', ['id' => $cupIced->id]);
        $this->assertNull($cupIcedLess->stock_source_variant_id);
        $this->assertSame($cupIcedLess->id, $cupHot->stock_source_variant_id);
        $this->assertSame(50, $cupIcedLess->inventory->fresh()->quantity_on_hand);

        // Restoring SDH-CUP-ICED keeps it cleanly linked to SDH-CUP-ICED-LESS with 50 avail.
        Livewire::actingAs($admin)
            ->test(VariantManager::class)
            ->call('restore', $cupIced->id);

        $cupIced->refresh();
        $this->assertFalse($cupIced->trashed());
        $this->assertTrue($cupIced->is_active);
        $this->assertSame($cupIcedLess->id, $cupIced->stock_source_variant_id);
        $this->assertSame(50, $cupIced->available_stock);
    }
}