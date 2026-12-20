<?php

namespace App\Policies;

use App\Models\ProjectTask;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, ProjectTask $task): bool
    {
        $project = $task->phase()->withTrashed()->first()?->project()->withTrashed()->first();

        return $project && (int) $project->user_id === (int) $user->id;
    }

    public function update(User $user, ProjectTask $task): bool
    {
        return $this->view($user, $task);
    }

    public function delete(User $user, ProjectTask $task): bool
    {
        return $this->view($user, $task);
    }

    public function restore(User $user, ProjectTask $task): bool
    {
        return $this->view($user, $task);
    }

    public function forceDelete(User $user, ProjectTask $task): bool
    {
        return $this->view($user, $task);
    }
}
