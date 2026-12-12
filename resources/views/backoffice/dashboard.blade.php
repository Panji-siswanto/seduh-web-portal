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
                @can('manage-inventory')
                    <a href="{{ route('manage.ops.inventory') }}"
                       class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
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

        {{-- Live Database KPI Grid --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Catalogue Products</p>
                <p class="font-serif text-4xl font-bold text-coffee-950 mt-2">{{ $stats['products'] }}</p>
                <p class="text-xs text-coffee-600 mt-1">{{ $stats['variants'] }} active SKUs configured</p>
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

        {{-- Role Capabilities Summary --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-3">
                <span class="inline-flex px-3 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold">M1 Complete</span>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Foundation Ready for M2–M4</h3>
                <p class="text-sm text-coffee-700 leading-relaxed">
                    All 30 Core ERD tables, Eloquent relationships, 8 PHP Backed Enums, Spatie RBAC permissions, Indonesian region lookup data, and split route files (`admin.php`, `manager.php`, `customer.php`) are live.
                </p>
            </div>

            <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-6 shadow-sm space-y-3">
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
