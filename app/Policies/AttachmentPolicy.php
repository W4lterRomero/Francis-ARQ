<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\SiteItem;
use App\Models\SitePin;
use App\Models\User;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        if ((int) $attachment->user_id === (int) $user->id) {
            return true;
        }

        $attachable = $attachment->attachable()->withTrashed()->first();
        if ($attachable instanceof ProjectTask) {
            $project = $attachable->phase()->withTrashed()->first()?->project()->withTrashed()->first();

            return $project && (int) $project->user_id === (int) $user->id;
        }
        if ($attachable instanceof ProjectPhase || $attachable instanceof SiteItem || $attachable instanceof SitePin) {
            $project = $attachable->project()->withTrashed()->first();

            return $project && (int) $project->user_id === (int) $user->id;
        }

        return false;
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }

    public function restore(User $user, Attachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }

    public function forceDelete(User $user, Attachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }
}
