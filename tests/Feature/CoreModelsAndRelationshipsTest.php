<?php

namespace Tests\Feature;

use App\Enums\BannerPlacement;
use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\SettingType;
use App\Enums\StockMovementType;
use App\Enums\VoucherDiscountType;
use App\Models\Address;
use App\Models\Banner;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Inventory;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\OrderVoucher;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Province;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\SiteSetting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreModelsAndRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_regions_addresses_and_cms_models_work_end_to_end(): void
    {
        $admin = User::factory()->create(['phone' => '081234567890', 'is_active' => true]);
        $customer = User::factory()->create();

        $province = Province::create(['name' => 'DKI Jakarta', 'external_id' => '6']);
        $city = City::create([
            'province_id' => $province->id,
            'name' => 'Jakarta Barat',
            'type' => 'kota',
            'external_id' => '151',
        ]);

        $address = Address::create([
            'user_id' => $customer->id,
            'city_id' => $city->id,
            'label' => 'Kos',
            'recipient_name' => $customer->name,
            'recipient_phone' => '081299998888',
            'street_line' => 'Jl. Kebon Jeruk Raya No. 27',
            'district' => 'Kebon Jeruk',
            'postal_code' => '11530',
            'is_default' => true,
        ]);

        $this->assertSame('Kota Jakarta Barat', $city->full_name);
        $this->assertStringContainsString('Kec. Kebon Jeruk', $address->full_address);
        $this->assertStringContainsString('DKI Jakarta', $address->full_address);
        $this->assertCount(1, $customer->addresses);

        $bannerSeeded = Banner::create([
            'title' => 'Hero Banner',
            'image_path' => 'seduh-assets/hero.jpg',
            'placement' => BannerPlacement::Hero,
            'is_active' => true,
        ]);
        $bannerUploaded = Banner::create([
            'title' => 'Promo Strip',
            'image_path' => 'banners/promo.jpg',
            'placement' => BannerPlacement::PromoStrip,
            'is_active' => true,
        ]);
        $bannerExternal = Banner::create([
            'title' => 'CDN Banner',
            'image_path' => 'https://cdn.example.com/seduh.webp',
            'placement' => BannerPlacement::CatalogueTop,
            'is_active' => true,
        ]);

        $this->assertSame(BannerPlacement::Hero, $bannerSeeded->placement);
        $this->assertStringContainsString('seduh-assets/hero.jpg', $bannerSeeded->url);
        $this->assertStringContainsString('/storage/banners/promo.jpg', $bannerUploaded->url);
        $this->assertSame('https://cdn.example.com/seduh.webp', $bannerExternal->url);
        $this->assertCount(3, Banner::visible()->get());

        $faqCat = FaqCategory::create(['name' => 'Product', 'sort_order' => 1]);
        $faq = Faq::create([
            'faq_category_id' => $faqCat->id,
            'question' => 'Is the pouch dissolvable?',
            'answer' => 'Yes, made from food-grade seaweed.',
            'is_published' => true,
        ]);
        $this->assertTrue($faq->faqCategory->is($faqCat));

        SiteSetting::create([
            'key' => 'store.is_open',
            'value' => 'true',
            'type' => SettingType::Boolean,
            'group' => 'operational',
            'updated_by' => $admin->id,
        ]);
        $this->assertTrue(SiteSetting::getValue('store.is_open'));
        $this->assertTrue(SiteSetting::find('store.is_open')->updatedBy->is($admin));

        $msg = ContactMessage::create([
            'user_id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'topic' => ContactTopic::Product,
            'message' => 'Can I order bulk?',
            'status' => ContactStatus::Replied,
            'handled_by' => $admin->id,
            'handled_at' => now(),
        ]);
        $this->assertSame(ContactTopic::Product, $msg->topic);
        $this->assertTrue($msg->user->is($customer));
        $this->assertTrue($msg->handler->is($admin));
        $this->assertArrayNotHasKey('google_token', $admin->toArray());
    }

    public function test_catalogue_soft_deletes_inventory_orders_vouchers_and_reviews(): void
    {
        $admin = User::factory()->create();
        $manager = User::factory()->create();
        $customer = User::factory()->create();

        $category = Category::create(['name' => 'Sachet Pouches', 'slug' => 'sachet-pouches']);
        $product = Product::create([
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'name' => 'Seduh Latte Pouch',
            'slug' => 'seduh-latte-pouch',
            'is_featured' => true,
            'is_active' => true,
        ]);
        $image = ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/latte.jpg',
            'is_primary' => true,
        ]);
        $this->assertStringContainsString('/storage/products/latte.jpg', $image->url);

        $serving = OptionType::create(['name' => 'Serving']);
        $iced = OptionValue::create(['option_type_id' => $serving->id, 'value' => 'Iced']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SDH-LATTE-ICED',
            'price' => 27000,
            'weight_grams' => 150,
            'is_active' => true,
        ]);
        $variant->optionValues()->attach($iced->id);
        $this->assertSame('Iced', $variant->fresh('optionValues')->label);

        $inventory = Inventory::create([
            'product_variant_id' => $variant->id,
            'quantity_on_hand' => 25,
            'quantity_reserved' => 5,
            'low_stock_threshold' => 10,
        ]);
        $this->assertSame(20, $inventory->available);
        $this->assertFalse($inventory->isLowStock());

        $supplier = Supplier::create(['name' => 'PT Rumput Laut Nusantara']);
        $restock = Restock::create([
            'supplier_id' => $supplier->id,
            'received_by' => $manager->id,
            'reference_no' => 'RST-20261206-001',
            'received_at' => now(),
        ]);
        $restockItem = RestockItem::create([
            'restock_id' => $restock->id,
            'product_variant_id' => $variant->id,
            'quantity' => 25,
            'unit_cost' => 12000,
        ]);

        $cart = Cart::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->assertCount(1, $customer->cart->items);

        $pickup = PickupPoint::create(['name' => 'BINUS Kemanggisan Booth']);
        $voucher1 = Voucher::create([
            'code' => 'SEDUH10',
            'name' => 'Launch 10%',
            'discount_type' => VoucherDiscountType::Percentage,
            'discount_value' => 10,
        ]);
        $voucher2 = Voucher::create([
            'code' => 'FREESHIP5K',
            'name' => 'Stackable 5K',
            'discount_type' => VoucherDiscountType::FixedAmount,
            'discount_value' => 5000,
        ]);

        $order = Order::create([
            'order_number' => 'SDH-20261206-0001',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'pickup_point_id' => $pickup->id,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 54000,
            'discount_total' => 10400,
            'grand_total' => 58600,
            'placed_at' => now()->subMinutes(40),
            'expires_at' => now()->subMinutes(10),
        ]);
        $this->assertTrue($order->isExpired());
        $this->assertSame(FulfillmentMethod::Delivery, $order->fulfillment_method);

        // Stack 2 vouchers to verify 1:N stack-ready schema
        OrderVoucher::create([
            'order_id' => $order->id,
            'voucher_id' => $voucher1->id,
            'voucher_code' => $voucher1->code,
            'discount_amount' => 5400,
        ]);
        OrderVoucher::create([
            'order_id' => $order->id,
            'voucher_id' => $voucher2->id,
            'voucher_code' => $voucher2->code,
            'discount_amount' => 5000,
        ]);
        $this->assertCount(2, $order->orderVouchers);
        $this->assertCount(2, $order->vouchers);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_label' => 'Iced',
            'sku' => $variant->sku,
            'unit_price' => 27000,
            'unit_cost' => 12000,
            'quantity' => 2,
        ]);
        $this->assertSame(54000, $orderItem->line_total);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => OrderStatus::PendingPayment,
            'changed_by' => $customer->id,
        ]);
        $this->assertCount(1, $order->statusHistories);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'jne',
            'service' => 'REG',
            'shipping_cost' => 15000,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081299998888',
            'full_address' => 'Jl. Kebon Jeruk Raya No. 27, Jakarta Barat',
        ]);
        $this->assertTrue($order->shipment->is($shipment));

        $review = Review::create([
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Great seaweed latte!',
            'is_published' => true,
            'is_featured' => true,
        ]);
        $this->assertTrue($orderItem->review->is($review));
        $this->assertCount(1, Review::featured()->get());

        $movement = StockMovement::create([
            'product_variant_id' => $variant->id,
            'type' => StockMovementType::RestockIn,
            'quantity_change' => 25,
            'restock_item_id' => $restockItem->id,
            'performed_by' => $manager->id,
        ]);
        $this->assertSame(StockMovementType::RestockIn, $movement->type);

        // Archive-only soft-delete verification: hidden from sellable(), still readable via order history!
        $variant->delete();
        $product->delete();
        $this->assertCount(0, Product::sellable()->get());
        $this->assertCount(0, ProductVariant::sellable()->get());
        $this->assertSame('SDH-LATTE-ICED', $orderItem->fresh()->productVariant->sku);
        $this->assertSame('Seduh Latte Pouch', $orderItem->fresh()->productVariant->product->name);
    }
}