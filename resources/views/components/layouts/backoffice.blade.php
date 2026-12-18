@props(['title' => 'Back-Office — Seduh', 'heading' => 'Operations Overview'])

@php
    $navBadges = app(\App\Services\BackofficeBadgeService::class)->countsFor(Auth::user());
    $formatBadge = static fn (int $count): string => $count > 99 ? '99+' : (string) $count;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-theme-init />

        <title>{{ $title }}</title>
        <x-seo-meta :title="$title" :noindex="true" />

        {{-- Typography --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        {{-- Assets & Livewire --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body x-data="{ sidebarOpen: false }" class="min-h-screen bg-cream-100 dark:bg-espresso-950 text-coffee-950 dark:text-cream-50 font-sans antialiased">
        <div class="min-h-screen flex">
            {{-- Mobile Sidebar Backdrop --}}
            <div x-show="sidebarOpen"
                 x-cloak
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-coffee-950/60 backdrop-blur-sm lg:hidden"></div>

            {{-- Unified Permission-Gated Sidebar --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="fixed inset-y-0 left-0 z-50 w-72 bg-coffee-950 text-cream-100 border-r border-coffee-800 flex flex-col transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto">
                {{-- Brand Header --}}
                <div class="h-20 px-6 flex items-center justify-between border-b border-coffee-800 shrink-0">
                    <a href="{{ route('manage.dashboard') }}" class="flex items-center gap-3">
                        <x-application-logo class="h-10 w-10" />
                        <div class="leading-tight">
                            <span class="block font-serif text-2xl font-bold tracking-wide text-cream-50">SEDUH</span>
                            <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-seaweed-200">{{ __('seduh.backoffice.brand_subtitle') }}</span>
                        </div>
                    </a>

                    <button type="button"
                            @click="sidebarOpen = false"
                            class="lg:hidden p-1.5 rounded-lg text-cream-200 hover:bg-coffee-800"
                            aria-label="Close sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Navigation Groups --}}
                <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-6 text-sm">
                    {{-- Overview --}}
                    <div class="space-y-1">
                        <a href="{{ route('manage.dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition {{ request()->routeIs('manage.dashboard', 'dashboard') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/>
                            </svg>
                            <span>{{ __('seduh.backoffice.overview') }}</span>
                        </a>
                    </div>

                    {{-- Operations (Shared by Admin & Manager) --}}
                    @canany(['manage-inventory', 'manage-suppliers-restocks', 'manage-orders', 'manage-shipments', 'view-sales-reports', 'manage-contact-inbox'])
                        <div class="space-y-1">
                            <p class="px-3.5 text-[10px] font-bold uppercase tracking-[0.2em] text-coffee-400">
                                {{ __('seduh.backoffice.operations') }}
                            </p>

                            @can('manage-inventory')
                                <a href="{{ route('manage.ops.inventory') }}"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.inventory') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.inventory') }}</span>
                                    @if ($navBadges['inventory'] > 0)
                                        <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-bold leading-none {{ request()->routeIs('manage.ops.inventory') ? 'bg-cream-50/20 text-cream-50' : 'bg-amber-500 text-coffee-950' }}">
                                            {{ $formatBadge($navBadges['inventory']) }}
                                        </span>
                                    @endif
                                </a>
                            @endcan

                            @can('manage-suppliers-restocks')
                                <a href="{{ route('manage.ops.restocks') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.restocks') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.restocks') }}</span>
                                </a>
                            @endcan

                            @can('manage-orders')
                                <a href="{{ route('manage.ops.orders') }}"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.orders') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.order_queue') }}</span>
                                    @if ($navBadges['orders'] > 0)
                                        <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-bold leading-none {{ request()->routeIs('manage.ops.orders') ? 'bg-cream-50/20 text-cream-50' : 'bg-seaweed-500 text-cream-50' }}">
                                            {{ $formatBadge($navBadges['orders']) }}
                                        </span>
                                    @endif
                                </a>
                            @endcan

                            @can('manage-shipments')
                                <a href="{{ route('manage.ops.shipments') }}"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.shipments') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.shipments') }}</span>
                                    @if ($navBadges['shipments'] > 0)
                                        <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-bold leading-none {{ request()->routeIs('manage.ops.shipments') ? 'bg-cream-50/20 text-cream-50' : 'bg-seaweed-500 text-cream-50' }}">
                                            {{ $formatBadge($navBadges['shipments']) }}
                                        </span>
                                    @endif
                                </a>
                            @endcan

                            @can('view-sales-reports')
                                <a href="{{ route('manage.ops.reports') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.reports') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.reports') }}</span>
                                </a>
                            @endcan

                            @can('manage-contact-inbox')
                                <a href="{{ route('manage.ops.inbox') }}"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.ops.inbox') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.inbox') }}</span>
                                    @if ($navBadges['inbox'] > 0)
                                        <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-bold leading-none {{ request()->routeIs('manage.ops.inbox') ? 'bg-cream-50/20 text-cream-50' : 'bg-amber-500 text-coffee-950' }}">
                                            {{ $formatBadge($navBadges['inbox']) }}
                                        </span>
                                    @endif
                                </a>
                            @endcan
                        </div>
                    @endcanany

                    {{-- Administration (Admin Super-Admin Exclusive) --}}
                    @canany(['manage-catalogue', 'manage-cms', 'manage-vouchers', 'moderate-reviews', 'manage-users-roles'])
                        <div class="space-y-1">
                            <p class="px-3.5 text-[10px] font-bold uppercase tracking-[0.2em] text-coffee-400">
                                {{ __('seduh.backoffice.administration') }}
                            </p>

                            @can('manage-catalogue')
                                <a href="{{ route('manage.admin.catalogue') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.admin.catalogue') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.catalogue_admin') }}</span>
                                </a>
                            @endcan

                            @can('manage-cms')
                                <a href="{{ route('manage.admin.cms') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.admin.cms') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.cms') }}</span>
                                </a>
                            @endcan

                            @can('manage-vouchers')
                                <a href="{{ route('manage.admin.vouchers') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.admin.vouchers') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.vouchers') }}</span>
                                </a>
                            @endcan

                            @can('moderate-reviews')
                                <a href="{{ route('manage.admin.reviews') }}"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.admin.reviews') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.reviews') }}</span>
                                    @if ($navBadges['reviews'] > 0)
                                        <span class="ml-auto min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-bold leading-none {{ request()->routeIs('manage.admin.reviews') ? 'bg-cream-50/20 text-cream-50' : 'bg-amber-500 text-coffee-950' }}">
                                            {{ $formatBadge($navBadges['reviews']) }}
                                        </span>
                                    @endif
                                </a>
                            @endcan

                            @can('manage-users-roles')
                                <a href="{{ route('manage.admin.users') }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('manage.admin.users') ? 'bg-seaweed-600 text-cream-50 shadow-sm' : 'text-cream-200 hover:bg-coffee-900 hover:text-cream-50' }}">
                                    <span>{{ __('seduh.backoffice.users') }}</span>
                                </a>
                            @endcan
                        </div>
                    @endcanany
                </nav>

                {{-- Signed-In Staff Card --}}
                <div class="p-4 border-t border-coffee-800 space-y-3 shrink-0">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-cream-50 truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-coffee-300 truncate">{{ Auth::user()->email }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0 {{ Auth::user()->hasRole('admin') ? 'bg-seaweed-600 text-cream-50' : 'bg-coffee-700 text-cream-100' }}">
                            {{ Auth::user()->hasRole('admin') ? 'Admin' : 'Manager' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('home') }}"
                           class="text-center px-3 py-2 rounded-xl bg-coffee-900 border border-coffee-700 text-xs font-semibold text-cream-100 hover:bg-coffee-800 transition">
                            {{ __('seduh.backoffice.storefront') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full px-3 py-2 rounded-xl bg-coffee-900 border border-coffee-700 text-xs font-semibold text-red-300 hover:bg-coffee-800 transition">
                                {{ __('seduh.nav.log_out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main Content Column --}}
            <div class="flex-1 flex flex-col min-w-0">
                <x-academic-notice />
                {{-- Top Bar --}}
                <header class="h-20 bg-cream-50 border-b border-coffee-200 px-4 sm:px-8 flex items-center justify-between gap-4 sticky top-0 z-30">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button"
                                @click="sidebarOpen = true"
                                class="lg:hidden p-2 rounded-xl border border-coffee-200 bg-cream-100 text-coffee-900 hover:bg-cream-200"
                                aria-label="Open sidebar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-700">{{ __('seduh.backoffice.workspace') }}</p>
                            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-coffee-950 truncate">{{ $heading }}</h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        {{-- Temporarily hidden Dark/Light toggle (see Obsidian: Tools/Theme, Errors & SEO.md)
                        <x-theme-switcher size="xs" />
                        --}}
                        <x-locale-switcher size="xs" />
                        <a href="{{ route('catalogue') }}"
                           class="hidden sm:inline-flex px-4 py-2 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            {{ __('seduh.backoffice.view_catalogue') }}
                        </a>
                        <a href="{{ route('profile.edit') }}"
                           class="px-4 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ __('seduh.nav.profile') }}
                        </a>
                    </div>
                </header>

                {{-- Page Body --}}
                <main class="flex-1 p-4 sm:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
