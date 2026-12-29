<?php

namespace App\Policies;

use App\Domain\Budget\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('budget.view');
    }

    public function view(User $user, Budget $budget): bool
    {
        return $user->hasPermission('budget.view') && $user->canAccessOpd($budget->opd_id);
    }

    public function create(User $user, string $opdId): bool
    {
        return $user->hasPermission('budget.manage') && $user->canAccessOpd($opdId);
    }

    public function update(User $user, Budget $budget): bool
    {
        return $user->hasPermission('budget.manage')
            && $user->canAccessOpd($budget->opd_id)
            && in_array($budget->status, [Budget::STATUS_DRAFT, Budget::STATUS_REJECTED], true);
    }

    public function submit(User $user, Budget $budget): bool
    {
        return $user->hasPermission('budget.manage')
            && $user->canAccessOpd($budget->opd_id)
            && in_array($budget->status, [Budget::STATUS_DRAFT, Budget::STATUS_REJECTED], true);
    }

    public function approve(User $user, Budget $budget): bool
    {
        return $user->hasPermission('budget.approve')
            && $user->canAccessOpd($budget->opd_id)
            && $budget->status === Budget::STATUS_SUBMITTED;
    }
}
