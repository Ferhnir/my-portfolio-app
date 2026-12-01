<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->allows($user);
    }

    public function view(?User $user, Payment $payment): bool
    {
        return $this->allows($user);
    }

    public function create(?User $user): bool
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
