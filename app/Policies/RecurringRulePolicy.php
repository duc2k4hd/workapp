<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RecurringRule;
use App\Models\User;

class RecurringRulePolicy
{
    public function view(User $user, RecurringRule $rule): bool
    {
        return $rule->user_id === $user->id;
    }

    public function update(User $user, RecurringRule $rule): bool
    {
        return $rule->user_id === $user->id;
    }

    public function delete(User $user, RecurringRule $rule): bool
    {
        return $rule->user_id === $user->id;
    }
}
