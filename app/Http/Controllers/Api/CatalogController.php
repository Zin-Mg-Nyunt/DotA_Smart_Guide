<?php

namespace App\Http\Controllers\Api;

use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\ItemQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Http\Controllers\Controller;
use App\Models\GameVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Version-scoped JSON lists for the search box and pickers. Public data only.
 */
class CatalogController extends Controller
{
    public function __construct(private readonly VersionCatalog $versions) {}

    public function heroes(Request $request, HeroQuery $heroes): JsonResponse
    {
        $version = $this->version($request);

        return response()->json(['data' => $version ? $heroes->list($version) : []]);
    }

    public function items(Request $request, ItemQuery $items): JsonResponse
    {
        $version = $this->version($request);

        return response()->json(['data' => $version ? $items->list($version) : []]);
    }

    private function version(Request $request): ?GameVersion
    {
        // ?version= wins when it names a known version (HLD section 5).
        $requested = $request->query('version');
        $current = (string) $request->attributes->get('game_version');

        return $this->versions->find(
            is_string($requested) && in_array($requested, $this->versions->codes(), true) ? $requested : $current,
        );
    }
}
