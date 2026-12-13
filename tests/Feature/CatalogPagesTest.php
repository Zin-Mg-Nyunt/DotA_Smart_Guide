<?php

use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-pages-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

function versionId(string $code): int
{
    return (int) GameVersion::query()->where('code', $code)->value('id');
}

test('guests can browse the hero and item lists', function () {
    $this->get(route('heroes.index'))->assertInertia(fn (Assert $page) => $page
        ->component('heroes/Index')
        ->has('heroes', 4)
        ->has('heroes.0', fn (Assert $hero) => $hero
            ->hasAll(['code', 'name', 'aliases', 'attribute', 'attackType', 'faction', 'roles', 'icon'])));

    $listed = Item::query()->forVersion(versionId('6.83se'))->listed()->where('kind', 'item')->count();

    $this->get(route('items.index'))->assertInertia(fn (Assert $page) => $page
        ->component('items/Index')
        ->has('items', $listed)
        ->has('shops')
        ->has('categories', 6));
});

test('a guest hero page never carries build data', function () {
    $this->get(route('heroes.show', 'H000'))->assertInertia(fn (Assert $page) => $page
        ->component('heroes/Show')
        ->where('tab', 'overview')
        ->has('skills')
        ->has('simulator.hero.attributes')
        ->has('matchups.countered_by')
        ->missing('builds')
        ->loadDeferredProps(fn (Assert $reload) => $reload->has('tips')->has('communityLines')->missing('builds')));
});

test('builds redirect guests to login and unverified users to verification', function () {
    $this->get(route('heroes.builds', 'H000'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('heroes.builds', 'H000'))
        ->assertRedirect(route('verification.notice'));
});

test('a verified user gets the phase build', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('heroes.builds', 'H000'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'builds')
            ->has('builds.START')
            ->has('builds.CORE.0', fn (Assert $item) => $item
                ->hasAll(['code', 'name', 'cost', 'icon', 'listed', 'source', 'status', 'reason'])));
});

test('an item page shows its recipe tree with the alternative components', function () {
    $this->get(route('items.show', 'I02T'))->assertInertia(fn (Assert $page) => $page
        ->component('items/Show')
        ->where('item.code', 'I02T')
        ->where('item.recipeTree.recipes.0.parts', fn ($parts) => collect($parts)->contains('type', 'one_of'))
        ->has('item.buildsInto'));
});

test('pages read only the chosen map version', function () {
    $old = GameVersion::forceCreate(['code' => '6.78c-ai-1.4e', 'label' => '6.78c']);
    $hero = Hero::query()->where('hero_code', 'H000')->firstOrFail()->replicate();
    $hero->forceFill(['game_version_id' => $old->id, 'name' => 'Old Name'])->save();

    $this->get(route('heroes.show', 'H000'))->assertInertia(fn (Assert $page) => $page
        ->where('hero.name', fn (string $name) => $name !== 'Old Name'));

    $this->withSession(['game_version' => '6.78c-ai-1.4e']);

    $this->get(route('heroes.show', 'H000'))->assertInertia(fn (Assert $page) => $page
        ->where('hero.name', 'Old Name'));
    $this->get(route('heroes.index'))->assertInertia(fn (Assert $page) => $page->has('heroes', 1));
    $this->get(route('items.show', 'I02T'))->assertNotFound();
});

test('unknown pages show the not found screen', function (string $url) {
    $this->get($url)
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('NotFound')->has('gameVersions'));
})->with(['/heroes/ZZZZ', '/items/ZZZZ', '/nothing-here']);

test('the search lists are public and follow the map version', function () {
    $this->getJson(route('api.heroes'))->assertOk()->assertJsonCount(4, 'data');

    Item::query()->forVersion(versionId('6.83se'))->update(['is_purchasable' => false]);

    $this->getJson(route('api.items'))->assertOk()->assertExactJson(['data' => []]);
});

test('the search lists accept an explicit map version', function () {
    GameVersion::forceCreate(['code' => '6.78c-ai-1.4e', 'label' => '6.78c']);

    $this->getJson(route('api.heroes', ['version' => '6.78c-ai-1.4e']))->assertExactJson(['data' => []]);
    $this->getJson(route('api.heroes', ['version' => '7.00']))->assertJsonCount(4, 'data');
});
