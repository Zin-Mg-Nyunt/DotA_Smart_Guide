<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('visitors start in Burmese on the default map version', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('locale', 'my')
        ->where('gameVersion', '6.83se')
        ->has('gameVersions', 2)
    );
});

test('a guest choice is kept in the session', function () {
    $this->post(route('preferences.store'), ['locale' => 'en'])->assertSessionHasNoErrors();
    $this->post(route('preferences.store'), ['game_version' => '6.78c-ai-1.4e']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('locale', 'en')
        ->where('gameVersion', '6.78c-ai-1.4e')
    );
});

test('a user choice is saved to the account and beats the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('preferences.store'), [
        'locale' => 'en',
        'game_version' => '6.78c-ai-1.4e',
    ]);

    expect($user->refresh())
        ->locale->toBe('en')
        ->game_version->toBe('6.78c-ai-1.4e');

    $this->withSession(['locale' => 'my', 'game_version' => '6.83se'])
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('gameVersion', '6.78c-ai-1.4e')
        );
});

test('unsupported values are rejected', function (array $input, string $field) {
    $this->post(route('preferences.store'), $input)->assertSessionHasErrors($field);
})->with([
    'unknown language' => [['locale' => 'fr'], 'locale'],
    'unknown version' => [['game_version' => '7.00'], 'game_version'],
    'nothing to change' => [[], 'locale'],
]);
