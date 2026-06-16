<?php

namespace App\Support;

use App\AppRole;
use App\Models\User;

class RoleWorkspaceRedirector
{
    public function pathFor(User $user): string
    {
        return $this->rolePathFor($user) ?? route('dashboard', absolute: false);
    }

    public function rolePathFor(User $user): ?string
    {
        if ($user->hasRole(AppRole::Admin) || $user->hasRole(AppRole::Chair)) {
            return route('rec.chair.dashboard', absolute: false);
        }

        if ($user->hasRole(AppRole::Reviewer)) {
            return route('rec.reviewer.assignments.index', absolute: false);
        }

        return null;
    }
}
