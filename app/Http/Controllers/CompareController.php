<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\HeroPresenter;
use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Domain\Matchups\MatchupService;
use App\Models\GameVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hero vs hero compare (registered and verified users only): /compare?a=&b=.
 */
class CompareController extends Controller
{
    public function __construct(
        private readonly VersionCatalog $versions,
        private readonly HeroQuery $heroes,
        private readonly HeroPresenter $presenter,
        private readonly MatchupService $matchups,
    ) {}

    public function show(Request $request): Response
    {
        Gate::authorize('compare-heroes');

        $version = $this->versions->find((string) $request->attributes->get('game_version'));
        $heroes = $version ? $this->heroes->list($version) : [];
        $codes = array_column($heroes, 'code');

        // Unknown codes (hand-edited URL, or another map version) are dropped.
        $pick = fn (string $key): ?string => in_array($request->query($key), $codes, true) ? (string) $request->query($key) : null;
        $selection = ['a' => $pick('a'), 'b' => $pick('b')];
        // One hero picked so far is normal; a dropped or repeated pick is not.
        $invalid = ($request->has('a') && $selection['a'] === null)
            || ($request->has('b') && $selection['b'] === null)
            || ($selection['a'] !== null && $selection['a'] === $selection['b']);

        return Inertia::render('compare/Index', [
            'heroes' => $heroes,
            'selection' => $selection,
            'invalidSelection' => $invalid,
            'result' => ! $invalid && $version && $selection['a'] && $selection['b']
                ? $this->result($version, $selection['a'], $selection['b'])
                : null,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function result(GameVersion $version, string $a, string $b): ?array
    {
        $first = $this->heroes->findOrFail($version, $a);
        $second = $this->heroes->findOrFail($version, $b);
        $matchup = $this->matchups->compare($first, $second);

        return $matchup === null ? null : [
            'a' => $this->presenter->header($first),
            'b' => $this->presenter->header($second),
            ...$matchup,
        ];
    }
}
