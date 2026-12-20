<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CadColorStandard;
use App\Models\Comment;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Support\RgbHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectActions
{
    public function __construct(
        protected ActivityLogger $logger
    ) {}

    /**
     * Create a new project cloned from the active Master Template (13 phases / 142 tasks).
     */
    public function createFromMasterTemplate(User $user, array $attributes): Project
    {
        // Safety net: ensure base Master Template & CAD standards exist even on fresh deployments
        if (PhaseTemplate::where('is_active', true)->count() === 0) {
            app(\Database\Seeders\CadStandardSeeder::class)->run();
            app(\Database\Seeders\TemplateChecklistSeeder::class)->run();
        }

        return DB::transaction(function () use ($user, $attributes) {
            $defaultCustomFields = $user->getPreference('default_custom_fields', []);
            if (empty($defaultCustomFields)) {
                $defaultCustomFields = [
                    ['id' => 'area_m2', 'label' => 'Área construcción (m²)', 'type' => 'numero', 'value' => ''],
                    ['id' => 'permiso_municipal', 'label' => 'Permiso municipal', 'type' => 'texto', 'value' => ''],
                    ['id' => 'repositorio_cad', 'label' => 'Carpeta CAD / Drive', 'type' => 'enlace', 'value' => ''],
                ];
            }

            $project = Project::create([
                'user_id' => $user->id,
                'name' => $attributes['name'],
                'client_name' => $attributes['client_name'] ?? null,
                'location' => $attributes['location'] ?? null,
                'base_scale' => $attributes['base_scale'] ?? '1:50',
                'due_date' => $attributes['due_date'] ?? null,
                'responsible' => $attributes['responsible'] ?? $user->name,
                'revision' => $attributes['revision'] ?? 'Rev. 0',
                'status' => $attributes['status'] ?? 'en_progreso',
                'notes_markdown' => $attributes['notes_markdown'] ?? null,
                'custom_fields' => $attributes['custom_fields'] ?? $defaultCustomFields,
                'sort_order' => (Project::where('user_id', $user->id)->max('sort_order') ?? 0) + 1,
            ]);

            $templates = PhaseTemplate::query()
                ->where('is_active', true)
                ->with(['activeTasks'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($templates as $pIndex => $phaseTemplate) {
                $phase = ProjectPhase::create([
                    'project_id' => $project->id,
                    'code' => $phaseTemplate->code,
                    'name' => $phaseTemplate->name,
                    'color_hex' => $phaseTemplate->color_hex,
                    'sort_order' => $pIndex,
                ]);

                foreach ($phaseTemplate->activeTasks as $tIndex => $taskTemplate) {
                    $tokens = $taskTemplate->rgb_tokens ?: RgbHelper::extractFromText($taskTemplate->title);

                    ProjectTask::create([
                        'project_phase_id' => $phase->id,
                        'title' => $taskTemplate->title,
                        'is_completed' => false,
                        'priority' => 'normal',
                        'scale' => $taskTemplate->default_scale,
                        'notes_markdown' => $taskTemplate->notes,
                        'labels' => [],
                        'rgb_tokens' => $tokens,
                        'sort_order' => $tIndex,
                    ]);
                }
            }

            $this->logger->log(
                action: 'created',
                subject: $project,
                subjectLabel: $project->name,
                newValues: ['name' => $project->name, 'status' => $project->status, 'base_scale' => $project->base_scale],
                projectId: $project->id,
                isReversible: false,
                userId: $user->id,
            );

            return $project;
        });
    }

    /**
     * Duplicate an existing project (phases + tasks structure, optionally preserving checks).
     */
    public function duplicateProject(Project $source, User $user, ?string $newName = null, bool $copyCompletion = false): Project
    {
        return DB::transaction(function () use ($source, $user, $newName, $copyCompletion) {
            $clone = Project::create([
                'user_id' => $user->id,
                'name' => $newName ?: $source->name.' (Copia)',
                'client_name' => $source->client_name,
                'location' => $source->location,
                'base_scale' => $source->base_scale,
                'due_date' => $source->due_date,
                'responsible' => $source->responsible,
                'revision' => $source->revision,
                'status' => 'en_progreso',
                'notes_markdown' => $source->notes_markdown,
                'custom_fields' => $source->custom_fields,
                'sort_order' => (Project::where('user_id', $user->id)->max('sort_order') ?? 0) + 1,
            ]);

            $source->load(['phases.tasks']);

            foreach ($source->phases as $phase) {
                $newPhase = ProjectPhase::create([
                    'project_id' => $clone->id,
                    'code' => $phase->code,
                    'name' => $phase->name,
                    'color_hex' => $phase->color_hex,
                    'notes_markdown' => $phase->notes_markdown,
                    'sort_order' => $phase->sort_order,
                ]);

                foreach ($phase->tasks as $task) {
                    ProjectTask::create([
                        'project_phase_id' => $newPhase->id,
                        'title' => $task->title,
                        'is_completed' => $copyCompletion ? $task->is_completed : false,
                        'completed_at' => ($copyCompletion && $task->is_completed) ? now() : null,
                        'priority' => $task->priority,
                        'scale' => $task->scale,
                        'notes_markdown' => $task->notes_markdown,
                        'labels' => $task->labels ?? [],
                        'rgb_tokens' => $task->rgb_tokens ?? [],
                        'sort_order' => $task->sort_order,
                    ]);
                }
            }

            $this->logger->log(
                action: 'duplicated',
                subject: $clone,
                subjectLabel: $clone->name,
                oldValues: ['source_project_id' => $source->id, 'source_name' => $source->name],
                newValues: ['name' => $clone->name],
                projectId: $clone->id,
                userId: $user->id,
            );

            return $clone;
        });
    }

    /**
     * Toggle a single task completion state and log immutably.
     */
    public function toggleTask(ProjectTask $task, ?bool $forceState = null): ActivityLog
    {
        return DB::transaction(function () use ($task, $forceState) {
            $old = (bool) $task->is_completed;
            $new = $forceState ?? ! $old;

            $task->is_completed = $new;
            $task->completed_at = $new ? now() : null;
            $task->save();

            $projectId = $task->phase()->withTrashed()->value('project_id');

            return $this->logger->log(
                action: 'toggled',
                subject: $task,
                subjectLabel: $task->title,
                oldValues: ['is_completed' => $old],
                newValues: ['is_completed' => $new],
                projectId: $projectId,
                isReversible: true,
            );
        });
    }

    /**
     * Bulk toggle tasks (used for drag-to-check, whole-phase toggle, or Shift+Click batch).
     * All entries share a single batch_uuid so Ctrl+Z reverts the whole batch atomically.
     *
     * @param  list<int>  $taskIds
     */
    public function bulkToggleTasks(array $taskIds, bool $targetState, int $projectId, string $label = 'Selección múltiple'): ?string
    {
        if (empty($taskIds)) {
            return null;
        }

        return DB::transaction(function () use ($taskIds, $targetState, $projectId, $label) {
            $tasks = ProjectTask::query()
                ->whereIn('id', $taskIds)
                ->whereHas('phase', fn ($q) => $q->where('project_id', $projectId))
                ->get();

            $changed = [];
            foreach ($tasks as $task) {
                $old = (bool) $task->is_completed;
                if ($old === $targetState) {
                    continue;
                }
                $task->is_completed = $targetState;
                $task->completed_at = $targetState ? now() : null;
                $task->save();
                $changed[] = ['id' => $task->id, 'title' => $task->title, 'old' => $old, 'new' => $targetState];
            }

            if (empty($changed)) {
                return null;
            }

            $batchUuid = (string) Str::uuid();

            $this->logger->log(
                action: 'bulk_toggled',
                subject: ProjectTask::class,
                subjectLabel: "{$label} (".count($changed).' tareas)',
                oldValues: ['items' => array_map(fn ($c) => ['id' => $c['id'], 'is_completed' => $c['old']], $changed)],
                newValues: ['items' => array_map(fn ($c) => ['id' => $c['id'], 'is_completed' => $c['new']], $changed), 'target_state' => $targetState],
                projectId: $projectId,
                isReversible: true,
                batchUuid: $batchUuid,
                subjectId: null,
            );

            return $batchUuid;
        });
    }

    /**
     * Toggle all tasks in a phase using one batch_uuid.
     */
    public function togglePhase(ProjectPhase $phase, bool $targetState): ?string
    {
        $ids = $phase->tasks()->pluck('id')->all();

        return $this->bulkToggleTasks($ids, $targetState, $phase->project_id, "Fase {$phase->code}");
    }

    /**
     * Revert a reversible ActivityLog entry by appending a NEW 'reverted' row (never mutating the original).
     *
     * @return array{ok: bool, message: string, log?: ActivityLog}
     */
    public function revertLog(ActivityLog $log): array
    {
        if (! $log->is_reversible) {
            return ['ok' => false, 'message' => 'Esta acción no es reversible.'];
        }

        if ($log->wasReverted()) {
            return ['ok' => false, 'message' => 'Esta acción ya fue revertida anteriormente.'];
        }

        return DB::transaction(function () use ($log) {
            // 1. Bulk toggle batch revert
            if ($log->action === 'bulk_toggled' && isset($log->old_values['items']) && is_array($log->old_values['items'])) {
                foreach ($log->old_values['items'] as $item) {
                    $task = ProjectTask::withTrashed()->find($item['id'] ?? null);
                    if ($task) {
                        $oldState = (bool) ($item['is_completed'] ?? false);
                        $task->is_completed = $oldState;
                        $task->completed_at = $oldState ? now() : null;
                        $task->save();
                    }
                }

                $revertLog = $this->logger->log(
                    action: 'reverted',
                    subject: $log->subject_type,
                    subjectLabel: 'Revertido: '.$log->subject_label,
                    oldValues: $log->new_values,
                    newValues: $log->old_values,
                    projectId: $log->project_id,
                    isReversible: false,
                    batchUuid: $log->batch_uuid,
                    revertedLogId: $log->id,
                    subjectId: $log->subject_id,
                );

                return ['ok' => true, 'message' => 'Check masivo revertido.', 'log' => $revertLog];
            }

            // 2. Restore trashed item
            if (in_array($log->action, ['trashed', 'comment_trashed', 'attachment_trashed'], true) && $log->subject_id) {
                $modelClass = $log->subject_type;
                if (class_exists($modelClass)) {
                    $model = $modelClass::withTrashed()->find($log->subject_id);
                    if ($model && method_exists($model, 'restore')) {
                        $model->restore();
                        $revertLog = $this->logger->log(
                            action: 'reverted',
                            subject: $model,
                            subjectLabel: 'Restaurado desde log: '.$log->subject_label,
                            oldValues: ['deleted' => true],
                            newValues: ['deleted' => false],
                            projectId: $log->project_id,
                            isReversible: false,
                            revertedLogId: $log->id,
                        );

                        return ['ok' => true, 'message' => 'Elemento restaurado.', 'log' => $revertLog];
                    }
                }

                return ['ok' => false, 'message' => 'El elemento ya no existe en papelera.'];
            }

            // 3. Revert field updates / single toggle / moved
            if (in_array($log->action, ['toggled', 'updated', 'moved', 'comment_updated'], true) && $log->subject_id && is_array($log->old_values)) {
                $modelClass = $log->subject_type;
                if (class_exists($modelClass)) {
                    $model = method_exists($modelClass, 'withTrashed')
                        ? $modelClass::withTrashed()->find($log->subject_id)
                        : $modelClass::find($log->subject_id);

                    if ($model) {
                        $currentValues = [];
                        foreach ($log->old_values as $k => $v) {
                            $currentValues[$k] = $model->getAttribute($k);
                            $model->setAttribute($k, $v);
                            if ($k === 'is_completed' && $model instanceof ProjectTask) {
                                $model->completed_at = $v ? now() : null;
                            }
                        }
                        $model->save();

                        $revertLog = $this->logger->log(
                            action: 'reverted',
                            subject: $model,
                            subjectLabel: 'Revertido: '.$log->subject_label,
                            oldValues: $currentValues,
                            newValues: $log->old_values,
                            projectId: $log->project_id,
                            isReversible: false,
                            revertedLogId: $log->id,
                        );

                        return ['ok' => true, 'message' => 'Cambio revertido correctamente.', 'log' => $revertLog];
                    }
                }
            }

            return ['ok' => false, 'message' => 'No se pudo revertir esta entrada.'];
        });
    }

    /**
     * Preview non-destructive sync from Master Template to an existing project.
     *
     * @return array{new_phases: int, new_tasks: int, updated_titles: int, items: list<array<string, string>>}
     */
    public function previewTemplateSync(Project $project): array
    {
        $templates = PhaseTemplate::query()->where('is_active', true)->with('activeTasks')->orderBy('sort_order')->get();
        $existingPhases = $project->phases()->with('tasks')->get()->keyBy(fn ($p) => mb_strtoupper(trim($p->code)));

        $newPhases = 0;
        $newTasks = 0;
        $items = [];

        foreach ($templates as $pt) {
            $key = mb_strtoupper(trim($pt->code));
            $phase = $existingPhases->get($key);

            if (! $phase) {
                $newPhases++;
                $items[] = ['type' => 'phase', 'label' => "Nueva fase: {$pt->code} — {$pt->name} ({$pt->activeTasks->count()} tareas)"];
                $newTasks += $pt->activeTasks->count();

                continue;
            }

            $existingTitles = $phase->tasks->map(fn ($t) => mb_strtolower(trim($t->title)))->all();
            foreach ($pt->activeTasks as $tt) {
                if (! in_array(mb_strtolower(trim($tt->title)), $existingTitles, true)) {
                    $newTasks++;
                    $items[] = ['type' => 'task', 'label' => "[{$pt->code}] Agregar: {$tt->title}"];
                }
            }
        }

        return [
            'new_phases' => $newPhases,
            'new_tasks' => $newTasks,
            'updated_titles' => 0,
            'items' => $items,
        ];
    }

    /**
     * Apply non-destructive sync (only adds missing phases/tasks, never deletes checks/notes/comments/photos).
     */
    public function syncTemplateToProject(Project $project): array
    {
        return DB::transaction(function () use ($project) {
            $templates = PhaseTemplate::query()->where('is_active', true)->with('activeTasks')->orderBy('sort_order')->get();
            $existingPhases = $project->phases()->with('tasks')->get()->keyBy(fn ($p) => mb_strtoupper(trim($p->code)));

            $addedPhases = 0;
            $addedTasks = 0;
            $maxPhaseOrder = $project->phases()->max('sort_order') ?? -1;

            foreach ($templates as $pt) {
                $key = mb_strtoupper(trim($pt->code));
                $phase = $existingPhases->get($key);

                if (! $phase) {
                    $maxPhaseOrder++;
                    $phase = ProjectPhase::create([
                        'project_id' => $project->id,
                        'code' => $pt->code,
                        'name' => $pt->name,
                        'color_hex' => $pt->color_hex,
                        'sort_order' => $maxPhaseOrder,
                    ]);
                    $addedPhases++;
                    $existingTitles = [];
                    $maxTaskOrder = -1;
                } else {
                    $existingTitles = $phase->tasks->map(fn ($t) => mb_strtolower(trim($t->title)))->all();
                    $maxTaskOrder = $phase->tasks->max('sort_order') ?? -1;
                }

                foreach ($pt->activeTasks as $tt) {
                    if (! in_array(mb_strtolower(trim($tt->title)), $existingTitles, true)) {
                        $maxTaskOrder++;
                        ProjectTask::create([
                            'project_phase_id' => $phase->id,
                            'title' => $tt->title,
                            'is_completed' => false,
                            'priority' => 'normal',
                            'scale' => $tt->default_scale,
                            'notes_markdown' => $tt->notes,
                            'labels' => [],
                            'rgb_tokens' => $tt->rgb_tokens ?: RgbHelper::extractFromText($tt->title),
                            'sort_order' => $maxTaskOrder,
                        ]);
                        $addedTasks++;
                    }
                }
            }

            $this->logger->log(
                action: 'synced',
                subject: $project,
                subjectLabel: "Sincronización Plantilla Maestra → {$project->name}",
                newValues: ['added_phases' => $addedPhases, 'added_tasks' => $addedTasks],
                projectId: $project->id,
            );

            return ['added_phases' => $addedPhases, 'added_tasks' => $addedTasks];
        });
    }
}
