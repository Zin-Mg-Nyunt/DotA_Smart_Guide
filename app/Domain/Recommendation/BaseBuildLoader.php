<?php

namespace App\Domain\Recommendation;

/**
 * Step 0: the hero's phase-complete base build (complete-builds.json).
 */
final class BaseBuildLoader
{
    /** @return array<string, list<array<string, mixed>>> phase => items */
    public function load(EngineData $data, EngineRules $rules, string $hero): array
    {
        $build = [];

        foreach ($rules->phaseOrder() as $phase) {
            $build[$phase] = array_map(
                fn (array $item): array => [...$item, 'changed' => false],
                $data->builds[$hero][$phase] ?? [],
            );
        }

        return $build;
    }
}
