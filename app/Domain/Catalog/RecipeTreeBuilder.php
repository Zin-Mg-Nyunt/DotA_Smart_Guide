<?php

namespace App\Domain\Catalog;

use App\Models\Item;
use App\Models\Recipe;
use App\Models\RecipeComponent;
use App\Models\Shop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds the recipe tree of an item down to basic items, with the shops that
 * sell each part, and the reverse "builds into" list.
 *
 * Rules:
 * - An item can have several recipes (6.78c script variants); each is shown.
 * - Components that share an alt_group are alternatives ("one of").
 * - A component without an item (unresolved in the data) stays in the tree
 *   by name.
 * - Every lookup is scoped to the item's game version.
 * - A component that leads back to an item already on the path is not
 *   expanded again, so bad data cannot loop.
 *
 * The whole version's recipes and shop slots are loaded once (a few hundred
 * rows), so a tree costs a fixed number of queries.
 *
 * @phpstan-type ItemRef array{code: string, name: string, cost: int|null, kind: string, is_purchasable: bool, icon: string|null}
 * @phpstan-type ShopRef array{code: string, name: string}
 * @phpstan-type Node array{item: ItemRef, shops: list<ShopRef>, recipes: list<RecipeView>, repeated: bool}
 * @phpstan-type Part array{type: 'item', quantity: int, node: Node}|array{type: 'one_of', quantity: int, options: list<Node>}|array{type: 'unresolved', quantity: int, name: string}
 * @phpstan-type RecipeView array{source: string, status: string, status_note: string|null, scroll_cost: int|null, total_cost: int|null, scroll: array{item: ItemRef, shops: list<ShopRef>}|null, shop: ShopRef|null, parts: list<Part>}
 */
final class RecipeTreeBuilder
{
    private const int MAX_DEPTH = 8;

    /** @var array<int, list<Recipe>> result item id => recipes */
    private array $recipesByResult = [];

    /** @var array<int, Item> */
    private array $items = [];

    /** @var array<int, list<ShopRef>> item id => shops */
    private array $shopsByItem = [];

    /** @var array<string, ShopRef> shop code => shop */
    private array $shopsByCode = [];

    /**
     * @return Node
     */
    public function build(Item $item): array
    {
        $this->load($item->game_version_id);
        $this->items[$item->id] ??= $item;

        return $this->node($item->id, [], 0);
    }

    /**
     * Trees for several items of one version, loading the version once.
     *
     * @param  iterable<Item>  $items
     * @return array<string, Node> item code => tree
     */
    public function buildMany(int $gameVersionId, iterable $items): array
    {
        $this->load($gameVersionId);
        $trees = [];

        foreach ($items as $item) {
            $this->items[$item->id] ??= $item;
            $trees[$item->item_code] = $this->node($item->id, [], 0);
        }

        return $trees;
    }

    /**
     * Listed items whose recipes use this item, cheapest first.
     *
     * @return list<ItemRef>
     */
    public function buildsInto(Item $item): array
    {
        $resultIds = RecipeComponent::query()
            ->where('item_id', $item->id)
            ->join('recipes', 'recipes.id', '=', 'recipe_components.recipe_id')
            ->where('recipes.game_version_id', $item->game_version_id)
            ->distinct()
            ->pluck('recipes.result_item_id');

        return array_values(Item::query()
            ->forVersion($item->game_version_id)
            ->listed()
            ->whereKey($resultIds)
            ->orderBy('cost')
            ->orderBy('name')
            ->get()
            ->map(fn (Item $result): array => $this->itemRef($result))
            ->all());
    }

