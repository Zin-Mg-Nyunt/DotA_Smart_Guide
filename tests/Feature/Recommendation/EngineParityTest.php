<?php

use App\Domain\Recommendation\RecommendationEngine;
use App\Models\GameVersion;
use Illuminate\Support\Facades\File;

/*
 * The PHP engine must give exactly the output of the reference engine on the
 * worked lineups of the package (examples-<v>.json). These need the full
 * package at DOTA_DATA_PATH, which is not in the repository.
 */
beforeEach(function () {
    $this->package = (string) config('dota.data_path');

    if (! File::exists($this->package.'/APP-DATA-MANIFEST.json')) {
        $this->markTestSkipped('The full data package is not at DOTA_DATA_PATH.');
    }

    $this->icons = sys_get_temp_dir().'/dota-parity-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
});

afterEach(function () {
    if (isset($this->icons)) {
        File::deleteDirectory($this->icons);
    }
});

test('every worked lineup gives the reference output', function () {
    $this->artisan('dota:import', ['--path' => $this->package])->assertSuccessful();
    $engine = app(RecommendationEngine::class);
    $checked = 0;

    foreach (['6.78c-ai-1.4e', '6.83se'] as $code) {
        $version = GameVersion::query()->where('code', $code)->firstOrFail();
        $file = "{$this->package}/04-BUILD-KNOWLEDGE/in-game-recommendation/examples-{$code}.json";

        foreach (json_decode(File::get($file), true, 512, JSON_THROW_ON_ERROR)['examples'] as $index => $example) {
            $input = $example['input'];
            $result = $engine->recommend($version, $input['me'], $input['allies'], $input['enemies'])->toArray();

            // Through JSON, as the examples were written, so 3 and 3.0 compare alike.
            expect(json_decode(json_encode($result), true))->toEqual($example['output'], "{$code} example {$index}");
            $checked++;
        }
    }

    expect($checked)->toBe(24);
})->group('full-data');
