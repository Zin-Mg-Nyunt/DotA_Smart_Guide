<?php

namespace App\Domain\Catalog;

use App\Models\Hero;
use App\Models\Item;

/**
 * Shapes one item for the detail page.
 */
final readonly class ItemPresenter
{
    public function __construct(private RecipeTreeBuilder $recipes) {}

    /** @return array<string, mixed> */
    public function detail(Item $item): array
    {
        $explanation = $item->explanation ?? [];
        $effects = $item->stats['value'] ?? [];

        return [
            'code' => $item->item_code,
            'name' => $item->name,
            'cost' => $item->cost,
            'icon' => $item->iconUrl(),
            'conflicted' => $item->existence_status === 'CONFLICTED',
            'status' => $explanation['knowledge_status'] ?? null,
            'summary' => $explanation['summary'] ?? null,
            'purposes' => $this->bilingual($explanation['what_it_is_for'] ?? []),
            'effects' => $this->bilingual($explanation['effects'] ?? []),
            'goodAgainst' => $this->bilingual($explanation['good_against'] ?? []),
            'timing' => isset($explanation['timing']) ? $this->bilingual([$explanation['timing']])[0] : null,
            'tooltip' => GameText::clean($item->tooltip_en),
            'bonuses' => $this->bonuses($effects['stat_bonuses'] ?? []),
            'actives' => array_values(array_map(fn (array $ability): array => [
                'name' => GameText::clean($ability['name'] ?? null),
                'cooldown' => $ability['cooldown_s'] ?? null,
                'duration' => $ability['duration_s'] ?? null,
            ], $effects['abilities'] ?? [])),
            'rules' => array_values(array_filter(array_map(
                fn (mixed $rule): ?string => GameText::clean(is_array($rule) ? ($rule['text'] ?? null) : $rule),
                $effects['stated_rules'] ?? [],
            ))),
            'heroes' => $this->suitableHeroes($item),
            'recipeTree' => $this->recipes->build($item),
            'buildsInto' => $this->recipes->buildsInto($item),
        ];
    }

    /**
     * @param  array<string, int|float>  $bonuses
     * @return list<array{stat: string, value: int|float}>
     */
    private function bonuses(array $bonuses): array
    {
        return array_map(
            fn (string $stat): array => ['stat' => $stat, 'value' => $bonuses[$stat]],
            array_keys($bonuses),
        );
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $entries
     * @return list<array{en: string, my: string|null}>
     */
    private function bilingual(array $entries): array
    {
        return array_values(array_map(fn (array $entry): array => [
            'en' => (string) ($entry['en'] ?? ''),
            'my' => $entry['my'] ?? null,
        ], $entries));
    }

    /** @return list<array{code: string, name: string, attribute: string, icon: string|null}> */
    private function suitableHeroes(Item $item): array
    {
        $codes = array_column($item->explanation['suitable_heroes']['heroes'] ?? [], 'hero_id');

        return array_values(Hero::query()
            ->forVersion($item->game_version_id)
            ->whereIn('hero_code', $codes)
            ->orderBy('name')
            ->limit(12)
            ->get(['hero_code', 'name', 'primary_attribute', 'icon_path'])
            ->map(fn (Hero $hero): array => [
                'code' => $hero->hero_code,
                'name' => $hero->name,
                'attribute' => $hero->primary_attribute,
                'icon' => $hero->iconUrl(),
            ])
            ->all());
    }
}
