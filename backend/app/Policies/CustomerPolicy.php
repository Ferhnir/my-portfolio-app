<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $this->allows($user);
    }

    public function view(mixed $user, Customer $customer): bool
    {
        return $this->allows($user);
    }

    public function create(mixed $user): bool
    {
        return $this->allows($user);
    }

    public function update(mixed $user, Customer $customer): bool
    {
        return $this->allows($user);
    }

    public function delete(mixed $user, Customer $customer): bool
    {
        return $this->allows($user);
    }

    /**
     * Portfolio owners only — never customer portal tokens.
     */
    private function allows(mixed $user): bool
    {
        return $user instanceof User;
    }
}
