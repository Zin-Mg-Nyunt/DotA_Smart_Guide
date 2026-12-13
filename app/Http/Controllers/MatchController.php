<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\HeroPresenter;
use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Domain\Recommendation\LineupRules;
use App\Domain\Recommendation\Recommendation;
use App\Domain\Recommendation\RecommendationEngine;
use App\Domain\Recommendation\RecommendationPresenter;
use App\Http\Requests\RecommendMatchRequest;
use App\Models\GameVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Match mode (registered and verified users only). The lineup lives in the
 * URL, so a result can be shared: GET /match?me=&a=&e=.
 */
class MatchController extends Controller
{
    public function __construct(
        private readonly VersionCatalog $versions,
        private readonly HeroQuery $heroes,
        private readonly RecommendationEngine $engine,
        private readonly RecommendationPresenter $presenter,
    ) {}

    public function show(Request $request): Response
    {
        Gate::authorize('use-match-mode');

        $version = $this->versions->find((string) $request->attributes->get('game_version'));
        $heroes = $version ? $this->heroes->list($version) : [];
        $lineup = [
            'me' => $this->codes($request, 'me')[0] ?? null,
            'allies' => $this->codes($request, 'a'),
            'enemies' => $this->codes($request, 'e'),
        ];

        $asked = $request->hasAny(['me', 'a', 'e']);
        $valid = $asked && $version !== null && $this->isValid($lineup, array_column($heroes, 'code'));

        return Inertia::render('match/Index', [
            'heroes' => $heroes,
            'lineup' => $lineup,
            'invalidLineup' => $asked && ! $valid,
            ...($valid ? $this->result($version, (string) $lineup['me'], $lineup['allies'], $lineup['enemies']) : ['result' => null]),
        ]);
    }

    public function recommend(RecommendMatchRequest $request): RedirectResponse
    {
        $lineup = $request->validated();

        return to_route('match.show', array_filter([
            'me' => $lineup['me'],
            'a' => implode(',', $lineup['allies']),
            'e' => implode(',', $lineup['enemies']),
        ]));
    }

    /** @return list<string> comma separated hero codes of a query parameter */
    private function codes(Request $request, string $key): array
    {
        $value = $request->query($key);

        return is_string($value) ? array_values(array_filter(explode(',', $value))) : [];
    }

    /**
     * @param  array{me: string|null, allies: list<string>, enemies: list<string>}  $lineup
     * @param  list<string>  $heroCodes
     */
    private function isValid(array $lineup, array $heroCodes): bool
    {
        $validator = Validator::make($lineup, LineupRules::rules($heroCodes));
        $validator->after(LineupRules::rejectDuplicates(...));

        return $validator->passes();
    }

    /**
     * The match can never show an empty build: if the engine fails, the base
     * phase build of my hero is shown with a notice (HLD 10.4).
     *
     * @param  list<string>  $allies
     * @param  list<string>  $enemies
     * @return array<string, mixed>
     */
    private function result(GameVersion $version, string $me, array $allies, array $enemies): array
    {
        try {
            $recommendation = $this->engine->recommend($version, $me, $allies, $enemies);
        } catch (Throwable $exception) {
            report($exception);

            return [
                'result' => null,
                'fallbackBuild' => app(HeroPresenter::class)->builds($this->heroes->findOrFail($version, $me)),
            ];
        }

        return [
            'result' => $this->presenter->present($version, $recommendation),
            // Loaded when the first recipe is opened.
            'recipes' => Inertia::optional(fn (): array => $this->recipes($version, $recommendation)),
        ];
    }

    /** @return array<string, mixed> */
    private function recipes(GameVersion $version, Recommendation $recommendation): array
    {
        return $this->presenter->recipes($version, $recommendation);
    }
}
