<x-layouts.backoffice title="Back-Office Overview — Seduh" heading="Back-Office Overview">
    <div class="max-w-7xl mx-auto space-y-8">
        {{-- Welcome Banner --}}
        <section class="rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-8 border border-coffee-800 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="space-y-2">
                <span class="inline-flex px-3 py-1 rounded-full bg-seaweed-600 text-cream-50 text-[11px] font-bold uppercase tracking-wider">
                    {{ Auth::user()->hasRole('admin') ? 'Super-Admin Access' : 'Operations Manager Access' }}
                </span>
                <h2 class="font-serif text-3xl sm:text-4xl font-bold">
                    Welcome back, {{ Auth::user()->name }}
                </h2>
                <p class="text-sm text-cream-200/85 max-w-2xl">
                    Unified permission-gated workspace for Seduh operations, inventory tracking, and platform management. Sidebar sections automatically adapt to your Spatie role permissions.
                </p>
            </div>

            <div class="flex flex-wrap gap-3 shrink-0">
                @can('manage-suppliers-restocks')
                    <a href="{{ route('manage.ops.restocks') }}"
                       class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        Record Restock
                    </a>
                @endcan
                @can('manage-inventory')
                    <a href="{{ route('manage.ops.inventory') }}"
                       class="px-5 py-2.5 rounded-xl border border-coffee-600 bg-coffee-800 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-700 transition">
                        Open Inventory
                    </a>
                @endcan
                @can('manage-catalogue')
                    <a href="{{ route('manage.admin.catalogue') }}"
                       class="px-5 py-2.5 rounded-xl border border-coffee-600 bg-coffee-800 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-700 transition">
                        Manage Catalogue
                    </a>
                @endcan
            </div>
        </section>

        {{-- Core Live Database KPI Grid --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Catalogue Products</p>
                <p class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ $stats['products'] }}</p>
                <p class="text-xs text-coffee-600 mt-1">
                    {{ $stats['variants'] }} SKUs across {{ $stats['categories'] }} categories
                    @if ($stats['archived_products'] > 0)
                        &middot; {{ $stats['archived_products'] }} archived
                    @endif
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Low-Stock Variants</p>
                <p class="font-serif text-4xl font-bold {{ $stats['low_stock'] > 0 ? 'text-red-700' : 'text-seaweed-700' }} mt-2">{{ $stats['low_stock'] }}</p>
                <p class="text-xs text-coffee-600 mt-1">At or below restock threshold</p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Total Orders</p>
                <p class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ $stats['orders'] }}</p>
                <p class="text-xs text-coffee-600 mt-1">{{ $stats['pickup_points'] }} active BINUS pickup booths</p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Registered Users</p>
                <p class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ $stats['users'] }}</p>
                <p class="text-xs text-coffee-600 mt-1">{{ $stats['provinces'] }} provinces / {{ $stats['cities'] }} cities seeded</p>
            </div>
        </section>

        {{-- Operations Snapshot Cards (Visible to Manager & Admin) --}}
        @canany(['manage-suppliers-restocks', 'manage-orders', 'view-sales-reports'])
            <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @can('manage-suppliers-restocks')
                    <a href="{{ route('manage.ops.restocks') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Supply &amp; Restocks</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['suppliers_active'] }} Active Suppliers</p>
                            <p class="text-xs text-coffee-600 mt-0.5">{{ $stats['restocks_count'] }} restock batches logged</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('manage-orders')
                    <a href="{{ route('manage.ops.orders') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Active Fulfillment</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['orders_actionable'] }} In Progress</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Paid, processing, ready &amp; shipped</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('view-sales-reports')
                    <a href="{{ route('manage.ops.reports') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Recognized Revenue</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">Rp {{ number_format($stats['gross_revenue'], 0, ',', '.') }}</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Paid &amp; finished order totals</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan
            </section>
        @endcanany

        {{-- Operations Customer & Promo Cards (Visible to Manager & Admin) --}}
        @canany(['manage-vouchers', 'manage-contact-inbox', 'moderate-reviews'])
            <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @can('manage-vouchers')
                    <a href="{{ route('manage.ops.vouchers') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Promo Vouchers</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['active_vouchers'] }} Active</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Discount codes &amp; campus deals</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('manage-contact-inbox')
                    <a href="{{ route('manage.ops.inbox') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">New Inquiries</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['unread_inbox'] }} Unread</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Customer &amp; partnership inbox</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('moderate-reviews')
                    <a href="{{ route('manage.ops.reviews') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Review Queue</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['unpublished_reviews'] }} Pending</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Unpublished customer reviews</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan
            </section>
        @endcanany

        {{-- Admin Quick Shortcuts (Visible to Admin Only) --}}
        @canany(['manage-catalogue', 'manage-cms', 'manage-users-roles'])
            <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @can('manage-catalogue')
                    <a href="{{ route('manage.admin.catalogue') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Catalogue</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['categories'] }} Categories</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Manage products, images &amp; archive</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('manage-cms')
                    <a href="{{ route('manage.admin.cms') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Website CMS</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">Company Profile</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Homepage feeders, banners, FAQs &amp; booths</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan

                @can('manage-users-roles')
                    <a href="{{ route('manage.admin.users') }}"
                       class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm hover:border-seaweed-500 transition flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Users &amp; Roles</p>
                            <p class="font-serif text-2xl font-bold text-coffee-950 mt-1">{{ $stats['users'] }} Accounts</p>
                            <p class="text-xs text-coffee-600 mt-0.5">Manage status &amp; Spatie RBAC roles</p>
                        </div>
                        <span class="text-sm font-bold text-seaweed-700">&rarr;</span>
                    </a>
                @endcan
            </section>
        @endcanany

        {{-- Operations Low-Stock Watchlist & Active Permissions --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @can('manage-inventory')
                <div class="lg:col-span-7 rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-coffee-200 flex items-center justify-between">
                        <div>
                            <h3 class="font-serif text-2xl font-bold text-coffee-950">Low-Stock Watchlist</h3>
                            <p class="text-xs text-coffee-600">Variants currently at or below their restock threshold</p>
                        </div>
                        <a href="{{ route('manage.ops.inventory') }}" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                            Full Monitor &rarr;
                        </a>
                    </div>

                    <div class="divide-y divide-coffee-200/70 text-sm">
                        @forelse ($lowStockItems as $inv)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-bold text-coffee-950 truncate">
                                        {{ $inv->productVariant?->product?->name ?? 'Archived Product' }}
                                    </p>
                                    <p class="text-xs text-coffee-600 truncate">
                                        <span class="font-mono">{{ $inv->productVariant?->sku }}</span>
                                        &middot; {{ $inv->productVariant?->label }}
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 text-xs font-bold">
                                        {{ $inv->available }} avail / min {{ $inv->low_stock_threshold }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-sm text-seaweed-700 font-medium">
                                All variants are comfortably above their low-stock thresholds.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endcan

            <div class="lg:col-span-5 rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-3">
                <span class="inline-flex px-3 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-bold">Active Permissions</span>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Your Assigned Access</h3>
                <div class="flex flex-wrap gap-2 pt-1">
                    @forelse (Auth::user()->getAllPermissions() as $permission)
                        <span class="px-3 py-1 rounded-full bg-cream-200 border border-coffee-200 text-xs font-semibold text-coffee-900">
                            {{ $permission->name }}
                        </span>
                    @empty
                        <span class="text-sm text-coffee-600">No back-office permissions assigned.</span>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-layouts.backoffice>