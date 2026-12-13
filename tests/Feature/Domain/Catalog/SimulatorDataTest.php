<?php

use App\Domain\Catalog\SimulatorData;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\Mechanic;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-sim-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();
    $this->version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

test('constants come from the resolved constants and formula F-08', function () {
    $constants = app(SimulatorData::class)->constants($this->version);

    expect($constants)->toMatchArray([
        'strHitPoints' => 19.0,
        'armorFactor' => 0.06,
        'maxLevel' => 25,
        'minAttackSpeed' => -0.8,
        'maxAttackSpeed' => 4.0,
    ]);
});

test('constants are null when the version lacks one', function () {
    Mechanic::query()->forVersion($this->version)->where('key', 'formulas')->delete();

    expect(app(SimulatorData::class)->constants($this->version))->toBeNull();
});

test('hero values are the stored inputs, with blank ones kept as null', function () {
    $hero = Hero::query()->forVersion($this->version)->where('hero_code', 'H000')->firstOrFail();
    $inputs = $hero->derived_stats['inputs'];

    expect(app(SimulatorData::class)->hero($hero))->toMatchArray([
        'primary' => 'STR',
        'attributes' => [
            'STR' => ['base' => (float) $inputs['stats']['STR'], 'gain' => (float) $inputs['stats']['STRplus']],
            'AGI' => ['base' => (float) $inputs['stats']['AGI'], 'gain' => (float) $inputs['stats']['AGIplus']],
            'INT' => ['base' => (float) $inputs['stats']['INT'], 'gain' => (float) $inputs['stats']['INTplus']],
        ],
        'mana' => null,
        'attackCooldown' => (float) $inputs['attack']['cool1'],
        'moveSpeed' => (float) $hero->base_stats['stats']['spd'],
    ]);
});

test('items carry bonuses and take stacking rules from their recipe scroll', function () {
    $result = Item::query()->forVersion($this->version)->listed()->where('kind', 'item')->firstOrFail();
    $scroll = Item::forceCreate([
        'game_version_id' => $this->version->id,
        'item_code' => 'ZSCR',
        'name' => $result->name.' Recipe',
        'kind' => 'recipe',
        'is_purchasable' => true,
        'stats' => ['value' => ['stated_rules' => [['theme' => 'orb', 'text' => 'Orb effects do not stack']]]],
    ]);
    Recipe::query()->forVersion($this->version)->where('result_item_id', $result->id)->delete();
    Recipe::forceCreate(['game_version_id' => $this->version->id, 'result_item_id' => $result->id, 'status' => 'UNVERIFIED', 'source' => 'MAP']);

    $items = collect(app(SimulatorData::class)->items($this->version));
    $entry = $items->firstWhere('code', $result->item_code);

    expect($items->pluck('code'))->not->toContain($scroll->item_code)
        ->and($entry['rules'])->toContain('Orb effects do not stack')
        ->and($entry['unique'])->toBe(['orb'])
        ->and($items->pluck('bonuses')->flatten()->every(fn ($value) => is_float($value)))->toBeTrue();
});

test('the hero page sends the simulator base and loads items only on request', function () {
    $page = $this->get(route('heroes.show', 'H000'));

    $page->assertInertia(fn (Assert $page) => $page
        ->has('simulator.constants')
        ->where('simulator.hero.primary', 'STR')
        ->missing('simulatorItems'));

    $this->get(route('heroes.show', 'H000'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $page->viewData('page')['version'],
        'X-Inertia-Partial-Component' => 'heroes/Show',
        'X-Inertia-Partial-Data' => 'simulatorItems',
    ])->assertOk()->assertJsonPath('props.simulatorItems.0.code', fn ($code) => is_string($code));
});

test('signed-in users get the simulator too', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('heroes.show', 'H000'))
        ->assertInertia(fn (Assert $page) => $page->has('simulator.hero'));
});
