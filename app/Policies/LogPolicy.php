<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class LogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ActivityLog $log): bool
    {
        if ($log->user_id !== null && (int) $log->user_id === (int) $user->id) {
            return true;
        }

        if ($log->project_id) {
            $project = $log->project;

            return $project && (int) $project->user_id === (int) $user->id;
        }

        return false;
    }

    public function revert(User $user, ActivityLog $log): bool
    {
        return $this->view($user, $log) && $log->is_reversible;
    }
}
