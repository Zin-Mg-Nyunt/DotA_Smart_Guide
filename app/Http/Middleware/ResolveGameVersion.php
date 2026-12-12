<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveGameVersion
{
    public const ATTRIBUTE = 'game_version';

    /**
     * Resolve the map version for this request: account choice, then session,
     * then default. Knowledge queries are scoped to it.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $version = $request->user()->game_version ?? $request->session()->get('game_version');

        if (! array_key_exists((string) $version, config('dota.versions'))) {
            $version = config('dota.default_version');
        }

        $request->attributes->set(self::ATTRIBUTE, $version);

        return $next($request);
    }
}
