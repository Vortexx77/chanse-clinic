<?php

namespace App\Policies;

use App\Models\User;

class VisitRequestPolicy
{
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
