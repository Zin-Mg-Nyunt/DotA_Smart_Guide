<?php

use App\Domain\Recommendation\RecommendationEngine;
use App\Models\GameVersion;
use App\Models\Hero;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-engine-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();
    $this->version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
    $this->heroes = Hero::query()->forVersion($this->version)->orderBy('hero_code')->pluck('hero_code')->all();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

test('every sample hero gets a complete build and each added item appears once', function () {
    $engine = app(RecommendationEngine::class);

    foreach ($this->heroes as $me) {
        $enemies = array_values(array_diff($this->heroes, [$me]));
        $result = $engine->recommend($this->version, $me, [], $enemies);

        // LATE is the final inventory, so it can repeat a CORE item; added items never repeat.
        $added = collect($result->build)->flatten(1)->where('source', 'IN_GAME_RULE')->pluck('item_id');

        expect($result->complete)->toBeTrue()
            ->and(count($result->build['START']))->toBeGreaterThanOrEqual(4)
            ->and(count($result->build['LATE']))->toBeGreaterThanOrEqual(6)
            ->and($added->duplicates())->toBeEmpty("{$me} got an added item twice");

        foreach (collect($result->build)->flatten(1)->where('changed', true) as $item) {
            expect($item['reason'])->toHaveKeys(['en', 'my'])
                ->and($item['confidence']['label'])->toBeIn(['HIGH', 'MEDIUM', 'LOW']);
        }
    }
});

test('an unknown hero is refused', function () {
    app(RecommendationEngine::class)->recommend($this->version, $this->heroes[0], [], ['ZZZZ']);
})->throws(InvalidArgumentException::class);
