<?php

namespace App\Domain\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as GoogleUser;

/**
 * Finds or creates the account behind a Google sign-in (HLD section 3.3).
 */
final class GoogleAccountLinker
{
    /**
     * Returns null when Google does not vouch for the email address and the
     * Google account is not linked yet.
     */
    public function resolve(GoogleUser $google): ?User
    {
        $linked = User::query()->where('google_id', $google->getId())->first();

        if ($linked !== null) {
            return $this->save($linked, $google);
        }

        $email = Str::lower((string) $google->getEmail());

        if ($email === '' || ($google->user['email_verified'] ?? false) !== true) {
            return null;
        }

        return DB::transaction(function () use ($google, $email): User {
            $user = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user === null) {
                $user = new User(['name' => $this->name($google), 'email' => $email, 'password' => Str::password(40)]);
            } elseif (! $user->hasVerifiedEmail()) {
                $this->discardUnprovenCredentials($user);
            }

            $user->forceFill([
                'google_id' => $google->getId(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            return $this->save($user, $google);
        });
    }

    /**
     * Nobody proved they own the address of an unverified account, so it may
     * have been registered by someone else: its password and sessions must not
     * survive the link.
     */
    private function discardUnprovenCredentials(User $user): void
    {
        $user->forceFill(['password' => Str::password(40), 'remember_token' => Str::random(60)]);

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->where('user_id', $user->id)->delete();
        }
    }

    private function save(User $user, GoogleUser $google): User
    {
        $user->forceFill(['avatar_url' => $google->getAvatar()])->save();

        return $user;
    }

    private function name(GoogleUser $google): string
    {
        return Str::limit($google->getName() ?: Str::before((string) $google->getEmail(), '@'), 255, '');
    }
}
