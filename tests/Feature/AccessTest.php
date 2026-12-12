<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

$registeredAbilities = ['view-build-recommendations', 'use-match-mode', 'compare-heroes'];

test('public sections are open to guests', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'heroes.index', 'items.index']);

test('guests are sent to login and back from registered-only pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($route));
})->with(['match.show', 'compare.show']);

test('unverified users are sent to the verification page', function (string $route) {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route($route))
        ->assertRedirect(route('verification.notice'));
})->with(['match.show', 'compare.show']);

test('verified users can open registered-only pages', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertOk();
})->with(['match.show', 'compare.show']);

test('registered-only abilities require a verified account', function (string $ability) {
    expect(Gate::allows($ability))->toBeFalse()
        ->and(Gate::forUser(User::factory()->unverified()->create())->allows($ability))->toBeFalse()
        ->and(Gate::forUser(User::factory()->create())->allows($ability))->toBeTrue();
})->with($registeredAbilities);

test('only admins have admin access', function () {
    expect(Gate::allows('access-admin'))->toBeFalse()
        ->and(Gate::forUser(User::factory()->create())->allows('access-admin'))->toBeFalse()
        ->and(Gate::forUser(User::factory()->admin()->create())->allows('access-admin'))->toBeTrue();
});

test('abilities are shared with the page as UI hints', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('auth.user', null)
        ->where('auth.can.useMatchMode', false)
    );

    $this->actingAs(User::factory()->create())->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('auth.can.useMatchMode', true)
        ->where('auth.can.accessAdmin', false)
        ->missing('auth.user.password')
        ->missing('auth.user.google_id')
    );
});
