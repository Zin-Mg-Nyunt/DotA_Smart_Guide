<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dota:make-admin')]
#[Description('Give admin access to the verified accounts listed in ADMIN_EMAILS')]
class MakeAdminCommand extends Command
{
    public function handle(): int
    {
        /** @var list<string> $emails */
        $emails = config('dota.admin_emails');

        if ($emails === []) {
            $this->components->error('ADMIN_EMAILS is empty.');

            return self::FAILURE;
        }

        foreach ($emails as $email) {
            $user = User::query()->where('email', mb_strtolower($email))->first();

            if ($user === null) {
                $this->components->warn("{$email}: no account; sign up first.");
            } elseif (! $user->hasVerifiedEmail()) {
                // Anyone can register an address they do not own.
                $this->components->warn("{$email}: the email is not verified.");
            } else {
                $user->forceFill(['is_admin' => true])->save();
                $this->components->info("{$email} is an admin.");
            }
        }

        return self::SUCCESS;
    }
}
