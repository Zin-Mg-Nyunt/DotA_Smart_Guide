<?php

use App\Models\Feedback;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function someFeedback(array $attributes = []): Feedback
{
    return Feedback::forceCreate([
        'user_id' => User::factory()->create()->id,
        'target_type' => 'item',
        'target_code' => 'I001',
        'type' => 'wrong_data',
        'comment' => 'Wrong price',
        ...$attributes,
    ]);
}

test('admin pages are closed to guests and normal users', function () {
    $feedback = someFeedback();

    foreach ([route('admin.stats'), route('admin.feedback.index')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    $this->actingAs(User::factory()->create());

    $this->get(route('admin.stats'))->assertForbidden();
    $this->get(route('admin.feedback.index'))->assertForbidden();
    $this->patch(route('admin.feedback.update', $feedback), ['status' => 'fixed'])->assertForbidden();

    expect($feedback->fresh()->status)->toBe('new');
});

test('the stats count users and feedback', function () {
    User::factory()->unverified()->create();
    User::factory()->create()->forceFill(['google_id' => 'g-1'])->save();
    someFeedback(['status' => 'fixed']);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.stats'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Stats')
            ->where('users', ['total' => 4, 'verified' => 3, 'unverified' => 1, 'google' => 1, 'email' => 3])
            ->where('feedback.fixed', 1)
            ->where('feedback.new', 0)
            ->has('newUsers.day', 14)
            ->has('newUsers.week', 8)
            ->has('newUsers.month', 6)
            ->where('newUsers.day.13.count', 4));
});

test('the inbox filters by status', function () {
    someFeedback(['status' => 'fixed']);
    someFeedback(['comment' => 'Still new']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.feedback.index', ['status' => 'new']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Feedback')
            ->has('feedback.data', 1)
            ->where('feedback.data.0.comment', 'Still new'));
});

test('an admin changes the status and adds a note', function () {
    $feedback = someFeedback();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.feedback.update', $feedback), ['status' => 'reviewed', 'admin_note' => 'Checked'])
        ->assertSessionHasNoErrors();

    expect($feedback->fresh())->status->toBe('reviewed')->admin_note->toBe('Checked');

    $this->patch(route('admin.feedback.update', $feedback), ['status' => 'deleted'])->assertSessionHasErrors('status');
});

test('make-admin promotes verified accounts only', function () {
    $verified = User::factory()->create(['email' => 'owner@example.com']);
    $unverified = User::factory()->unverified()->create(['email' => 'other@example.com']);
    $unlisted = User::factory()->create();
    config(['dota.admin_emails' => ['Owner@example.com', 'other@example.com', 'nobody@example.com']]);

    $this->artisan('dota:make-admin')->assertSuccessful();

    expect($verified->fresh()->is_admin)->toBeTrue()
        ->and($unverified->fresh()->is_admin)->toBeFalse()
        ->and($unlisted->fresh()->is_admin)->toBeFalse();
});

test('the privacy page is public', function () {
    $this->get(route('privacy'))->assertOk();
});
