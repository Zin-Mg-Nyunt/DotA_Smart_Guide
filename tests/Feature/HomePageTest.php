<?php

use App\Models\GameVersion;
use App\Models\Hero;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

test('the example falls back to short labels before any data is imported', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->has('example.phases', 4)
        ->where('example.sentinel.0', ['name' => 'DR', 'short' => 'DR', 'icon' => null]));
});

test('the example shows names and icons from the data', function () {
    $icons = sys_get_temp_dir().'/dota-home-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();

    $version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
    $hero = Hero::query()->forVersion($version)->firstOrFail();
    $hero->forceFill(['hero_code' => 'Nbrn', 'icon_path' => 'icons/heroes/x.png'])->save();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('example.sentinel.0', ['name' => $hero->name, 'short' => 'DR', 'icon' => '/icons/heroes/x.png']));

    File::deleteDirectory($icons);
});
