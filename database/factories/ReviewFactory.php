<?php

namespace Database\Factories;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Default state creates a manual booth testimonial (order_item_id = null).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => null,
            'product_id' => Product::factory(),
            'reviewer_name' => fake()->name(),
            'reviewer_role' => fake()->randomElement([
                'BINUS Anggrek Student',
                'BiFest West Lobby Visitor',
                'Campus Coffee Lover',
            ]),
            'rating' => fake()->numberBetween(4, 5),
            'comment' => fake()->sentence(16),
            'is_published' => true,
            'is_featured' => false,
        ];
    }

    /**
     * Attach the review to a real finished OrderItem (Verified Purchase).
     */
    public function verified(): static
    {
        return $this->state(function (array $attributes): array {
            $user = User::factory()->create();
            $variant = ProductVariant::factory()->create();

            $order = Order::create([
                'order_number' => 'SDH-FAC-'.strtoupper(Str::random(8)),
                'user_id' => $user->id,
                'fulfillment_method' => FulfillmentMethod::Pickup,
                'status' => OrderStatus::Finished,
                'subtotal' => $variant->price,
                'discount_total' => 0,
                'grand_total' => $variant->price,
                'placed_at' => now()->subDays(10),
            ]);

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_label' => $variant->label ?: $variant->sku,
                'sku' => $variant->sku,
                'unit_price' => $variant->price,
                'quantity' => 1,
            ]);

            return [
                'order_item_id' => $orderItem->id,
                'product_id' => $variant->product_id,
                'reviewer_name' => null,
                'reviewer_role' => null,
            ];
        });
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
            'is_featured' => true,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'is_featured' => false,
        ]);
    }
}
