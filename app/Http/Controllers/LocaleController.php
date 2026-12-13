<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);

        return redirect()
            ->back(fallback: route('home'))
            ->withCookie(cookie('seduh_locale', $locale, 60 * 24 * 365));
    }
}
