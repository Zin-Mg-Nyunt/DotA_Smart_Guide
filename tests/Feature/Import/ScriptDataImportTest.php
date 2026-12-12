<?php

use App\Import\DataPackage;
use App\Import\IconCatalog;
use App\Import\ImportContext;
use App\Import\Importers\ItemImporter;
use App\Import\Importers\RecipeImporter;
use App\Import\Importers\ShopImporter;
use App\Import\ImportReport;
use App\Import\VersionLayout;
use App\Models\GameVersion;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\Shop;
use Illuminate\Support\Facades\File;

/*
| Rules that only the 6.78c script data needs. The sample package is 6.83se,
| so these tests write a few records into a temporary 6.78c package.
*/

beforeEach(function () {
    $this->work = sys_get_temp_dir().'/dota-script-'.bin2hex(random_bytes(6));
});

afterEach(function () {
    File::deleteDirectory($this->work);
});

/** @param  array<string, array<array-key, mixed>>  $data  layout kind => content */
function scriptContext(string $work, array $data, ImportReport $report): ImportContext
{
    $layout = VersionLayout::for(VersionLayout::V678C);
    $icons = [
        'I001' => ['source' => 'SITE'],
        'I002' => ['source' => 'RECIPE_SCROLL'],
        'I003' => ['source' => 'SITE'],
    ];
    $data += [
        'icon_index' => ['heroes' => [], 'items' => $icons],
        'items' => ['items' => [
            ['item_id' => 'I001', 'name' => 'Boots'],
            ['item_id' => 'I002', 'name' => 'Greater Boots Recipe'],
            ['item_id' => 'I003', 'name' => 'Greater Boots'],
        ]],
        'item_explanations' => ['items' => []],
        'item_guide' => ['items' => []],
        'item_script_mechanics' => ['items' => []],
    ];

    foreach ($data as $kind => $content) {
        $file = $work.'/'.$layout->path($kind);
        File::ensureDirectoryExists(dirname($file));
        File::put($file, json_encode($content));
    }

    $package = new DataPackage($work);
    $version = GameVersion::forceCreate(['code' => $layout->version, 'label' => '6.78c AI']);

    return new ImportContext($package, $layout, IconCatalog::load($package, $layout), $version->id, $report);
}

test('duplicate item records are merged and keep every shop', function () {
    $report = new ImportReport;
    $record = fn (string $line, string $shop, int $cost) => [
        'item_id' => 'I001',
        'name' => 'Boots',
        'identity' => ['note' => "script item table line {$line}"],
        'stored' => ['goldcost' => $cost],
        'sold_at' => [['shop_id' => $shop]],
    ];

    $context = scriptContext($this->work, [
        'items' => ['items' => [$record('1', 'aaaa', 450), $record('2', 'bbbb', 450)]],
        'item_script_mechanics' => ['items' => [
            ['item_id' => 'I001', 'stated_rules' => []],
            ['item_id' => 'I001', 'stated_rules' => [['theme' => 'orb', 'text' => 'Orb']]],
        ]],
    ], $report);

    app(ItemImporter::class)->import($context);

    $item = Item::query()->sole();

    expect(array_column($item->sold_at, 'shop_id'))->toBe(['aaaa', 'bbbb'])
        ->and($item->script_mechanics['stated_rules'])->toHaveCount(1)
        ->and(implode("\n", $report->warnings()))->not->toContain('duplicate');
});

test('duplicate item records that differ otherwise are reported', function () {
    $report = new ImportReport;
    $context = scriptContext($this->work, [
        'items' => ['items' => [
            ['item_id' => 'I001', 'name' => 'Boots', 'stored' => ['goldcost' => 450]],
            ['item_id' => 'I001', 'name' => 'Boots', 'stored' => ['goldcost' => 500]],
        ]],
    ], $report);

    app(ItemImporter::class)->import($context);

    expect(Item::query()->sole()->cost)->toBe(450)
        ->and($report->warnings()[0])->toContain('duplicate records of I001 differ');
});

test('info-only shop slots are kept as information, not as items for sale', function () {
    $report = new ImportReport;
    $context = scriptContext($this->work, [
        'shops' => ['shops' => [[
            'shop_id' => 'n001',
            'shop_name' => 'Shop',
            'inventory' => [
                ['slot' => 1, 'item_id' => 'I001', 'purchase' => 'ITEM_RECORD'],
                ['slot' => 2, 'placeholder_name' => 'Greater Boots', 'purchase' => 'INFO_ONLY (inferred)'],
            ],
        ]]],
    ], $report);

    app(ItemImporter::class)->import($context);
    app(ShopImporter::class)->import($context);

    $shop = Shop::query()->sole();

    expect($shop->items)->toHaveCount(1)
        ->and($shop->data['info_slots'])->toHaveCount(1)
        ->and($report->warnings())->toBe([]);
});

test('the recipe scroll of a script recipe is separated from its components', function () {
    $context = scriptContext($this->work, [
        'recipes' => ['recipes' => [[
            'result' => ['item_id' => 'I003'],
            'components' => [
                ['item_id' => 'I001', 'name' => 'Boots', 'qty' => 1, 'unit_cost' => 450],
                ['item_id' => 'I002', 'name' => 'Greater Boots Recipe', 'qty' => 1, 'unit_cost' => 200],
            ],
            'status' => 'VERIFIED',
        ]]],
    ], new ImportReport);

    app(ItemImporter::class)->import($context);
    app(RecipeImporter::class)->import($context);

    $recipe = Recipe::query()->sole();

    expect($recipe->scroll->item_code)->toBe('I002')
        ->and($recipe->scroll_cost)->toBe(200)
        ->and($recipe->total_cost)->toBe(650)
        ->and($recipe->components->pluck('component_name')->all())->toBe(['Boots']);
});
