<?php

namespace App\Domain\Recommendation;

use App\Domain\Catalog\RecipeTreeBuilder;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use Illuminate\Support\Collection;

/**
 * Shapes the engine output for the Match page: adds icons and links, and
 * turns every reason into a bilingual field.
 *
 * @phpstan-type ViewItem array{code: string, name: string, cost: int|null, icon: string|null, listed: bool, source: string, status: string|null, reason: array{en: string, my: string|null}|null, changed: bool, confidence: string|null, threats: list<string>, movedFrom: string|null, overflow: bool, refilled: bool}
 */
final readonly class RecommendationPresenter
{
    public function __construct(private RecipeTreeBuilder $recipes) {}

    /** @return array<string, mixed> */
    public function present(GameVersion $version, Recommendation $result): array
    {
        $items = $this->items($version, $this->itemCodes($result));
        $heroes = $this->heroes($version, $result);

        return [
            'me' => ['role' => $result->me['role'], 'group' => $result->me['group']],
            'threats' => array_map(fn (array $threat): array => [
                'threat' => $threat['threat'],
                'weight' => $threat['weight'],
                'status' => $threat['rule_status'],
                'enemies' => array_map(fn (array $enemy): array => [
                    'code' => $enemy['hero_id'],
                    'name' => $enemy['name'],
                    'icon' => $heroes->get($enemy['hero_id'])?->iconUrl(),
                    'detail' => $enemy['detail'],
                    'matchup' => $enemy['matchup_vs_me'],
                ], $threat['enemies']),
            ], $result->threats),
            'build' => array_map(
                fn (array $phase): array => array_map(fn (array $item): array => $this->item($item, $items), $phase),
                $result->build,
            ),
            'dropped' => array_map(fn (array $drop): array => [
                'from' => $drop['from'],
                'replacedBy' => $drop['replaced_by'],
                'item' => $this->item($drop['item'], $items),
            ], $result->dropped),
            'teamNotes' => $result->teamNotes,
        ];
    }

    /**
     * Recipe trees of every recommended item.
     *
     * @return array<string, mixed> item code => tree
     */
    public function recipes(GameVersion $version, Recommendation $result): array
    {
        return $this->recipes->buildMany($version->id, $this->items($version, $this->itemCodes($result)));
    }

    /** @return list<string> */
    private function itemCodes(Recommendation $result): array
    {
        $codes = [];

        foreach ($result->build as $phase) {
            array_push($codes, ...array_column($phase, 'item_id'));
        }

        foreach ($result->dropped as $drop) {
            $codes[] = $drop['item']['item_id'];
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  list<string>  $codes
     * @return Collection<string, Item>
     */
    private function items(GameVersion $version, array $codes): Collection
    {
        return Item::query()->forVersion($version)->whereIn('item_code', $codes)->get()->keyBy('item_code');
    }

    /** @return Collection<string, Hero> */
    private function heroes(GameVersion $version, Recommendation $result): Collection
    {
        $codes = [];
        foreach ($result->threats as $threat) {
            array_push($codes, ...array_column($threat['enemies'], 'hero_id'));
        }

        return Hero::query()->forVersion($version)->whereIn('hero_code', $codes)->get(['hero_code', 'icon_path'])->keyBy('hero_code');
    }

    /**
     * @param  array<string, mixed>  $item  engine build item
     * @param  Collection<string, Item>  $items
     * @return ViewItem
     */
    private function item(array $item, Collection $items): array
    {
        $model = $items->get($item['item_id']);
        $reason = $item['reason'] ?? null;

        return [
            'code' => $item['item_id'],
            'name' => $item['item_name'],
            'cost' => $item['cost'],
            'icon' => $model?->iconUrl(),
            'listed' => (bool) $model?->is_purchasable,
            'source' => $item['source'],
            'status' => $item['knowledge_status'] ?? null,
            // Base items carry an English reason; changed items a bilingual one.
            'reason' => is_string($reason) ? ['en' => $reason, 'my' => null] : $reason,
            'changed' => (bool) ($item['changed'] ?? false),
            'confidence' => $item['confidence']['label'] ?? null,
            'threats' => isset($item['threat']) ? explode('+', (string) $item['threat']) : [],
            'movedFrom' => $item['moved_from'] ?? null,
            'overflow' => (bool) ($item['overflow'] ?? false),
            'refilled' => (bool) ($item['refilled'] ?? false),
        ];
    }
}
