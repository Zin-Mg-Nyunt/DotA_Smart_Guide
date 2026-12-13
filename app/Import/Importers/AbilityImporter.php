<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use Illuminate\Support\Facades\DB;

/**
 * ability-database + labelled-ability-values + skill-explanations ->
 * abilities, and the ability lists in heroes.json -> hero_abilities.
 */
final readonly class AbilityImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $labelled = $this->labelledValues($context);
        $explanations = Records::collection(
            $context->json('skill_explanations'),
            'abilities',
            $context->layout->path('skill_explanations'),
        );

        $file = $context->layout->path('ability_database');
        $abilities = Records::collection($context->json('ability_database'), 'abilities', $file);

        $rows = [];
        foreach ($abilities as $key => $ability) {
            $code = Records::string($ability['ability_id'] ?? null) ?? (string) $key;
            $static = is_array($ability['static'] ?? null) ? $ability['static'] : null;
            $status = is_array($ability['status'] ?? null) ? $ability['status'] : [];

            $icon = $context->icons->abilityIcon($code);
            $explanation = $explanations[$code] ?? null;

            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'ability_code' => $code,
                'name' => Records::string($ability['name'] ?? null),
                'required_level' => Records::int($static['reqLevel'] ?? null),
                'max_level' => Records::int($static['levels'] ?? null),
                'description' => is_array($explanation['description'] ?? null) ? $explanation['description'] : null,
                'translation_status' => Records::string($explanation['translation_status'] ?? null),
                'static' => $static,
                'text' => is_array($ability['text'] ?? null) ? $ability['text'] : null,
                'per_level' => is_array($ability['per_level'] ?? null) ? $ability['per_level'] : null,
                'labelled_values' => $labelled[$code] ?? null,
                'status' => Records::string($status['stored_values'] ?? null),
                'status_detail' => [
                    'status' => $status,
                    'sources' => $ability['sources'] ?? null,
                    'w3a_unmapped' => $ability['w3a_unmapped'] ?? [],
                ],
                'icon_path' => $icon['path'],
                'icon_source' => $icon['source'],
            ];
        }
        unset($abilities);

        $context->count('abilities', $this->inserter->insert('abilities', $rows));
        unset($rows);

        $context->abilityIds = DB::table('abilities')
            ->where('game_version_id', $context->gameVersionId)
            ->pluck('id', 'ability_code')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $this->linkHeroes($context);
    }

    /**
     * Labelled values by ability code, from the hero and item sections of
     * labelled-ability-values and (6.83se) items-recipe-results.
     *
     * @return array<string, array<string, mixed>>
     */
    private function labelledValues(ImportContext $context): array
    {
        $file = $context->layout->path('labelled_ability_values');
        $data = $context->json('labelled_ability_values');

        $owners = [
            ...Records::collection($data, 'heroes', $file),
            ...(isset($data['items']) ? Records::collection($data, 'items', $file) : []),
        ];

        $labelled = [];
        foreach ($owners as $owner) {
            $this->collectLabelled($labelled, $owner['abilities'] ?? []);
        }

        if ($context->layout->has('items_recipe_results')) {
            $extra = $context->json('items_recipe_results');
            foreach (Records::collection($extra, 'items', $context->layout->path('items_recipe_results')) as $item) {
                $this->collectLabelled($labelled, $item['labelled_abilities'] ?? []);
            }
        }

        return $labelled;
    }

    /** @param  array<string, array<string, mixed>>  $labelled */
    private function collectLabelled(array &$labelled, mixed $abilities): void
    {
        if (! is_array($abilities)) {
            return;
        }

        foreach ($abilities as $ability) {
            $code = is_array($ability) ? Records::string($ability['ability_id'] ?? null) : null;

            if ($code !== null && ! isset($labelled[$code])) {
                $labelled[$code] = Records::without($ability, ['ability_id']);
            }
        }
    }

    private function linkHeroes(ImportContext $context): void
    {
        $file = $context->layout->path('heroes');
        $rows = [];

        foreach (Records::collection($context->json('heroes'), 'heroes', $file) as $hero) {
            $heroId = $context->heroId($hero['hero_id'] ?? null);
            if ($heroId === null) {
                continue;
            }

            foreach ((array) ($hero['abilities'] ?? []) as $ability) {
                $code = is_array($ability) ? Records::string($ability['ability_id'] ?? null) : null;
                $abilityId = $code !== null ? ($context->abilityIds[$code] ?? null) : null;
                $slot = is_array($ability) ? Records::int($ability['list_position'] ?? null) : null;

                if ($abilityId === null || $slot === null) {
                    $context->warn("hero_abilities: {$hero['hero_id']} ability ".($code ?? '?').' not found in the ability database');

                    continue;
                }

                $rows[] = [
                    'hero_id' => $heroId,
                    'ability_id' => $abilityId,
                    'slot_position' => $slot,
                    'required_level' => Records::int($ability['required_level'] ?? null),
                    'max_level' => Records::int($ability['levels'] ?? null),
                    'level_skip' => Records::int($ability['level_skip'] ?? null),
                    'behavior' => is_array($ability['behavior'] ?? null) ? $ability['behavior'] : null,
                ];
            }
        }

        $context->count('hero_abilities', $this->inserter->insert('hero_abilities', $rows));
    }
}
