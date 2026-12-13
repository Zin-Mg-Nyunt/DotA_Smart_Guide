<?php

namespace App\Domain\Catalog;

use App\Models\GameVersion;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\Shop;
use Illuminate\Support\Facades\Cache;

/**
 * Item lookups, always scoped to one map version. Only listed (purchasable,
 * standard) items are ever returned.
 */
final readonly class ItemQuery
{
    /**
     * Filter categories, grouped from the what_it_is_for tags of the item
     * explanations. An item can be in several categories.
     *
     * @var array<string, list<string>>
     */
    public const array CATEGORIES = [
        'attributes' => ['STAT_STR', 'STAT_AGI', 'STAT_INT', 'STAT_HP', 'STAT_MANA'],
        'attack' => ['STAT_DAMAGE', 'STAT_ATTACK_SPEED', 'CRITICAL', 'BASH', 'LIFESTEAL_SUSTAIN'],
        'defense' => ['STAT_ARMOR', 'MAGIC_RESIST', 'SPELL_IMMUNITY', 'EVASION', 'DAMAGE_BLOCK'],
        'mobility' => ['STAT_MOVE_SPEED', 'MOBILITY_BLINK', 'TELEPORT'],
        'support' => ['HEAL_RESTORE', 'STAT_HP_REGEN', 'STAT_MANA_REGEN_FRACTION', 'AURA_TEAM', 'VISION_WARD', 'DETECTION', 'GOLD'],
        'control' => ['DISABLE', 'SILENCE', 'SLOW', 'DISPEL', 'INVISIBILITY', 'MANA_BURN', 'ILLUSIONS'],
    ];

    public function __construct(private DatasetRevision $revision) {}

    /** @return list<array<string, mixed>> */
    public function list(GameVersion $version): array
    {
        return Cache::rememberForever(
            "catalog:items:{$version->id}:{$this->revision->current()}",
            function () use ($version): array {
                $upgrades = Recipe::query()->forVersion($version)->pluck('result_item_id')->flip();
                $scrolls = $this->scrollNames($version);

                return array_values(Item::query()
                    ->forVersion($version)
                    ->listed()
                    // Scroll objects are parts of a recipe, not items to browse.
                    ->where('kind', Item::KIND_ITEM)
                    ->with('shops:id,shop_code')
                    ->orderBy('cost')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Item $item): array => [
                        'code' => $item->item_code,
                        'name' => $item->name,
                        'aliases' => $this->aliases($item->name, $scrolls),
                        'cost' => $item->cost,
                        'isUpgrade' => $upgrades->has($item->id),
                        'categories' => $this->categories($item),
                        'shops' => array_values($item->shops->pluck('shop_code')->unique()->all()),
                        'purpose' => $this->purpose($item),
                        'conflicted' => $item->existence_status === 'CONFLICTED',
                        'icon' => $item->iconUrl(),
                    ])
                    ->all());
            },
        );
    }

    /**
     * Scroll names without " Recipe". Scrolls are not listed, so searching
     * one has to find the item it builds.
     *
     * @return array<string, true>
     */
    private function scrollNames(GameVersion $version): array
    {
        $names = [];

        foreach (Item::query()->forVersion($version)->listed()->where('kind', Item::KIND_RECIPE)->pluck('name') as $name) {
            $names[(string) preg_replace('/ Recipe$/', '', (string) $name)] = true;
        }

        return $names;
    }

    /**
     * Upgradable items are named "<scroll> Level 1" (Dagon, Necronomicon).
     *
     * @param  array<string, true>  $scrolls
     * @return list<string>
     */
    private function aliases(string $name, array $scrolls): array
    {
        $base = (string) preg_replace('/ Level 1$/', '', $name);

        return isset($scrolls[$base]) ? ["{$base} Recipe", "Recipe: {$base}"] : [];
    }

    /** @return list<array{code: string, name: string}> */
    public function shops(GameVersion $version): array
    {
        return array_values(Shop::query()
            ->forVersion($version)
            ->orderBy('name')
            ->get(['shop_code', 'name'])
            ->map(fn (Shop $shop): array => ['code' => $shop->shop_code, 'name' => $shop->name])
            ->all());
    }

    public function findOrFail(?GameVersion $version, string $code): Item
    {
        abort_if($version === null, 404);

        return Item::query()->forVersion($version)->listed()->where('item_code', $code)->firstOrFail();
    }

    /** @return list<string> */
    private function categories(Item $item): array
    {
        $tags = array_column($item->explanation['what_it_is_for'] ?? [], 'tag');

        return array_keys(array_filter(
            self::CATEGORIES,
            fn (array $wanted): bool => array_intersect($wanted, $tags) !== [],
        ));
    }

    /** @return array{en: string, my: string|null}|null */
    private function purpose(Item $item): ?array
    {
        $first = $item->explanation['what_it_is_for'][0] ?? null;

        return $first === null ? null : ['en' => (string) ($first['en'] ?? ''), 'my' => $first['my'] ?? null];
    }
}
