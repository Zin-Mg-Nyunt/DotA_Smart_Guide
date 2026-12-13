<?php

use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-match-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();

    $version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
    $this->codes = Hero::query()->forVersion($version)->orderBy('hero_code')->pluck('hero_code')->all();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

test('guests are sent to login and get no lineup data', function () {
    $this->get(route('match.show', ['me' => $this->codes[0], 'e' => $this->codes[1]]))
        ->assertRedirect(route('login'));

    $this->post(route('match.recommend'), [])->assertRedirect(route('login'));
});

test('unverified users cannot ask for a recommendation', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('match.recommend'), ['me' => $this->codes[0], 'enemies' => [$this->codes[1]]])
        ->assertRedirect(route('verification.notice'));
});

test('the page without a lineup lists heroes and no result', function () {
    $this->actingAs(User::factory()->create())->get(route('match.show'))->assertInertia(fn (Assert $page) => $page
        ->component('match/Index')
        ->has('heroes', 4)
        ->where('invalidLineup', false)
        ->where('result', null));
});

test('a posted lineup redirects to the shareable URL', function () {
    [$me, $ally, $enemy, $other] = $this->codes;

    $this->actingAs(User::factory()->create())
        ->post(route('match.recommend'), ['me' => $me, 'allies' => [$ally], 'enemies' => [$enemy, $other]])
        ->assertRedirect(route('match.show', ['me' => $me, 'a' => $ally, 'e' => "{$enemy},{$other}"]));
});

test('allies are optional', function () {
    [$me, $enemy] = $this->codes;

    $this->actingAs(User::factory()->create())
        ->post(route('match.recommend'), ['me' => $me, 'enemies' => [$enemy]])
        ->assertRedirect(route('match.show', ['me' => $me, 'e' => $enemy]));
});

test('invalid lineups are rejected', function (Closure $input, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('match.recommend'), $input($this->codes))
        ->assertSessionHasErrors($field);
})->with([
    'no hero of mine' => [fn (array $c) => ['enemies' => [$c[1]]], 'me'],
    'no enemies' => [fn (array $c) => ['me' => $c[0], 'enemies' => []], 'enemies'],
    'too many enemies' => [fn (array $c) => ['me' => $c[0], 'enemies' => array_fill(0, 6, $c[1])], 'enemies'],
    'too many allies' => [fn (array $c) => ['me' => $c[0], 'allies' => array_fill(0, 5, $c[2]), 'enemies' => [$c[1]]], 'allies'],
    'unknown hero' => [fn (array $c) => ['me' => $c[0], 'enemies' => ['ZZZZ']], 'enemies.0'],
    'me among the enemies' => [fn (array $c) => ['me' => $c[0], 'enemies' => [$c[0]]], 'me'],
    'the same enemy twice' => [fn (array $c) => ['me' => $c[0], 'enemies' => [$c[1], $c[1]]], 'me'],
    'an ally who is also an enemy' => [fn (array $c) => ['me' => $c[0], 'allies' => [$c[1]], 'enemies' => [$c[1]]], 'me'],
]);

test('a lineup in the URL gives a complete build', function () {
    [$me, $ally, $enemy, $other] = $this->codes;

    $this->actingAs(User::factory()->create())
        ->get(route('match.show', ['me' => $me, 'a' => $ally, 'e' => "{$enemy},{$other}"]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('invalidLineup', false)
            ->where('lineup', ['me' => $me, 'allies' => [$ally], 'enemies' => [$enemy, $other]])
            ->has('result.build.START.0', fn (Assert $item) => $item
                ->hasAll(['code', 'name', 'cost', 'icon', 'listed', 'source', 'status', 'reason', 'changed',
                    'confidence', 'threats', 'movedFrom', 'overflow', 'refilled']))
            ->has('result.build.LATE')
            ->has('result.threats')
            ->has('result.teamNotes')
            ->missing('recipes')
            ->reloadOnly('recipes', fn (Assert $reload) => $reload->has('recipes')));
});

test('a hand-edited URL shows a notice instead of a result', function (array $query) {
    $this->actingAs(User::factory()->create())
        ->get(route('match.show', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('invalidLineup', true)->where('result', null));
})->with([
    'unknown hero' => [['me' => 'ZZZZ', 'e' => 'YYYY']],
    'array instead of text' => [['me' => ['x'], 'e' => 'YYYY']],
]);

test('a broken engine config falls back to the base build', function () {
    DB::table('engine_configs')->delete();
    [$me, $enemy] = $this->codes;

    $this->actingAs(User::factory()->create())
        ->get(route('match.show', ['me' => $me, 'e' => $enemy]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('result', null)->has('fallbackBuild.START'));
});
