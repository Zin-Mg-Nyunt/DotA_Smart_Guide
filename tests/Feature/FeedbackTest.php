<?php

use App\Models\Feedback;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->icons = sys_get_temp_dir().'/dota-feedback-'.bin2hex(random_bytes(6));
    config(['dota.icons_path' => $this->icons]);
    $this->artisan('dota:import', ['--path' => database_path('sample-data')])->assertSuccessful();

    $this->version = GameVersion::query()->where('code', '6.83se')->firstOrFail();
    $this->heroes = Hero::query()->forVersion($this->version)->orderBy('hero_code')->pluck('hero_code')->all();
    $this->item = Item::query()->forVersion($this->version)->listed()->orderBy('item_code')->firstOrFail();
});

afterEach(function () {
    File::deleteDirectory($this->icons);
});

/** @return array<string, mixed> */
function feedbackInput(string $type, string $code, array $extra = []): array
{
    return [
        'game_version' => '6.83se',
        'target_type' => $type,
        'target_code' => $code,
        'type' => 'wrong_data',
        'comment' => 'The price is wrong.',
        ...$extra,
    ];
}

test('guests and unverified users cannot send feedback', function () {
    $this->post(route('feedback.store'), feedbackInput('item', $this->item->item_code))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('feedback.store'), feedbackInput('item', $this->item->item_code))
        ->assertRedirect(route('verification.notice'));

    expect(Feedback::query()->count())->toBe(0);
});

test('feedback is stored with a snapshot of its target', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/items')
        ->post(route('feedback.store'), feedbackInput('item', $this->item->item_code, ['context' => ['page_url' => '/items']]))
        ->assertRedirect('/items')
        ->assertSessionHasNoErrors();

    $feedback = Feedback::query()->sole();
    expect($feedback->user_id)->toBe($user->id)
        ->and($feedback->status)->toBe('new')
        ->and($feedback->game_version_id)->toBe($this->version->id)
        ->and($feedback->context)->toMatchArray(['target_name' => $this->item->name, 'page_url' => '/items', 'locale' => 'my'])
        ->and($feedback->context['dataset'])->toHaveKey('import_id');
});

test('feedback on a match result keeps the lineup and the result', function () {
    [$me, $ally, $enemy] = $this->heroes;

    $this->actingAs(User::factory()->create())
        ->post(route('feedback.store'), feedbackInput('match_item', $this->item->item_code, [
            'context' => ['lineup' => ['me' => $me, 'allies' => [$ally], 'enemies' => [$enemy]]],
        ]))
        ->assertSessionHasNoErrors();

    $context = Feedback::query()->sole()->context;
    expect($context['lineup']['me'])->toBe($me)
        ->and($context['result']['build'])->toHaveKeys(['START', 'EARLY', 'CORE', 'LATE']);
});

test('the target must exist in the data', function (string $type, string $code) {
    $this->actingAs(User::factory()->create())
        ->post(route('feedback.store'), feedbackInput($type, $code, [
            'context' => ['lineup' => ['me' => $this->heroes[0], 'enemies' => [$this->heroes[1]]]],
        ]))
        ->assertSessionHasErrors('target_code');

    expect(Feedback::query()->count())->toBe(0);
})->with([
    ['item', 'XXXX'],
    ['hero', 'XXXX'],
    ['ability', 'XXXX'],
    ['build_item', 'XXXX/CORE/0'],
    ['matchup', 'XXXX/YYYY'],
    ['match_threat', 'NOT_A_THREAT'],
]);

test('invalid feedback is rejected', function (array $change, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('feedback.store'), [...feedbackInput('item', $this->item->item_code), ...$change])
        ->assertSessionHasErrors($field);
})->with([
    'no comment' => [['comment' => ''], 'comment'],
    'long comment' => [['comment' => str_repeat('a', 1001)], 'comment'],
    'unknown type' => [['type' => 'spam'], 'type'],
    'unknown target type' => [['target_type' => 'user'], 'target_type'],
    'match without lineup' => [['target_type' => 'match_item'], 'context.lineup'],
]);

test('a user can send ten reports an hour', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->post(route('feedback.store'), feedbackInput('item', $this->item->item_code));
    }

    $this->actingAs($user)
        ->post(route('feedback.store'), feedbackInput('item', $this->item->item_code))
        ->assertSessionHasErrors('comment');

    expect(Feedback::query()->count())->toBe(10);
});

test('the flag link brings a guest back after logging in', function () {
    $url = route('feedback.create', ['from' => '/heroes']);
    $user = User::factory()->create();

    $this->get($url)->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($url);
    $this->get($url)->assertRedirect('/heroes');
});

test('the flag link never leaves the app', function (string $from) {
    $this->actingAs(User::factory()->create())
        ->get(route('feedback.create', ['from' => $from]))
        ->assertRedirect('/');
})->with(['https://evil.example', '//evil.example', '/\\evil.example', 'items']);
