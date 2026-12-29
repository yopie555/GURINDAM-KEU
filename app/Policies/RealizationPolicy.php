<?php

namespace App\Policies;

use App\Domain\Realization\Models\Realization;
use App\Models\User;

class RealizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('realization.view');
    }

    public function view(User $user, Realization $realization): bool
    {
        return $user->hasPermission('realization.view') && $user->canAccessOpd($realization->opd_id);
    }

    public function create(User $user, string $opdId): bool
    {
        return $user->hasPermission('realization.manage') && $user->canAccessOpd($opdId);
    }

    public function requestCorrection(User $user, Realization $realization): bool
    {
        return $user->hasPermission('realization.manage') && $user->canAccessOpd($realization->opd_id);
    }

    public function approveCorrection(User $user, Realization $realization): bool
    {
        return $user->hasPermission('realization.approve') && $user->canAccessOpd($realization->opd_id);
    }
}
