<?php

use App\Domain\Catalog\DatasetRevision;
use App\Import\ManifestWriter;
use App\Models\Ability;
use App\Models\DatasetImport;
use App\Models\Feedback;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->work = sys_get_temp_dir().'/dota-import-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->work.'/icons']);
});

afterEach(function () {
    File::deleteDirectory($this->work);
});

/** A writable copy of the sample package. */
function sampleCopy(string $work): string
{
    File::copyDirectory(database_path('sample-data'), $work.'/package');

    return $work.'/package';
}

/** @return array<array-key, mixed> */
function sampleJson(string $file): array
{
    return json_decode(File::get(database_path('sample-data/'.$file)), true, 512, JSON_THROW_ON_ERROR);
}

/** @return array<string, int> */
function knowledgeCounts(): array
{
    $tables = [
        'sources', 'engine_configs', 'version_changes', 'heroes', 'abilities', 'hero_abilities', 'hero_knowledge',
        'items', 'shops', 'shop_items', 'recipes', 'recipe_components', 'hero_builds', 'hero_build_claims',
        'situational_rules', 'item_usage', 'hero_matchups', 'mechanics',
    ];

    return array_combine($tables, array_map(fn (string $table): int => DB::table($table)->count(), $tables));
}

function importPackage(string $path, array $options = []): int
{
    return test()->artisan('dota:import', ['--path' => $path, ...$options])->run();
}

test('the sample imports with row counts that match its files', function () {
    expect(importPackage(database_path('sample-data')))->toBe(0);

    $items = count(sampleJson('03-ITEM-KNOWLEDGE/6.83se/items.json')['items'])
        + count(sampleJson('03-ITEM-KNOWLEDGE/6.83se/items-recipe-results.json')['items']);
    $builds = collect(sampleJson('04-BUILD-KNOWLEDGE/6.83se/complete-builds.json')['heroes'])
        ->flatMap(fn (array $build) => collect($build['phases'])->flatMap(fn (array $phase) => $phase['items']));

    expect(knowledgeCounts())
        ->heroes->toBe(4)
        ->items->toBe($items)
        ->hero_builds->toBe($builds->count())
        ->hero_matchups->toBe(12)
        ->shops->toBe(2)
        ->engine_configs->toBe(1);

    $run = DatasetImport::query()->sole();

    expect($run->status)->toBe(DatasetImport::STATUS_SUCCEEDED)
        ->and($run->versions)->toBe(['6.83se'])
        ->and($run->warnings)->toBe(['[6.83se] recipes: I0QY component "Buckler" is unresolved']);
});

test('importing again replaces the data without changing the counts', function () {
    importPackage(database_path('sample-data'));
    $first = knowledgeCounts();
    $versionId = GameVersion::query()->sole()->id;

    expect(importPackage(database_path('sample-data')))->toBe(0)
        ->and(knowledgeCounts())->toBe($first)
        ->and(GameVersion::query()->sole()->id)->toBe($versionId);
});

test('a hash mismatch aborts before anything is written', function () {
    $package = sampleCopy($this->work);
    File::append($package.'/02-HERO-KNOWLEDGE/6.83se/heroes.json', ' ');

    $this->artisan('dota:import', ['--path' => $package])
        ->expectsOutputToContain('hash mismatch: 02-HERO-KNOWLEDGE/6.83se/heroes.json')
        ->assertFailed();

    expect(array_sum(knowledgeCounts()))->toBe(0)
        ->and(DatasetImport::query()->count())->toBe(0);
});

test('a broken file leaves the previous data in place', function () {
    importPackage(database_path('sample-data'));
    $before = knowledgeCounts();

    $package = sampleCopy($this->work);
    File::put($package.'/04-BUILD-KNOWLEDGE/6.83se/matchup-table.json', '{"pairs":');
    app(ManifestWriter::class)->write($package, null);

    expect(importPackage($package))->toBe(1)
        ->and(knowledgeCounts())->toBe($before)
        ->and(DatasetImport::query()->latest('id')->first()->status)->toBe(DatasetImport::STATUS_FAILED);
});

test('a dry run writes nothing', function () {
    expect(importPackage(database_path('sample-data'), ['--dry-run' => true]))->toBe(0)
        ->and(array_sum(knowledgeCounts()))->toBe(0)
        ->and(GameVersion::query()->count())->toBe(0)
        ->and(DatasetImport::query()->count())->toBe(0);
});

test('user feedback survives an import', function () {
    importPackage(database_path('sample-data'));
    $feedback = Feedback::forceCreate([
        'user_id' => User::factory()->create()->id,
        'game_version_id' => GameVersion::query()->sole()->id,
        'target_type' => 'hero',
        'target_code' => 'H000',
        'type' => 'wrong_data',
        'comment' => 'Strength looks wrong.',
    ]);

    importPackage(database_path('sample-data'));

    expect($feedback->fresh())
        ->target_code->toBe('H000')
        ->game_version_id->not->toBeNull();
});

