<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate limits the Fortify forms that have no limiter option of their own
 * (login is limited by Fortify's "login" limiter).
 */
class ThrottleAuthForms
{
    private const array ROUTES = ['register.store', 'password.email', 'password.update'];

    public function __construct(private readonly ThrottleRequests $throttle) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::ROUTES as $route) {
            if ($request->routeIs($route)) {
                return $this->throttle->handle($request, $next, 5, 1, "{$route}:");
            }
        }

        return $next($request);
    }
}
