<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $account): bool
    {
        return $user->isAdmin() && ! $user->is($account);
    }
}
