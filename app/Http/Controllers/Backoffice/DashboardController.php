<?php

namespace App\Http\Controllers\Backoffice;

use App\Enums\ContactStatus;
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
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const SECTIONS = [
        'cms' => [
            'title' => 'Website CMS',
            'group' => 'Administration',
            'milestone' => 'M2',
            'description' => 'Manage homepage banners, FAQ categories, FAQs, BINUS campus pickup points, and site settings.',
        ],
        'users' => [
            'title' => 'Users & Roles',
            'group' => 'Administration',
            'milestone' => 'M2',
            'description' => 'Manage account active status (is_active) and assign Spatie RBAC roles.',
        ],
        'inventory' => [
            'title' => 'Inventory & Stock',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Monitor on-hand, 30-minute reserved, available stock, low-stock alerts, and stock ledger movements.',
        ],
        'restocks' => [
            'title' => 'Suppliers & Restocks',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Manage raw-material suppliers and record incoming restock batches transactionally.',
        ],
        'orders' => [
            'title' => 'Order Queue',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Track paid orders, update fulfillment status histories, and coordinate campus pickup readiness.',
        ],
        'shipments' => [
            'title' => 'Shipments',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Assign courier tracking numbers (resi) and monitor delivery milestones.',
        ],
        'reports' => [
            'title' => 'Sales Reports',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Analyze revenue, cost-of-goods margin, and top-selling Seduh variants.',
        ],
        'vouchers' => [
            'title' => 'Promo Vouchers',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Configure percentage and fixed-amount discount codes, minimum subtotals, usage limits, and promo windows.',
        ],
        'inbox' => [
            'title' => 'Contact Inbox',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Review, triage, and reply to incoming customer and campus partnership inquiries.',
        ],
        'reviews' => [
            'title' => 'Review Moderation',
            'group' => 'Operations',
            'milestone' => 'M3',
            'description' => 'Publish or feature verified customer reviews on the Seduh storefront.',
        ],
    ];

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

        return view('backoffice.dashboard', [
            'stats' => [
                'categories' => Category::count(),
                'products' => Product::count(),
                'archived_products' => Product::onlyTrashed()->count(),
                'variants' => ProductVariant::count(),
                'low_stock' => (clone $poolInventoryQuery)->whereRaw('quantity_on_hand <= quantity_reserved + low_stock_threshold')->count(),
                'orders' => Order::count(),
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

    public function section(string $section): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return view('backoffice.placeholder', [
            'sectionKey' => $section,
            'meta' => self::SECTIONS[$section],
        ]);
    }
}