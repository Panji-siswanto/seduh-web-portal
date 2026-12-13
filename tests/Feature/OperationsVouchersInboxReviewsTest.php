<?php

namespace Tests\Feature;

use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\VoucherDiscountType;
use App\Livewire\Admin\ReviewModerationManager;
use App\Livewire\Admin\VoucherManager;
use App\Livewire\Operations\ContactInboxManager;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderVoucher;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OperationsVouchersInboxReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vouchers_and_reviews_are_admin_only_while_inbox_allows_manager_and_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        foreach ([
            '/manage/admin/vouchers' => 'Promo Vouchers',
            '/manage/admin/reviews' => 'Review Moderation',
        ] as $url => $heading) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee($heading);
            $this->actingAs($manager)->get($url)->assertForbidden();
            $this->actingAs($customer)->get($url)->assertForbidden();
        }

        $this->actingAs($manager)->get('/manage/ops/inbox')->assertOk()->assertSee('Contact Inbox');
        $this->actingAs($admin)->get('/manage/ops/inbox')->assertOk()->assertSee('Contact Inbox');
        $this->actingAs($customer)->get('/manage/ops/inbox')->assertForbidden();
    }

    public function test_admin_can_create_edit_toggle_and_delete_unused_voucher(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('openCreateModal')
            ->set('code', 'binus20')
            ->set('name', 'BINUS Midterm 20% Off')
            ->set('discount_type', VoucherDiscountType::Percentage->value)
            ->set('discount_value', '20')
            ->set('max_discount_amount', '12000')
            ->set('min_order_subtotal', '25000')
            ->set('usage_limit', '100')
            ->set('usage_limit_per_user', '2')
            ->call('save')
            ->assertHasNoErrors();

        $voucher = Voucher::where('code', 'BINUS20')->firstOrFail();
        $this->assertSame(VoucherDiscountType::Percentage, $voucher->discount_type);
        $this->assertSame(20, $voucher->discount_value);
        $this->assertSame(12000, $voucher->max_discount_amount);
        $this->assertTrue($voucher->is_active);

        Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('openEditModal', $voucher->id)
            ->set('discount_type', VoucherDiscountType::FixedAmount->value)
            ->set('discount_value', '7500')
            ->call('save')
            ->assertHasNoErrors()
            ->call('toggleActive', $voucher->id);

        $voucher->refresh();
        $this->assertSame(VoucherDiscountType::FixedAmount, $voucher->discount_type);
        $this->assertSame(7500, $voucher->discount_value);
        $this->assertNull($voucher->max_discount_amount);
        $this->assertFalse($voucher->is_active);

        Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('deleteVoucher', $voucher->id);

        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_redeemed_voucher_cannot_be_deleted_and_duplicate_code_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $voucher = Voucher::where('code', 'SEDUH10')->firstOrFail();

        // Duplicate code rejected
        Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('openCreateModal')
            ->set('code', 'seduh10')
            ->set('name', 'Duplicate Promo')
            ->set('discount_type', VoucherDiscountType::Percentage->value)
            ->set('discount_value', '10')
            ->set('min_order_subtotal', '0')
            ->call('save')
            ->assertHasErrors(['code']);

        $order = Order::create([
            'order_number' => 'SDH-2026-VCH-01',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Paid,
            'subtotal' => 40000,
            'discount_total' => 4000,
            'grand_total' => 36000,
            'placed_at' => now(),
        ]);

        OrderVoucher::create([
            'order_id' => $order->id,
            'voucher_id' => $voucher->id,
            'voucher_code' => $voucher->code,
            'discount_amount' => 4000,
        ]);

        Livewire::actingAs($admin)
            ->test(VoucherManager::class)
            ->call('deleteVoucher', $voucher->id)
            ->assertSee('Cannot delete voucher');

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    public function test_manager_can_view_and_update_contact_inbox_status_with_handler_audit(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();

        $msg = ContactMessage::create([
            'name' => 'Budi Campus',
            'email' => 'budi@binus.ac.id',
            'topic' => ContactTopic::Pickup,
            'message' => 'What time does the Anggrek booth open tomorrow?',
            'status' => ContactStatus::New,
        ]);

        Livewire::actingAs($manager)
            ->test(ContactInboxManager::class)
            ->call('viewMessage', $msg->id);

        $msg->refresh();
        $this->assertSame(ContactStatus::Read, $msg->status);
        $this->assertSame($manager->id, $msg->handled_by);
        $this->assertNotNull($msg->handled_at);

        Livewire::actingAs($manager)
            ->test(ContactInboxManager::class)
            ->call('updateStatus', $msg->id, 'replied');

        $this->assertSame(ContactStatus::Replied, $msg->fresh()->status);
    }

    public function test_admin_can_toggle_review_published_and_featured_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $variant = ProductVariant::firstOrFail();

        $order = Order::create([
            'order_number' => 'SDH-2026-9001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::Finished,
            'subtotal' => $variant->price,
            'discount_total' => 0,
            'grand_total' => $variant->price,
            'placed_at' => now(),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_label' => $variant->label,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 1,
        ]);

        $review = Review::create([
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Dissolves cleanly and tastes amazing!',
            'is_published' => false,
            'is_featured' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('toggleFeatured', $review->id);

        $review->refresh();
        $this->assertTrue($review->is_published);
        $this->assertTrue($review->is_featured);

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('togglePublished', $review->id)
            ->call('openEditModal', $review->id)
            ->assertSee('cannot be edited');

        $review->refresh();
        $this->assertFalse($review->is_published);
        $this->assertFalse($review->is_featured);

        // Staff can permanently delete spam verified reviews
        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('deleteReview', $review->id);

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_create_edit_and_delete_manual_booth_testimonials(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $product = Product::where('slug', 'seduh-latte-pouch')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('openCreateModal')
            ->set('product_id', (string) $product->id)
            ->set('reviewer_name', 'Raka Mahendra')
            ->set('reviewer_role', 'BINUS Anggrek Student')
            ->set('rating', 5)
            ->set('comment', 'Tried a cup at West Lobby — dissolved super cleanly!')
            ->set('is_published', false)
            ->set('is_featured', true)
            ->call('save')
            ->assertHasNoErrors();

        $testimonial = Review::where('reviewer_name', 'Raka Mahendra')->firstOrFail();
        $this->assertNull($testimonial->order_item_id);
        $this->assertFalse($testimonial->is_verified_purchase);
        $this->assertSame($product->id, $testimonial->product_id);
        $this->assertTrue($testimonial->is_published);
        $this->assertTrue($testimonial->is_featured);

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('openEditModal', $testimonial->id)
            ->set('rating', 4)
            ->set('comment', 'Updated West Lobby booth feedback — creamy iced latte!')
            ->call('save')
            ->assertHasNoErrors();

        $testimonial->refresh();
        $this->assertSame(4, $testimonial->rating);
        $this->assertSame('Updated West Lobby booth feedback — creamy iced latte!', $testimonial->comment);

        $this->actingAs($admin)
            ->get(route('catalogue.show', $product->slug))
            ->assertOk()
            ->assertSee('Raka Mahendra')
            ->assertSee('Booth Testimonial');

        Livewire::actingAs($admin)
            ->test(ReviewModerationManager::class)
            ->call('deleteReview', $testimonial->id);

        $this->assertDatabaseMissing('reviews', ['id' => $testimonial->id]);
    }

    public function test_backoffice_overview_shows_vouchers_and_reviews_cards_only_to_admin_and_inbox_to_both(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/manage')
            ->assertOk()
            ->assertSee('Promo Vouchers')
            ->assertSee('2 Active')
            ->assertSee('New Inquiries')
            ->assertSee('Review Queue');

        $this->actingAs($manager)
            ->get('/manage')
            ->assertOk()
            ->assertSee('New Inquiries')
            ->assertDontSee('Promo Vouchers')
            ->assertDontSee('Review Queue');
    }
}