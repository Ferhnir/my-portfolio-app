<?php

namespace App\Policies;

use App\Models\CompletedTask;
use App\Models\User;

class CompletedTaskPolicy
{
    public function create(?User $user): bool
    {
        return $this->allows($user);
    }

    public function update(?User $user, CompletedTask $completedTask): bool
    {
        return $this->allows($user);
    }

    public function delete(?User $user, CompletedTask $completedTask): bool
    {
        return $this->allows($user);
    }

    /**
     * Any logged-in user is allowed. Replace the body with a Spatie permission check.
     */
    private function allows(?User $user): bool
    {
        return $user !== null;
    }
}
