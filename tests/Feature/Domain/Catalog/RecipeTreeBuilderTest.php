<?php

use App\Domain\Catalog\RecipeTreeBuilder;
use App\Models\GameVersion;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\Shop;
use Illuminate\Support\Facades\DB;

function catalogVersion(string $code = '6.83se'): GameVersion
{
    return GameVersion::forceCreate(['code' => $code, 'label' => $code]);
}

function catalogItem(GameVersion $version, string $code, int $cost, array $attributes = []): Item
{
    return Item::forceCreate([
        'game_version_id' => $version->id,
        'item_code' => $code,
        'name' => $attributes['name'] ?? "Item {$code}",
        'cost' => $cost,
        'kind' => 'item',
        'is_purchasable' => true,
        ...$attributes,
    ]);
}

/**
 * @param  list<array{0: Item|string, 1?: int, 2?: int|null}>  $components  [item or unresolved name, quantity, alt group]
 */
function catalogRecipe(Item $result, array $components, array $attributes = []): Recipe
{
    $recipe = Recipe::forceCreate([
        'game_version_id' => $result->game_version_id,
        'result_item_id' => $result->id,
        'status' => 'PARTIALLY_VERIFIED',
        'source' => Recipe::SOURCE_MAP,
        ...$attributes,
    ]);

    foreach ($components as $position => $component) {
        $recipe->components()->forceCreate([
            'item_id' => $component[0] instanceof Item ? $component[0]->id : null,
            'component_name' => $component[0] instanceof Item ? $component[0]->name : $component[0],
            'quantity' => $component[1] ?? 1,
            'alt_group' => $component[2] ?? null,
            'position' => $position + 1,
        ]);
    }

    return $recipe;
}

function catalogShop(GameVersion $version, string $code, string $name, array $items): Shop
{
    $shop = Shop::forceCreate(['game_version_id' => $version->id, 'shop_code' => $code, 'name' => $name]);

    foreach ($items as $slot => $item) {
        DB::table('shop_items')->insert(['shop_id' => $shop->id, 'item_id' => $item->id, 'slot' => $slot + 1]);
    }

    return $shop;
}

test('a basic item is a leaf with the shops that sell it', function () {
    $version = catalogVersion();
    $boots = catalogItem($version, 'I001', 500);
    catalogShop($version, 'S001', 'Weapons Dealer', [$boots]);

    $tree = app(RecipeTreeBuilder::class)->build($boots);

    expect($tree['item'])->toMatchArray(['code' => 'I001', 'cost' => 500])
        ->and($tree['shops'])->toBe([['code' => 'S001', 'name' => 'Weapons Dealer']])
        ->and($tree['recipes'])->toBe([])
        ->and($tree['repeated'])->toBeFalse();
});

test('components are expanded down to basic items with their quantities', function () {
    $version = catalogVersion();
    $branch = catalogItem($version, 'I001', 50);
    $ring = catalogItem($version, 'I002', 350);
    $headdress = catalogItem($version, 'I003', 600);
    $mekansm = catalogItem($version, 'I004', 2300);
    catalogRecipe($headdress, [[$ring], [$branch, 2]]);
    catalogRecipe($mekansm, [[$headdress]], ['total_cost' => 2300, 'scroll_cost' => 900]);

    $recipe = app(RecipeTreeBuilder::class)->build($mekansm)['recipes'][0];
    $headdressNode = $recipe['parts'][0]['node'];

    expect($recipe)->toMatchArray(['total_cost' => 2300, 'scroll_cost' => 900, 'source' => 'MAP'])
        ->and($headdressNode['item']['code'])->toBe('I003')
        ->and(collect($headdressNode['recipes'][0]['parts'])->map(fn ($part) => [$part['node']['item']['code'], $part['quantity']])->all())
        ->toBe([['I002', 1], ['I001', 2]]);
});

test('alternative components become one "one of" part in their place', function () {
    $version = catalogVersion();
    [$boots, $gloves, $band, $robe, $belt, $treads] = collect(['I001', 'I002', 'I003', 'I004', 'I005', 'I006'])
        ->map(fn (string $code) => catalogItem($version, $code, 100))
        ->all();
    catalogRecipe($treads, [[$boots], [$gloves], [$band, 1, 1], [$robe, 1, 1], [$belt, 1, 1]]);

    $parts = app(RecipeTreeBuilder::class)->build($treads)['recipes'][0]['parts'];

    expect(array_column($parts, 'type'))->toBe(['item', 'item', 'one_of'])
        ->and(collect($parts[2]['options'])->pluck('item.code')->all())->toBe(['I003', 'I004', 'I005']);
});

