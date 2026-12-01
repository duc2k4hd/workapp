<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WeeklyPlan;

class WeeklyPlanPolicy
{
    public function view(User $user, WeeklyPlan $weeklyPlan): bool
    {
        return $weeklyPlan->user_id === $user->id;
    }

    public function update(User $user, WeeklyPlan $weeklyPlan): bool
    {
        return $weeklyPlan->user_id === $user->id;
    }
}
