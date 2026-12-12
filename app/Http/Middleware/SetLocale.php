<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the visitor's language: account choice, then session, then default.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()->locale ?? $request->session()->get('locale');

        if (! in_array($locale, config('dota.locales'), true)) {
            $locale = config('dota.default_locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
