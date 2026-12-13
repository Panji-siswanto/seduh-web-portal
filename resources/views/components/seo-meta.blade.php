@props([
    'title' => 'Seduh — Dissolvable Seaweed Coffee Milk',
    'description' => null,
    'image' => null,
    'type' => 'website',
    'canonical' => null,
    'noindex' => false,
])

@php
    $storeName = 'Seduh';
    $dbDescription = '';
    $dbFooterDescription = '';
    $dbOgImage = 'seduh-assets/seduh-cup-balcony.jpg';

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $storeName = (string) \App\Models\SiteSetting::getValue('store.name', 'Seduh');
            $dbDescription = (string) \App\Models\SiteSetting::getLocalizedValue('seo.meta_description', '');
            $dbFooterDescription = (string) \App\Models\SiteSetting::getLocalizedValue('store.footer_description', '');
            $dbOgImage = (string) \App\Models\SiteSetting::getValue('seo.og_image', 'seduh-assets/seduh-cup-balcony.jpg');
        }
    } catch (\Throwable) {
        // Database may be unavailable during early error rendering; use language-pack defaults cleanly.
    }

    $resolvedDescription = trim((string) ($description ?: $dbDescription ?: $dbFooterDescription ?: __('seduh.seo.default_description')));
    $resolvedDescription = \Illuminate\Support\Str::limit(strip_tags($resolvedDescription), 160);

    $rawImage = trim((string) ($image ?: $dbOgImage ?: 'seduh-assets/seduh-cup-balcony.jpg'));
    $resolvedImage = \Illuminate\Support\Str::startsWith($rawImage, ['http://', 'https://'])
        ? $rawImage
        : asset(ltrim($rawImage, '/'));

    $resolvedCanonical = $canonical ?: url()->current();
    $ogLocale = app()->getLocale() === 'id' ? 'id_ID' : 'en_US';
@endphp

<meta name="description" content="{{ $resolvedDescription }}">
<meta name="theme-color" content="#26130B">
@if ($noindex)
    <meta name="robots" content="noindex, nofollow">
@else
    <link rel="canonical" href="{{ $resolvedCanonical }}">
@endif

{{-- OpenGraph & Twitter Cards --}}
<meta property="og:site_name" content="{{ $storeName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $resolvedDescription }}">
<meta property="og:url" content="{{ $resolvedCanonical }}">
<meta property="og:image" content="{{ $resolvedImage }}">
<meta property="og:locale" content="{{ $ogLocale }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $resolvedDescription }}">
<meta name="twitter:image" content="{{ $resolvedImage }}">

{{-- Favicons --}}
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<link rel="icon" type="image/jpeg" href="{{ asset('seduh-assets/seduh-logo.jpg') }}">
<link rel="apple-touch-icon" href="{{ asset('seduh-assets/seduh-logo.jpg') }}">
