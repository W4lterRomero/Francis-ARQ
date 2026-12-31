<?php

namespace App\Services;

use App\Models\ActivityLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public function log(
        string $action,
        Model|string $subject,
        ?string $subjectLabel = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $projectId = null,
        bool $isReversible = false,
        ?string $batchUuid = null,
        ?int $revertedLogId = null,
        ?int $subjectId = null,
        ?int $userId = null,
        ?CarbonInterface $occurredAt = null,
    ): ActivityLog {
        $subjectType = $subject instanceof Model ? $subject::class : $subject;
        $resolvedSubjectId = $subject instanceof Model ? $subject->getKey() : $subjectId;

        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'project_id' => $projectId,
            'batch_uuid' => $batchUuid,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $resolvedSubjectId,
            'subject_label' => $subjectLabel ?? ($subject instanceof Model ? ($subject->name ?? $subject->title ?? class_basename($subject).' #'.$resolvedSubjectId) : class_basename($subjectType)),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'is_reversible' => $isReversible,
            'reverted_log_id' => $revertedLogId,
            'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
            'created_at' => $occurredAt ?? now(),
        ]);
    }
}
