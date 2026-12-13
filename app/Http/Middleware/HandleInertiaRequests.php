<?php

namespace App\Http\Middleware;

use App\Domain\Catalog\VersionCatalog;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                // UI hints only: the server enforces every ability itself.
                'can' => [
                    'viewBuildRecommendations' => Gate::allows('view-build-recommendations'),
                    'useMatchMode' => Gate::allows('use-match-mode'),
                    'compareHeroes' => Gate::allows('compare-heroes'),
                    'accessAdmin' => Gate::allows('access-admin'),
                    'sendFeedback' => Gate::allows('create', Feedback::class),
                ],
            ],
            'locale' => app()->getLocale(),
            'gameVersion' => $request->attributes->get(ResolveGameVersion::ATTRIBUTE),
            'gameVersions' => app(VersionCatalog::class)->all(),
            'attributeIcons' => array_map(
                fn (string $path): string => '/'.$path,
                config('dota.attribute_icons'),
            ),
        ];
    }
}
