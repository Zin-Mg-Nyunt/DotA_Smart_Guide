<?php

namespace App\Http\Middleware;

use App\Domain\Catalog\VersionCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveGameVersion
{
    public const ATTRIBUTE = 'game_version';

    public function __construct(private readonly VersionCatalog $versions) {}

    /**
     * Resolve the map version for this request: account choice, then session,
     * then default. Knowledge queries are scoped to it.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $version = $request->user()->game_version ?? $request->session()->get('game_version');

        $request->attributes->set(self::ATTRIBUTE, $this->versions->resolve($version));

        return $next($request);
    }
}
