<?php

namespace App\Policies;

use App\Models\Feedback;
use App\Models\User;

/**
 * HLD section 3.2. Guests are denied because the user argument is required.
 */
class FeedbackPolicy
{
    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return $user->is_admin;
    }
}
