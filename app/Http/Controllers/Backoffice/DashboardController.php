<?php

namespace App\Http\Controllers\Backoffice;

use App\Enums\ContactStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Province;
use App\Models\Restock;
use App\Models\Review;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $poolInventoryQuery = Inventory::query()
            ->whereHas('productVariant', fn ($q) => $q->whereNull('stock_source_variant_id')->whereHas('product'));

        $lowStockItems = (clone $poolInventoryQuery)
            ->with(['productVariant.product', 'productVariant.optionValues'])
            ->whereRaw('quantity_on_hand <= quantity_reserved + low_stock_threshold')
            ->orderByRaw('(quantity_on_hand - quantity_reserved) ASC')
            ->limit(5)
            ->get();

        $actionableStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyForPickup->value,
            OrderStatus::Shipped->value,
        ];

        $recognizedRevenueStatuses = [
            ...$actionableStatuses,
            OrderStatus::Finished->value,
        ];

        return view('backoffice.dashboard', [
            'stats' => [
                'categories' => Category::count(),
                'products' => Product::count(),
                'archived_products' => Product::onlyTrashed()->count(),
                'variants' => ProductVariant::count(),
                'low_stock' => (clone $poolInventoryQuery)->whereRaw('quantity_on_hand <= quantity_reserved + low_stock_threshold')->count(),
                'orders' => Order::count(),
                'orders_actionable' => Order::whereIn('status', $actionableStatuses)->count(),
                'gross_revenue' => (int) Order::whereIn('status', $recognizedRevenueStatuses)->sum('grand_total'),
                'suppliers_active' => Supplier::active()->count(),
                'restocks_count' => Restock::count(),
                'active_vouchers' => Voucher::valid()->count(),
                'users' => User::count(),
                'pickup_points' => PickupPoint::where('is_active', true)->count(),
                'provinces' => Province::count(),
                'cities' => City::count(),
                'unread_inbox' => ContactMessage::where('status', ContactStatus::New)->count(),
                'unpublished_reviews' => Review::where('is_published', false)->count(),
            ],
            'lowStockItems' => $lowStockItems,
        ]);
    }
}