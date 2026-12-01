<?php

namespace App\Policies;

use App\Models\User;

class SettingPolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->allows($user);
    }

    public function update(?User $user, mixed $setting = null): bool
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