test('an unresolved component stays in the tree by name', function () {
    $version = catalogVersion();
    $vanguard = catalogItem($version, 'I001', 2225);
    $crimson = catalogItem($version, 'I002', 3700);
    catalogRecipe($crimson, [[$vanguard], ['Buckler']]);

    $parts = app(RecipeTreeBuilder::class)->build($crimson)['recipes'][0]['parts'];

    expect($parts[1])->toBe(['type' => 'unresolved', 'quantity' => 1, 'name' => 'Buckler']);
});

test('every recipe of an item is shown, with its scroll and the shop of the scroll', function () {
    $version = catalogVersion('6.78c-ai-1.4e');
    $ring = catalogItem($version, 'I001', 350);
    $scroll = catalogItem($version, 'I002', 200, ['kind' => 'recipe', 'name' => 'Headdress Recipe']);
    $branch = catalogItem($version, 'I003', 50);
    $headdress = catalogItem($version, 'I004', 600);
    catalogShop($version, 'S001', 'Ancient of Wonders', [$scroll]);
    catalogRecipe($headdress, [[$ring], [$branch]], ['scroll_item_id' => $scroll->id, 'scroll_cost' => 200]);
    catalogRecipe($headdress, [[$ring], [$ring]]);

    $recipes = app(RecipeTreeBuilder::class)->build($headdress)['recipes'];

    expect($recipes)->toHaveCount(2)
        ->and($recipes[0]['scroll']['item']['code'])->toBe('I002')
        ->and($recipes[0]['scroll']['shops'][0]['name'])->toBe('Ancient of Wonders')
        ->and($recipes[1]['scroll'])->toBeNull();
});

test('the shop that lists a 6.83se recipe is taken from the recipe data', function () {
    $version = catalogVersion();
    $axe = catalogItem($version, 'I001', 1000);
    $bkb = catalogItem($version, 'I002', 3975);
    catalogShop($version, 'e025', 'Ancient of Wonders', []);
    catalogRecipe($bkb, [[$axe]], ['detail' => ['shop_id' => 'e025']]);

    expect(app(RecipeTreeBuilder::class)->build($bkb)['recipes'][0]['shop'])
        ->toBe(['code' => 'e025', 'name' => 'Ancient of Wonders']);
});

test('a component that leads back to an item on the path is not expanded again', function () {
    $version = catalogVersion();
    $a = catalogItem($version, 'I001', 100);
    $b = catalogItem($version, 'I002', 100);
    catalogRecipe($a, [[$b]]);
    catalogRecipe($b, [[$a]]);

    $inner = app(RecipeTreeBuilder::class)->build($a)['recipes'][0]['parts'][0]['node']['recipes'][0]['parts'][0]['node'];

    expect($inner['item']['code'])->toBe('I001')
        ->and($inner['recipes'])->toBe([])
        ->and($inner['repeated'])->toBeTrue();
});

test('recipes and shops of another map version are never used', function () {
    $current = catalogVersion('6.83se');
    $other = catalogVersion('6.78c-ai-1.4e');
    $item = catalogItem($current, 'I001', 500);
    $otherItem = catalogItem($other, 'I001', 500);
    $otherComponent = catalogItem($other, 'I002', 100);
    catalogRecipe($otherItem, [[$otherComponent]]);
    catalogShop($other, 'S001', 'Old Shop', [$otherItem]);

    $tree = app(RecipeTreeBuilder::class)->build($item);

    expect($tree['recipes'])->toBe([])
        ->and($tree['shops'])->toBe([]);
});

test('builds into lists the listed results that use the item, cheapest first', function () {
    $version = catalogVersion();
    $other = catalogVersion('6.78c-ai-1.4e');
    $axe = catalogItem($version, 'I001', 1000);
    $bkb = catalogItem($version, 'I002', 3975);
    $sange = catalogItem($version, 'I003', 2100);
    $hidden = catalogItem($version, 'I004', 500, ['is_purchasable' => false]);
    catalogRecipe($bkb, [[$axe]]);
    catalogRecipe($bkb, [[$axe], [$axe]]);
    catalogRecipe($sange, [[$axe]]);
    catalogRecipe($hidden, [[$axe]]);
    catalogRecipe(catalogItem($other, 'I009', 10), [[catalogItem($other, 'I001', 1000)]]);

    expect(array_column(app(RecipeTreeBuilder::class)->buildsInto($axe), 'code'))->toBe(['I003', 'I002']);
});
