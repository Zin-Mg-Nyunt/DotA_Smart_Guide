<?php

use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-compare-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();

    $this->version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
    $this->heroes = Hero::query()->forVersion($this->version)->orderBy('hero_code')->get();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

test('guests are sent to login', function () {
    $this->get(route('compare.show', ['a' => $this->heroes[0]->hero_code, 'b' => $this->heroes[1]->hero_code]))
        ->assertRedirect(route('login'));
});

test('the score is shown from the first hero and reasons for both sides', function () {
    // A pair with a rule in favour of each side.
    [$a, $b] = [$this->heroes[0], $this->heroes[1]];
    DB::table('hero_matchups')
        ->where(['hero_id' => $a->id, 'opponent_id' => $b->id])
        ->update([
            'score' => -1.5,
            'label' => 'DISADVANTAGE',
            'detail' => json_encode([
                'a_edges' => [['rule' => 'R13_RANGED_LANE', 'a_abilities' => [], 'b_abilities' => []]],
                'b_edges' => [['rule' => 'R02_DISABLE_VS_CHANNEL', 'a_abilities' => ['Stun One', 'Stun Two'], 'b_abilities' => ['Ray']]],
                'community_for_b' => [['source_id' => 'S-184']],
            ]),
        ]);

    $this->actingAs(User::factory()->create())
        ->get(route('compare.show', ['a' => $a->hero_code, 'b' => $b->hero_code]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('compare/Index')
            ->where('invalidSelection', false)
            ->where('result.score', -1.5)
            ->where('result.label', 'DISADVANTAGE')
            ->where('result.a.code', $a->hero_code)
            ->has('result.reasons.a', 1)
            ->where('result.reasons.a.0.en', fn (string $text) => str_starts_with($text, "Laning: ranged {$a->name}"))
            ->has('result.reasons.b', 2)
            ->where('result.reasons.b.0.en', "{$b->name}'s stun/silence (Stun One, Stun Two) can interrupt {$a->name}'s channelled spell (Ray).")
            ->where('result.reasons.b.1.en', "DotA 1 community source S-184 names {$b->name} as a counter to {$a->name}."));
});

test('a selection that cannot be compared shows a notice', function (Closure $query) {
    $this->actingAs(User::factory()->create())
        ->get(route('compare.show', $query($this->heroes)))
        ->assertInertia(fn (Assert $page) => $page->where('invalidSelection', true)->where('result', null));
})->with([
    'the same hero twice' => [fn ($heroes) => ['a' => $heroes[0]->hero_code, 'b' => $heroes[0]->hero_code]],
    'an unknown hero' => [fn ($heroes) => ['a' => $heroes[0]->hero_code, 'b' => 'ZZZZ']],
]);

test('one picked hero waits for the second', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('compare.show', ['a' => $this->heroes[0]->hero_code]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selection.a', $this->heroes[0]->hero_code)
            ->where('invalidSelection', false)
            ->where('result', null));
});
