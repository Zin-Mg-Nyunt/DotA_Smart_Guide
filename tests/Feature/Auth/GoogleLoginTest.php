<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(function () {
    config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
});

function fakeGoogle(string $email = 'aung@example.com', bool $verified = true, string $id = 'google-1'): void
{
    $google = (new GoogleUser)
        ->setRaw(['email_verified' => $verified])
        ->map(['id' => $id, 'name' => 'Aung', 'email' => $email, 'avatar' => 'https://example.com/a.png']);

    Socialite::fake('google', $google);
}

test('a new Google user gets a verified account', function () {
    fakeGoogle('Aung@Example.com');

    $this->get(route('google.callback'))->assertRedirect(route('home'));

    $user = User::query()->sole();
    expect($user->email)->toBe('aung@example.com')
        ->and($user->google_id)->toBe('google-1')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->last_login_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('sign-in returns to the page the guest asked for', function () {
    fakeGoogle();

    $this->get(route('match.show'))->assertRedirect(route('login'));

    $this->get(route('google.callback'))->assertRedirect(route('match.show'));
});

test('a verified account with the same email is linked and keeps its password', function () {
    $user = User::factory()->create(['email' => 'aung@example.com']);
    fakeGoogle();

    $this->get(route('google.callback'));

    expect(User::query()->count())->toBe(1)
        ->and($user->fresh()->google_id)->toBe('google-1')
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('linking an unverified account discards its password and sessions', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->unverified()->create(['email' => 'aung@example.com']);
    DB::table('sessions')->insert(['id' => 'attacker', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    fakeGoogle();

    $this->get(route('google.callback'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $user->fresh()->password))->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'attacker')->exists())->toBeFalse();
});

test('an email Google has not verified is not linked or registered', function () {
    $user = User::factory()->create(['email' => 'aung@example.com']);
    fakeGoogle(verified: false);

    $this->get(route('google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    expect($user->fresh()->google_id)->toBeNull()->and(User::query()->count())->toBe(1);
    $this->assertGuest();
});

test('a declined or broken callback goes back to the login page', function () {
    $this->get(route('google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('Google login is off without credentials', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('google.redirect'))->assertNotFound();
    $this->get(route('login'))->assertInertia(fn ($page) => $page->where('googleEnabled', false));
});

test('registration is rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), [])->assertStatus(302);
    }

    $this->post(route('register.store'), [])->assertTooManyRequests();
});
