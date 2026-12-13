<?php

namespace App\Domain\Recommendation;

use App\Models\GameVersion;
use InvalidArgumentException;

/**
 * In-game build recommendation (HLD 8.1), a port of the reference engine
 * docs/reference/ingame_engine.py. Numbers come from engine_configs.
 */
final readonly class RecommendationEngine
{
    public function __construct(
        private EngineDataLoader $loader,
        private BaseBuildLoader $baseBuild,
        private ThreatProfiler $threats,
        private AnswerItemPicker $answers,
        private PhasePlacer $placer,
    ) {}

    /**
     * @param  list<string>  $allies  hero codes, 0-4
     * @param  list<string>  $enemies  hero codes, 1-5
     */
    public function recommend(GameVersion $version, string $me, array $allies, array $enemies): Recommendation
    {
        $rules = EngineRules::load();
        $data = $this->loader->load($version, $rules);

        foreach ([$me, ...$allies, ...$enemies] as $hero) {
            if (! $data->hasHero($hero)) {
                throw new InvalidArgumentException("Unknown hero {$hero} for {$version->code}.");
            }
        }

        $threats = $this->threats->profile($data, $rules, $me, $enemies);
        $picked = $this->answers->pick($data, $rules, $me, $allies, $threats);
        $placed = $this->placer->place($rules, $this->baseBuild->load($data, $rules, $me), $picked['adds']);

        $complete = true;
        foreach ($rules->phaseOrder() as $phase) {
            $complete = $complete && count($placed['build'][$phase]) >= $rules->target($phase);
        }

        return new Recommendation(
            version: $data->version,
            me: ['hero_id' => $me, 'name' => $data->heroName($me), 'role' => $data->role($me), 'group' => $data->group($me)],
            allies: array_map(fn (string $hero): string => $data->heroName($hero), $allies),
            enemies: array_map(fn (string $hero): string => $data->heroName($hero), $enemies),
            threats: $threats,
            build: $placed['build'],
            dropped: $placed['dropped'],
            teamNotes: $picked['team_notes'],
            complete: $complete,
        );
    }
}
