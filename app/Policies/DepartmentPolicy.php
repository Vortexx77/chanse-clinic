<?php

namespace App\Policies;

use App\Models\User;

class DepartmentPolicy
{
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
