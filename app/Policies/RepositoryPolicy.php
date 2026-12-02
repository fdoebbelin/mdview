<?php

namespace App\Policies;

use App\Models\Repository;
use App\Models\User;

/**
 * Auto-discovered for App\Models\Repository.
 *
 * Current model: public repositories for everyone, private ones for every
 * logged-in user, management for admins. Per-user/group access is on the
 * roadmap (docs/ROADMAP.md, M5).
 */
class RepositoryPolicy
{
    public function view(?User $user, Repository $repository): bool
    {
        return $repository->isPublic() || $user !== null;
    }

    public function manage(User $user): bool
    {
        return $user->is_admin;
    }
}