    private function load(int $gameVersionId): void
    {
        $recipes = Recipe::query()
            ->forVersion($gameVersionId)
            ->with('components')
            ->orderBy('id')
            ->get();

        $this->recipesByResult = [];
        foreach ($recipes as $recipe) {
            $this->recipesByResult[$recipe->result_item_id][] = $recipe;
        }

        $itemIds = $recipes
            ->flatMap(fn (Recipe $recipe): array => [
                $recipe->result_item_id,
                $recipe->scroll_item_id,
                ...$recipe->components->pluck('item_id')->all(),
            ])
            ->filter()
            ->unique()
            ->values();

        $this->items = Item::query()
            ->forVersion($gameVersionId)
            ->whereKey($itemIds)
            ->get()
            ->keyBy('id')
            ->all();

        $slots = DB::table('shop_items')
            ->join('shops', 'shops.id', '=', 'shop_items.shop_id')
            ->where('shops.game_version_id', $gameVersionId)
            ->orderBy('shops.name')
            ->get(['shop_items.item_id', 'shops.shop_code', 'shops.name']);

        $this->shopsByCode = [];

        foreach (Shop::query()->forVersion($gameVersionId)->get(['shop_code', 'name']) as $shop) {
            $this->shopsByCode[$shop->shop_code] = ['code' => $shop->shop_code, 'name' => $shop->name];
        }

        /** @var array<int, array<string, ShopRef>> $byItem one entry per shop, even if it sells the item twice */
        $byItem = [];
        foreach ($slots as $slot) {
            $byItem[(int) $slot->item_id][(string) $slot->shop_code] = ['code' => (string) $slot->shop_code, 'name' => (string) $slot->name];
        }

        $this->shopsByItem = array_map(fn (array $refs): array => array_values($refs), $byItem);
    }

    /**
     * @param  array<int, true>  $path  item ids above this node
     * @return Node
     */
    private function node(int $itemId, array $path, int $depth): array
    {
        $item = $this->items[$itemId];
        $repeated = isset($path[$itemId]) || $depth >= self::MAX_DEPTH;
        $path[$itemId] = true;

        return [
            'item' => $this->itemRef($item),
            'shops' => $this->shopsByItem[$itemId] ?? [],
            'recipes' => $repeated ? [] : array_map(
                fn (Recipe $recipe): array => $this->recipe($recipe, $path, $depth + 1),
                $this->recipesByResult[$itemId] ?? [],
            ),
            'repeated' => $repeated && isset($this->recipesByResult[$itemId]),
        ];
    }

    /**
     * @param  array<int, true>  $path
     * @return RecipeView
     */
    private function recipe(Recipe $recipe, array $path, int $depth): array
    {
        $scroll = $recipe->scroll_item_id !== null ? ($this->items[$recipe->scroll_item_id] ?? null) : null;
        $shopCode = $recipe->detail['shop_id'] ?? null;

        return [
            'source' => $recipe->source,
            'status' => $recipe->status,
            'status_note' => $recipe->status_note,
            'scroll_cost' => $recipe->scroll_cost,
            'total_cost' => $recipe->total_cost,
            'scroll' => $scroll === null ? null : [
                'item' => $this->itemRef($scroll),
                'shops' => $this->shopsByItem[$scroll->id] ?? [],
            ],
            'shop' => is_string($shopCode) ? ($this->shopsByCode[$shopCode] ?? null) : null,
            'parts' => $this->parts($recipe->components, $path, $depth),
        ];
    }

    /**
     * Components in tooltip order; an alt_group becomes one "one of" part at
     * the position of its first member.
     *
     * @param  Collection<int, RecipeComponent>  $components
     * @param  array<int, true>  $path
     * @return list<Part>
     */
    private function parts(Collection $components, array $path, int $depth): array
    {
        $parts = [];
        $groupIndex = [];

        foreach ($components->sortBy('position') as $component) {
            if ($component->item_id === null || ! isset($this->items[$component->item_id])) {
                $parts[] = ['type' => 'unresolved', 'quantity' => $component->quantity, 'name' => $component->component_name];

                continue;
            }

            $node = $this->node($component->item_id, $path, $depth);

            if ($component->alt_group === null) {
                $parts[] = ['type' => 'item', 'quantity' => $component->quantity, 'node' => $node];

                continue;
            }

            if (! isset($groupIndex[$component->alt_group])) {
                $groupIndex[$component->alt_group] = count($parts);
                $parts[] = ['type' => 'one_of', 'quantity' => $component->quantity, 'options' => []];
            }

            $parts[$groupIndex[$component->alt_group]]['options'][] = $node;
        }

        return $parts;
    }

    /**
     * @return ItemRef
     */
    private function itemRef(Item $item): array
    {
        return [
            'code' => $item->item_code,
            'name' => $item->name,
            'cost' => $item->cost,
            'kind' => $item->kind,
            'is_purchasable' => $item->is_purchasable,
            'icon' => $item->iconUrl(),
        ];
    }
}
