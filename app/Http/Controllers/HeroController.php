<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\HeroPresenter;
use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\SimulatorData;
use App\Domain\Catalog\VersionCatalog;
use App\Models\GameVersion;
use App\Models\Hero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HeroController extends Controller
{
    public function __construct(
        private readonly HeroQuery $heroes,
        private readonly HeroPresenter $presenter,
        private readonly VersionCatalog $versions,
        private readonly SimulatorData $simulator,
    ) {}

    public function index(Request $request): Response
    {
        $version = $this->version($request);

        return Inertia::render('heroes/Index', [
            'heroes' => $version ? $this->heroes->list($version) : [],
        ]);
    }

    public function show(Request $request, string $code): Response
    {
        $hero = $this->heroes->findOrFail($this->version($request), $code);

        return $this->render($hero, 'overview', null);
    }

    /**
     * Registered and verified users only (route middleware and Gate).
     */
    public function builds(Request $request, string $code): Response
    {
        Gate::authorize('view-build-recommendations');

        $hero = $this->heroes->findOrFail($this->version($request), $code);

        return $this->render($hero, 'builds', $this->presenter->builds($hero));
    }

    /** @param  array<string, list<array<string, mixed>>>|null  $builds */
    private function render(Hero $hero, string $tab, ?array $builds): Response
    {
        return Inertia::render('heroes/Show', [
            'tab' => $tab,
            'hero' => $this->presenter->header($hero),
            'overview' => $this->presenter->overview($hero),
            'skills' => $this->presenter->skills($hero),
            'matchups' => $this->presenter->matchups($hero),
            'tips' => Inertia::defer(fn (): array => $this->presenter->tips($hero)),
            'communityLines' => Inertia::defer(fn (): array => $this->presenter->communityLines($hero)),
            'simulator' => $this->simulator($hero),
            // Loaded when the simulator panel opens (about 60 KB).
            'simulatorItems' => Inertia::optional(fn (): array => $this->simulator->items($hero->game_version_id)),
            ...($builds === null ? [] : ['builds' => $builds]),
        ]);
    }

    /**
     * Constants and the hero's base values; null when either is missing.
     *
     * @return array{constants: array<string, float|int>, hero: array<string, mixed>}|null
     */
    private function simulator(Hero $hero): ?array
    {
        $constants = $this->simulator->constants($hero->game_version_id);
        $base = $this->simulator->hero($hero);

        return $constants === null || $base === null ? null : ['constants' => $constants, 'hero' => $base];
    }

    private function version(Request $request): ?GameVersion
    {
        return $this->versions->find((string) $request->attributes->get('game_version'));
    }
}