test('feedback stays when its author deletes the account', function () {
    $user = User::factory()->create();
    $feedback = Feedback::forceCreate([
        'user_id' => $user->id,
        'target_type' => 'hero',
        'target_code' => 'H000',
        'type' => 'wrong_data',
        'comment' => 'Strength looks wrong.',
    ]);

    $user->delete();

    expect($feedback->fresh())->not->toBeNull()->user_id->toBeNull();
});

test('shop slots, recipe alternatives and unresolved components are resolved', function () {
    importPackage(database_path('sample-data'));

    expect(DB::table('shop_items')->join('items', 'items.id', '=', 'shop_items.item_id')->where('items.is_purchasable', false)->count())->toBe(0);

    $components = fn (string $code) => Recipe::query()
        ->whereRelation('result', 'item_code', $code)
        ->sole()
        ->components;

    expect($components('I02T')->pluck('alt_group', 'component_name')->all())->toBe([
        'Boots of Speed' => null,
        'Gloves of Haste' => null,
        'Boots of Elvenskin' => 1,
        'Robe of the Magi' => 1,
        'Belt of Giant Strength' => 1,
    ]);
    expect($components('I0QY')->firstWhere('component_name', 'Buckler')->item_id)->toBeNull();
});

test('heroes are linked to their abilities and matchup summary', function () {
    importPackage(database_path('sample-data'));

    $hero = Hero::query()->where('hero_code', 'H000')->sole();

    expect($hero->abilities)->toHaveCount(5)
        ->and($hero->matchups)->toHaveCount(3)
        ->and($hero->matchup_summary)->not->toBeNull()
        ->and(Item::query()->listed()->count())->toBeGreaterThan(0);
});

test('hero abilities get their Burmese and English description', function () {
    importPackage(database_path('sample-data'));

    $explanations = sampleJson('02-HERO-KNOWLEDGE/6.83se/skill-explanations.json')['abilities'];
    $code = array_key_first($explanations);
    $ability = Ability::query()->where('ability_code', $code)->sole();

    expect($ability->description)->toEqual($explanations[$code]['description'])
        ->and($ability->translation_status)->toBe('MACHINE_TRANSLATED')
        ->and(Ability::query()->whereNotNull('description')->count())->toBe(count($explanations));
});

test('icons of imported rows are copied to the public folder', function () {
    $package = sampleCopy($this->work);
    $indexFile = $package.'/00-ASSETS/icons/icon-index-6.83se.json';
    $index = json_decode(File::get($indexFile), true);
    $index['heroes']['H000']['file'] = 'heroes/H000.png';
    File::put($indexFile, json_encode($index));
    File::ensureDirectoryExists($package.'/00-ASSETS/icons/heroes');
    File::put($package.'/00-ASSETS/icons/heroes/H000.png', 'png');
    app(ManifestWriter::class)->write($package, null);

    expect(importPackage($package))->toBe(0)
        ->and(File::get($this->work.'/icons/heroes/H000.png'))->toBe('png')
        ->and(Hero::query()->where('hero_code', 'H000')->value('icon_path'))->toBe('icons/heroes/H000.png');
});

test('a successful import changes the dataset revision', function () {
    $before = app(DatasetRevision::class)->current();

    importPackage(database_path('sample-data'));

    expect(app(DatasetRevision::class)->current())->not->toBe($before);
});

test('a version that is not in the package is rejected', function () {
    $this->artisan('dota:import', ['--path' => database_path('sample-data'), '--game-version' => ['6.78c-ai-1.4e']])
        ->expectsOutputToContain('Version 6.78c-ai-1.4e is not in the package.')
        ->assertFailed();
});

test('ability and attribute icons are copied, and a missing one is left empty', function () {
    $package = sampleCopy($this->work);
    $indexFile = $package.'/00-ASSETS/icons/icon-index-6.83se.json';
    $index = json_decode(File::get($indexFile), true);
    $code = array_key_first($index['abilities']);
    $index['abilities'][$code]['file'] = 'abilities/Skill.png';
    $index['attributes']['STR']['file'] = 'attributes/str.png';
    File::put($indexFile, json_encode($index));

    foreach (['abilities/Skill.png', 'attributes/str.png'] as $file) {
        File::ensureDirectoryExists(dirname($package.'/00-ASSETS/icons/'.$file));
        File::put($package.'/00-ASSETS/icons/'.$file, 'png');
    }
    app(ManifestWriter::class)->write($package, null);

    expect(importPackage($package))->toBe(0)
        ->and(File::exists($this->work.'/icons/abilities/Skill.png'))->toBeTrue()
        ->and(File::exists($this->work.'/icons/attributes/str.png'))->toBeTrue()
        ->and(Ability::query()->where('ability_code', $code)->value('icon_path'))->toBe('icons/abilities/Skill.png')
        ->and(Ability::query()->where('ability_code', '!=', $code)->whereNotNull('icon_path')->count())->toBe(0);
});
