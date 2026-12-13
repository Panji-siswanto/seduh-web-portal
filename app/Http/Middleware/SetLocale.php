<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** @var list<string> */
    public const SUPPORTED = ['en', 'id'];

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->session()->get('locale')
            ?? $request->cookie('seduh_locale')
            ?? config('app.locale', 'en');

        $locale = in_array($candidate, self::SUPPORTED, true) ? $candidate : 'en';

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
