<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\ItemPresenter;
use App\Domain\Catalog\ItemQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Models\GameVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    public function __construct(
        private readonly ItemQuery $items,
        private readonly VersionCatalog $versions,
    ) {}

    public function index(Request $request): Response
    {
        $version = $this->version($request);

        return Inertia::render('items/Index', [
            'items' => $version ? $this->items->list($version) : [],
            'shops' => $version ? $this->items->shops($version) : [],
            'categories' => array_keys(ItemQuery::CATEGORIES),
        ]);
    }

    public function show(Request $request, ItemPresenter $presenter, string $code): Response
    {
        $item = $this->items->findOrFail($this->version($request), $code);

        return Inertia::render('items/Show', ['item' => $presenter->detail($item)]);
    }

    private function version(Request $request): ?GameVersion
    {
        return $this->versions->find((string) $request->attributes->get('game_version'));
    }
}
