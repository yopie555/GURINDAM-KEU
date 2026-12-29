<?php

namespace App\Policies;

use App\Domain\Import\Models\ImportBatch;
use App\Models\User;

class ImportBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('import.view');
    }

    public function view(User $user, ImportBatch $batch): bool
    {
        if (! $user->hasPermission('import.view')) {
            return false;
        }

        if ($batch->opd_id !== null && ! $user->canAccessOpd($batch->opd_id)) {
            return false;
        }

        return $user->hasGlobalOpdAccess() || $batch->uploaded_by === $user->id || ($batch->opd_id !== null && $user->canAccessOpd($batch->opd_id));
    }

    public function upload(User $user, ?string $opdId = null): bool
    {
        if (! $user->hasPermission('import.upload')) {
            return false;
        }

        if ($opdId !== null) {
            return $user->canAccessOpd($opdId);
        }

        return $user->hasGlobalOpdAccess();
    }

    public function manage(User $user, ImportBatch $batch): bool
    {
        if (! $user->hasPermission('import.upload')) {
            return false;
        }

        return $batch->opd_id ? $user->canAccessOpd($batch->opd_id) : ($user->hasGlobalOpdAccess() || $batch->uploaded_by === $user->id);
    }

    public function approve(User $user, ImportBatch $batch): bool
    {
        return $user->hasPermission('import.approve')
            && ($batch->opd_id === null || $user->canAccessOpd($batch->opd_id))
            && $batch->status === ImportBatch::STATUS_SUBMITTED;
    }
}
