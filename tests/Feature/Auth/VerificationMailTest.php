<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;

test('the verification mail is written in the current locale', function (string $locale, string $subject) {
    app()->setLocale($locale);
    $user = User::factory()->unverified()->create(['name' => 'Visit spam.example']);

    $mail = (new VerifyEmail)->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toStartWith($subject)
        ->and($html)->toContain(__('mail.verify.action'))
        ->toContain('/email/verify/'.$user->id.'/')
        ->not->toContain('spam.example');
})->with([
    ['my', 'သင့် email ကို အတည်ပြုပါ'],
    ['en', 'Verify your email'],
]);
