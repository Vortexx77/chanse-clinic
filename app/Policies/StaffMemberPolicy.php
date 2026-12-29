<?php

namespace App\Policies;

use App\Models\User;

class StaffMemberPolicy
{
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
