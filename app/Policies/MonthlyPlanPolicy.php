<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MonthlyPlan;
use App\Models\User;

class MonthlyPlanPolicy
{
    public function view(User $user, MonthlyPlan $monthlyPlan): bool
    {
        return $monthlyPlan->user_id === $user->id;
    }

    public function update(User $user, MonthlyPlan $monthlyPlan): bool
    {
        return $monthlyPlan->user_id === $user->id;
    }
}
