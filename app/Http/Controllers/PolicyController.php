<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PolicyController extends Controller
{
    public function terms(): View
    {
        return $this->renderPolicy('terms');
    }

    public function privacy(): View
    {
        return $this->renderPolicy('privacy');
    }

    public function refund(): View
    {
        return $this->renderPolicy('refund');
    }

    private function renderPolicy(string $policyKey): View
    {
        $hasSettings = Schema::hasTable('site_settings');
        $storeName = $hasSettings ? (string) SiteSetting::getValue('store.name', 'Seduh') : 'Seduh';
        $storeLocation = $hasSettings
            ? (string) SiteSetting::getLocalizedValue('store.location', 'BINUS University — Kemanggisan, Jakarta')
            : 'BINUS University — Kemanggisan, Jakarta';
        $contactEmail = $hasSettings ? (string) SiteSetting::getValue('store.contact_email', 'hello@seduh.test') : 'hello@seduh.test';
        $whatsapp = $hasSettings ? trim((string) SiteSetting::getValue('store.whatsapp', '')) : '';

        return view('policies.show', [
            'policyKey' => $policyKey,
            'pageTitle' => __("seduh.policies.{$policyKey}.page_title"),
            'metaDescription' => __("seduh.policies.{$policyKey}.meta_description"),
            'storeName' => $storeName,
            'storeLocation' => $storeLocation,
            'contactEmail' => $contactEmail,
            'whatsapp' => $whatsapp,
            'origin' => (array) config('shipping.origin', []),
        ]);
    }
}
