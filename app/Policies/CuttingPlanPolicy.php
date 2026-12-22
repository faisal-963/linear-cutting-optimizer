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
}
