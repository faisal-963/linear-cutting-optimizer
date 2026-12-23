<?php

namespace App\Policies;

use App\Models\CuttingPlan;
use App\Models\User;

class CuttingPlanPolicy
{
    /** Plans are private to the user who saved them. */
    public function view(User $user, CuttingPlan $plan): bool
    {
        return $plan->user_id === $user->id;
    }

    public function update(User $user, CuttingPlan $plan): bool
    {
        return $this->view($user, $plan);
    }

    public function delete(User $user, CuttingPlan $plan): bool
    {
        return $this->view($user, $plan);
    }
}
