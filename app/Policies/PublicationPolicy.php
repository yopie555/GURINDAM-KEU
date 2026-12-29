<?php

namespace App\Policies;

use App\Domain\Publication\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('publication.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('publication.manage');
    }

    public function approve(User $user, Publication $publication): bool
    {
        return $user->hasPermission('publication.approve');
    }
}
