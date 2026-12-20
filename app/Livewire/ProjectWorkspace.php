<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\CadColorStandard;
use App\Models\Comment;
use App\Models\Project;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Services\ActivityLogger;
use App\Services\ProjectActions;
use App\Support\RgbHelper;
use App\Support\SafeMarkdown;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ProjectWorkspace extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public Project $project;

    #[Url]
    public string $tab = 'checklist';

    #[Url]
    public ?int $activePhaseId = null;

    #[Url]
    public string $taskFilter = 'todas'; // todas | pendientes | completadas

    public string $taskSearch = '';

    public bool $showNewPhaseForm = false;

    public string $newPhaseCode = '';

    public string $newPhaseName = '';

    public string $newTaskTitle = '';

    // Inline editing for phase header
    public ?int $editingPhaseId = null;

    public string $editingPhaseCode = '';

    public string $editingPhaseName = '';

    // Custom fields management
    public bool $showAddCustomField = false;

    public string $newCfLabel = '';

    public string $newCfType = 'texto';

    // Batch selection
    public array $selectedTaskIds = [];

    public ?int $batchMovePhaseId = null;

    // Right Drawer state
    public ?int $drawerTaskId = null;

    public string $drawerTab = 'notas'; // notas | comentarios | fotos | logs

    public string $drawerNotes = '';

    public bool $drawerPreviewMarkdown = false;

    public string $drawerScale = '';

    public string $drawerPriority = 'normal';

    // Comments
    public string $newCommentBody = '';

    public string $newCommentTag = 'nota';

    public ?int $editingCommentId = null;

    public string $editingCommentBody = '';

    // File uploads
    public $uploadFile = null;

    public string $uploadCaption = '';

    // Project notes
    public string $projectNotes = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->project = $project;
        $this->projectNotes = (string) ($project->notes_markdown ?? '');

        if (! $this->activePhaseId || ! $project->phases()->whereKey($this->activePhaseId)->exists()) {
            $this->activePhaseId = $project->phases()->value('id');
        }
    }

    public function selectPhase(int $phaseId): void
    {
        if ($this->project->phases()->whereKey($phaseId)->exists()) {
            $this->activePhaseId = $phaseId;
            $this->selectedTaskIds = [];
        }
    }

    public function cycleFilter(): void
    {
        $this->taskFilter = match ($this->taskFilter) {
            'todas' => 'pendientes',
            'pendientes' => 'completadas',
            default => 'todas',
        };
    }

    public function toggleQuickFlow(): void
    {
        $user = Auth::user();
        $current = (bool) $user->getPreference('quick_flow', true);
        $user->setPreference('quick_flow', ! $current);
        $this->dispatch('toast', message: ! $current ? 'Flujo rápido activado' : 'Flujo rápido desactivado', type: 'info');
    }

    // --- Project Fields ("Datos importantes") ---
    public function updateProjectField(string $field, mixed $value, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $allowed = ['name', 'client_name', 'location', 'base_scale', 'due_date', 'responsible', 'revision', 'status', 'notes_markdown'];
        if (! in_array($field, $allowed, true)) {
            return;
        }
        if ($field === 'name' && trim((string) $value) === '') {
            return;
        }
        if ($field === 'status' && ! array_key_exists((string) $value, Project::STATUSES)) {
            return;
        }

        $old = $this->project->getAttribute($field);
        $clean = $value === '' ? null : $value;
        $this->project->setAttribute($field, $clean);
        $this->project->save();

        $logger->log(
            action: 'updated',
            subject: $this->project,
            subjectLabel: $this->project->name,
            oldValues: [$field => $old],
            newValues: [$field => $clean],
            projectId: $this->project->id,
            isReversible: true,
        );

        $this->dispatch('toast', message: 'Guardado', type: 'success');
    }

    public function saveProjectNotes(ActivityLogger $logger): void
    {
        $this->updateProjectField('notes_markdown', $this->projectNotes, $logger);
    }

    public function addCustomField(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $label = trim($this->newCfLabel);
        if ($label === '') {
            return;
        }
        $fields = $this->project->custom_fields ?? [];
        $fields[] = [
            'id' => Str::slug($label, '_').'_'.Str::lower(Str::random(4)),
            'label' => $label,
            'type' => in_array($this->newCfType, ['texto', 'numero', 'fecha', 'enlace', 'selector'], true) ? $this->newCfType : 'texto',
            'value' => '',
        ];
        $old = $this->project->custom_fields;
        $this->project->custom_fields = $fields;
        $this->project->save();

        $logger->log('updated', $this->project, $this->project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $this->project->id, true);
        $this->reset(['newCfLabel', 'showAddCustomField']);
        $this->dispatch('toast', message: 'Campo agregado', type: 'success');
    }

    public function updateCustomFieldValue(string $fieldId, string $value, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $fields = $this->project->custom_fields ?? [];
        $old = $fields;
        foreach ($fields as &$f) {
            if (($f['id'] ?? '') === $fieldId) {
                $f['value'] = $value;
            }
        }
        unset($f);
        $this->project->custom_fields = $fields;
        $this->project->save();

        $logger->log('updated', $this->project, $this->project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $this->project->id, true);
        $this->dispatch('toast', message: 'Campo actualizado', type: 'success');
    }

    public function removeCustomField(string $fieldId, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $old = $this->project->custom_fields ?? [];
        $fields = array_values(array_filter($old, fn ($f) => ($f['id'] ?? '') !== $fieldId));
        $this->project->custom_fields = $fields;
        $this->project->save();

        $logger->log('updated', $this->project, $this->project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $this->project->id, true);
        $this->dispatch('toast', message: 'Campo eliminado', type: 'info');
    }

    public function saveCustomFieldsAsDefault(): void
    {
        $this->authorize('update', $this->project);
        $template = array_map(fn ($f) => [
            'id' => $f['id'],
            'label' => $f['label'],
            'type' => $f['type'] ?? 'texto',
            'value' => '',
        ], $this->project->custom_fields ?? []);

        Auth::user()->setPreference('default_custom_fields', $template);
        $this->dispatch('toast', message: 'Esquema guardado como plantilla para nuevos proyectos', type: 'success');
    }

    public function syncFromMasterTemplate(ProjectActions $actions): void
    {
        $this->authorize('update', $this->project);
        if (\App\Models\PhaseTemplate::where('is_active', true)->count() === 0) {
            app(\Database\Seeders\CadStandardSeeder::class)->run();
            app(\Database\Seeders\TemplateChecklistSeeder::class)->run();
        }
        $res = $actions->syncTemplateToProject($this->project);
        $this->activePhaseId = $this->project->phases()->value('id');
        $this->dispatch('toast', message: "Cargadas {$res['added_phases']} fases y {$res['added_tasks']} tareas", type: 'success');
    }

    // --- Phases CRUD + Drag Reorder ---
    public function createPhase(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $this->validate([
            'newPhaseCode' => ['required', 'string', 'max:40'],
            'newPhaseName' => ['required', 'string', 'max:120'],
        ]);

        $phase = ProjectPhase::create([
            'project_id' => $this->project->id,
            'code' => mb_strtoupper(trim($this->newPhaseCode)),
            'name' => trim($this->newPhaseName),
            'color_hex' => '#10b981',
            'sort_order' => ($this->project->phases()->max('sort_order') ?? -1) + 1,
        ]);

        $logger->log('created', $phase, "{$phase->code} — {$phase->name}", null, $phase->toArray(), $this->project->id);
        $this->activePhaseId = $phase->id;
        $this->reset(['newPhaseCode', 'newPhaseName', 'showNewPhaseForm']);
        $this->dispatch('toast', message: "Fase {$phase->code} creada", type: 'success');
    }

    public function startEditPhase(int $phaseId): void
    {
        $phase = $this->project->phases()->findOrFail($phaseId);
        $this->editingPhaseId = $phase->id;
        $this->editingPhaseCode = $phase->code;
        $this->editingPhaseName = $phase->name;
    }

    public function saveEditPhase(ActivityLogger $logger): void
    {
        if (! $this->editingPhaseId) {
            return;
        }
        $phase = $this->project->phases()->findOrFail($this->editingPhaseId);
        $this->authorize('update', $this->project);

        $old = ['code' => $phase->code, 'name' => $phase->name];
        $phase->update([
            'code' => mb_strtoupper(trim($this->editingPhaseCode)) ?: $phase->code,
            'name' => trim($this->editingPhaseName) ?: $phase->name,
        ]);

        $logger->log('updated', $phase, "{$phase->code} — {$phase->name}", $old, ['code' => $phase->code, 'name' => $phase->name], $this->project->id, true);
        $this->editingPhaseId = null;
        $this->dispatch('toast', message: 'Fase actualizada', type: 'success');
    }

    public function duplicatePhase(int $phaseId, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $source = $this->project->phases()->with('tasks')->findOrFail($phaseId);

        DB::transaction(function () use ($source, $logger) {
            $clone = ProjectPhase::create([
                'project_id' => $this->project->id,
                'code' => Str::limit($source->code.'-C', 48, ''),
                'name' => $source->name.' (Copia)',
                'color_hex' => $source->color_hex,
                'sort_order' => ($this->project->phases()->max('sort_order') ?? 0) + 1,
            ]);
            foreach ($source->tasks as $t) {
                ProjectTask::create([
                    'project_phase_id' => $clone->id,
                    'title' => $t->title,
                    'is_completed' => false,
                    'priority' => $t->priority,
                    'scale' => $t->scale,
                    'notes_markdown' => $t->notes_markdown,
                    'labels' => $t->labels ?? [],
                    'rgb_tokens' => $t->rgb_tokens ?? [],
                    'sort_order' => $t->sort_order,
                ]);
            }
            $logger->log('duplicated', $clone, "{$clone->code} — {$clone->name}", null, ['from_phase_id' => $source->id], $this->project->id);
            $this->activePhaseId = $clone->id;
        });

        $this->dispatch('toast', message: 'Fase duplicada', type: 'success');
    }

    public function trashPhase(int $phaseId, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $phase = $this->project->phases()->findOrFail($phaseId);
        $phase->delete();

        $logger->log('trashed', $phase, "{$phase->code} — {$phase->name}", null, null, $this->project->id, true);

        if ($this->activePhaseId === $phaseId) {
            $this->activePhaseId = $this->project->phases()->value('id');
        }
        $this->dispatch('toast', message: 'Fase enviada a papelera', type: 'info');
    }

    public function reorderPhases(array $orderedIds, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                ProjectPhase::where('project_id', $this->project->id)
                    ->where('id', (int) $id)
                    ->update(['sort_order' => $index]);
            }
        });
        $logger->log('reordered', $this->project, 'Reordenamiento de fases', null, ['order' => $orderedIds], $this->project->id);
    }

    public function toggleActivePhase(bool $targetState, ProjectActions $actions): void
    {
        $this->authorize('update', $this->project);
        if (! $this->activePhaseId) {
            return;
        }
        $phase = $this->project->phases()->findOrFail($this->activePhaseId);
        $actions->togglePhase($phase, $targetState);
        $this->dispatch('toast', message: $targetState ? "Fase {$phase->code} completada" : "Fase {$phase->code} desmarcada", type: 'success');
    }

    // --- Tasks CRUD + Drag-to-check + Reorder ---
    public function addTask(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        if (! $this->activePhaseId || trim($this->newTaskTitle) === '') {
            return;
        }

        $phase = $this->project->phases()->findOrFail($this->activePhaseId);
        $title = trim($this->newTaskTitle);
        $scale = null;
        if (preg_match('/(1:\d+(?:,\s*1:\d+)?)/', $title, $m)) {
            $scale = $m[1];
        }

        $task = ProjectTask::create([
            'project_phase_id' => $phase->id,
            'title' => $title,
            'is_completed' => false,
            'priority' => 'normal',
            'scale' => $scale,
            'labels' => [],
            'rgb_tokens' => RgbHelper::extractFromText($title),
            'sort_order' => ($phase->tasks()->max('sort_order') ?? -1) + 1,
        ]);

        $logger->log('created', $task, $task->title, null, ['phase' => $phase->code], $this->project->id);
        $this->newTaskTitle = '';
    }

    public function toggleTask(int $taskId, ?bool $forceState, ProjectActions $actions): void
    {
        $task = ProjectTask::findOrFail($taskId);
        $this->authorize('update', $task);
        $actions->toggleTask($task, $forceState);
    }

    /**
     * Single-request endpoint for drag-to-check on pointerup.
     */
    public function bulkToggleTasks(array $taskIds, bool $targetState, ProjectActions $actions): void
    {
        $this->authorize('update', $this->project);
        $cleanIds = array_values(array_unique(array_map('intval', $taskIds)));
        if (empty($cleanIds)) {
            return;
        }

        $actions->bulkToggleTasks($cleanIds, $targetState, $this->project->id, 'Arrastre rápido');
        $this->dispatch('toast', message: count($cleanIds).' tareas actualizadas', type: 'success');
    }

    public function updateTaskField(int $taskId, string $field, mixed $value, ActivityLogger $logger): void
    {
        $allowed = ['title', 'scale', 'priority', 'notes_markdown'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        $task = ProjectTask::findOrFail($taskId);
        $this->authorize('update', $task);

        if ($field === 'title' && trim((string) $value) === '') {
            return;
        }
        if ($field === 'priority' && ! array_key_exists((string) $value, ProjectTask::PRIORITIES)) {
            return;
        }

        $old = [$field => $task->getAttribute($field)];
        $clean = $value === '' ? null : $value;
        $task->setAttribute($field, $clean);
        if ($field === 'title') {
            $task->rgb_tokens = RgbHelper::extractFromText((string) $clean);
        }
        $task->save();

        $logger->log('updated', $task, $task->title, $old, [$field => $clean], $this->project->id, true);
    }

    public function trashTask(int $taskId, ActivityLogger $logger): void
    {
        $task = ProjectTask::findOrFail($taskId);
        $this->authorize('delete', $task);
        $task->delete();

        $logger->log('trashed', $task, $task->title, null, null, $this->project->id, true);

        if ($this->drawerTaskId === $taskId) {
            $this->drawerTaskId = null;
        }
        $this->selectedTaskIds = array_values(array_diff($this->selectedTaskIds, [$taskId]));
        $this->dispatch('toast', message: 'Tarea enviada a papelera', type: 'info');
    }

    public function reorderTasks(array $orderedIds, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        if (! $this->activePhaseId) {
            return;
        }
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                ProjectTask::where('project_phase_id', $this->activePhaseId)
                    ->where('id', (int) $id)
                    ->update(['sort_order' => $index]);
            }
        });
        $logger->log('reordered', $this->project, 'Reordenamiento de tareas', null, ['phase_id' => $this->activePhaseId, 'order' => $orderedIds], $this->project->id);
    }

    // --- Batch Actions (Shift+Click) ---
    public function batchToggle(bool $targetState, ProjectActions $actions): void
    {
        $this->authorize('update', $this->project);
        if (empty($this->selectedTaskIds)) {
            return;
        }
        $actions->bulkToggleTasks(array_map('intval', $this->selectedTaskIds), $targetState, $this->project->id, 'Lote seleccionado');
        $this->selectedTaskIds = [];
        $this->dispatch('toast', message: 'Acción en lote aplicada', type: 'success');
    }

    public function batchMoveToPhase(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        if (empty($this->selectedTaskIds) || ! $this->batchMovePhaseId) {
            return;
        }
        $targetPhase = $this->project->phases()->findOrFail($this->batchMovePhaseId);
        $tasks = ProjectTask::whereIn('id', $this->selectedTaskIds)
            ->whereHas('phase', fn ($q) => $q->where('project_id', $this->project->id))
            ->get();

        foreach ($tasks as $t) {
            $oldPhaseId = $t->project_phase_id;
            $t->project_phase_id = $targetPhase->id;
            $t->save();
            $logger->log('moved', $t, $t->title, ['project_phase_id' => $oldPhaseId], ['project_phase_id' => $targetPhase->id], $this->project->id, true);
        }

        $this->selectedTaskIds = [];
        $this->batchMovePhaseId = null;
        $this->dispatch('toast', message: "Movidas a {$targetPhase->code}", type: 'success');
    }

    public function batchTrash(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $tasks = ProjectTask::whereIn('id', $this->selectedTaskIds)
            ->whereHas('phase', fn ($q) => $q->where('project_id', $this->project->id))
            ->get();
        foreach ($tasks as $t) {
            $t->delete();
            $logger->log('trashed', $t, $t->title, null, null, $this->project->id, true);
        }
        $this->selectedTaskIds = [];
        $this->dispatch('toast', message: 'Tareas enviadas a papelera', type: 'info');
    }

    // --- Undo last reversible action (Ctrl+Z) ---
    public function undoLast(ProjectActions $actions): void
    {
        $this->authorize('view', $this->project);
        $candidates = ActivityLog::where('project_id', $this->project->id)
            ->where('is_reversible', true)
            ->latest('created_at')
            ->latest('id')
            ->limit(25)
            ->get();

        $target = $candidates->first(fn (ActivityLog $l) => ! $l->wasReverted());
        if (! $target) {
            $this->dispatch('toast', message: 'No hay acciones pendientes para deshacer', type: 'info');

            return;
        }

        $res = $actions->revertLog($target);
        $this->dispatch('toast', message: $res['message'], type: $res['ok'] ? 'success' : 'error');
    }

    public function revertSpecificLog(int $logId, ProjectActions $actions): void
    {
        $log = ActivityLog::findOrFail($logId);
        $this->authorize('revert', $log);
        $res = $actions->revertLog($log);
        $this->dispatch('toast', message: $res['message'], type: $res['ok'] ? 'success' : 'error');
    }

    // --- Right Drawer ---
    public function openDrawer(int $taskId, string $tab = 'notas'): void
    {
        $task = ProjectTask::findOrFail($taskId);
        $this->authorize('view', $task);

        $this->drawerTaskId = $task->id;
        $this->drawerTab = $tab;
        $this->drawerNotes = (string) ($task->notes_markdown ?? '');
        $this->drawerScale = (string) ($task->scale ?? '');
        $this->drawerPriority = (string) ($task->priority ?? 'normal');
        $this->drawerPreviewMarkdown = false;
    }

    public function closeDrawer(): void
    {
        $this->drawerTaskId = null;
        $this->editingCommentId = null;
    }

    public function saveDrawerNotes(ActivityLogger $logger): void
    {
        if (! $this->drawerTaskId) {
            return;
        }
        $this->updateTaskField($this->drawerTaskId, 'notes_markdown', $this->drawerNotes, $logger);
        $this->dispatch('toast', message: 'Notas guardadas', type: 'success');
    }

    public function saveDrawerMeta(ActivityLogger $logger): void
    {
        if (! $this->drawerTaskId) {
            return;
        }
        $this->updateTaskField($this->drawerTaskId, 'scale', $this->drawerScale, $logger);
        $this->updateTaskField($this->drawerTaskId, 'priority', $this->drawerPriority, $logger);
        $this->dispatch('toast', message: 'Detalles guardados', type: 'success');
    }

    public function addComment(ActivityLogger $logger): void
    {
        if (! $this->drawerTaskId || trim($this->newCommentBody) === '') {
            return;
        }
        $task = ProjectTask::findOrFail($this->drawerTaskId);
        $this->authorize('view', $task);

        $comment = Comment::create([
            'user_id' => Auth::id(),
            'commentable_type' => ProjectTask::class,
            'commentable_id' => $task->id,
            'tag' => array_key_exists($this->newCommentTag, Comment::TAGS) ? $this->newCommentTag : 'nota',
            'body' => trim($this->newCommentBody),
        ]);

        $logger->log(
            action: 'comment_added',
            subject: $comment,
            subjectLabel: $task->title,
            newValues: ['tag' => $comment->tag, 'body' => $comment->body],
            projectId: $this->project->id,
        );

        $this->newCommentBody = '';
        $this->dispatch('toast', message: 'Comentario publicado', type: 'success');
    }

    public function startEditComment(int $commentId): void
    {
        $c = Comment::findOrFail($commentId);
        if ((int) $c->user_id !== (int) Auth::id()) {
            return;
        }
        $this->editingCommentId = $c->id;
        $this->editingCommentBody = $c->body;
    }

    public function saveEditComment(ActivityLogger $logger): void
    {
        if (! $this->editingCommentId || trim($this->editingCommentBody) === '') {
            return;
        }
        $c = Comment::findOrFail($this->editingCommentId);
        if ((int) $c->user_id !== (int) Auth::id()) {
            return;
        }
        $old = ['body' => $c->body];
        $c->body = trim($this->editingCommentBody);
        $c->edited_at = now();
        $c->save();

        $logger->log('comment_updated', $c, 'Comentario #'.$c->id, $old, ['body' => $c->body], $this->project->id, true);
        $this->editingCommentId = null;
        $this->dispatch('toast', message: 'Comentario editado', type: 'success');
    }

    public function trashComment(int $commentId, ActivityLogger $logger): void
    {
        $c = Comment::findOrFail($commentId);
        if ((int) $c->user_id !== (int) Auth::id()) {
            return;
        }
        $c->delete();
        $logger->log('comment_trashed', $c, Str::limit($c->body, 80), ['body' => $c->body], null, $this->project->id, true);
        $this->dispatch('toast', message: 'Comentario enviado a papelera', type: 'info');
    }

    public function updatedUploadFile(): void
    {
        $this->storeAttachment();
    }

    public function storeAttachment(): void
    {
        if (! $this->drawerTaskId || ! $this->uploadFile) {
            return;
        }
        $task = ProjectTask::findOrFail($this->drawerTaskId);
        $this->authorize('update', $task);

        $this->validate([
            'uploadFile' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        // Verify real MIME type via finfo (block spoofed HTML/SVG)
        $realPath = $this->uploadFile->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($realPath) ?: '';
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($realMime, $allowedMimes, true)) {
            $this->addError('uploadFile', 'Tipo de archivo no permitido por seguridad ('.$realMime.').');
            $this->uploadFile = null;

            return;
        }

        $diskName = config('filesystems.default', 'public');
        $folder = "attachments/project-{$this->project->id}/task-{$task->id}";
        $ext = match ($realMime) {
            'image/webp' => 'webp',
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
        $filename = Str::uuid().'.'.$ext;
        $path = $this->uploadFile->storeAs($folder, $filename, [
            'disk' => $diskName,
            'visibility' => 'private',
        ]);

        $attachment = Attachment::create([
            'user_id' => Auth::id(),
            'attachable_type' => ProjectTask::class,
            'attachable_id' => $task->id,
            'disk' => $diskName,
            'path' => $path,
            'original_name' => Str::limit($this->uploadFile->getClientOriginalName(), 180, ''),
            'mime_type' => $realMime,
            'size_bytes' => (int) $this->uploadFile->getSize(),
            'caption' => trim($this->uploadCaption) ?: null,
        ]);

        app(ActivityLogger::class)->log(
            action: 'attachment_uploaded',
            subject: $attachment,
            subjectLabel: $attachment->original_name,
            newValues: ['task' => $task->title, 'mime' => $realMime, 'size' => $attachment->size_bytes],
            projectId: $this->project->id,
        );

        $this->reset(['uploadFile', 'uploadCaption']);
        $this->dispatch('toast', message: 'Adjunto subido (privado)', type: 'success');
    }

    public function updateAttachmentCaption(int $attachmentId, string $caption): void
    {
        $att = Attachment::findOrFail($attachmentId);
        $this->authorize('view', $att);
        $att->caption = trim($caption) ?: null;
        $att->save();
        $this->dispatch('toast', message: 'Pie de foto actualizado', type: 'success');
    }

    public function trashAttachment(int $attachmentId, ActivityLogger $logger): void
    {
        $att = Attachment::findOrFail($attachmentId);
        $this->authorize('delete', $att);
        $att->delete();
        $logger->log('attachment_trashed', $att, $att->original_name, null, null, $this->project->id, true);
        $this->dispatch('toast', message: 'Adjunto enviado a papelera', type: 'info');
    }

    public function render()
    {
        $phases = $this->project->phases()
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('is_completed', true),
            ])
            ->get();

        $totalTasks = $phases->sum('tasks_count');
        $completedTasks = $phases->sum('completed_tasks_count');
        $progressPct = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0;

        $activePhase = $phases->firstWhere('id', $this->activePhaseId) ?? $phases->first();
        $tasks = collect();
        if ($activePhase) {
            $this->activePhaseId = $activePhase->id;
            $q = $activePhase->tasks()->withCount(['comments', 'attachments'])->with(['attachments' => fn ($aq) => $aq->limit(3)]);
            if ($this->taskFilter === 'pendientes') {
                $q->where('is_completed', false);
            } elseif ($this->taskFilter === 'completadas') {
                $q->where('is_completed', true);
            }
            if (trim($this->taskSearch) !== '') {
                $term = '%'.trim($this->taskSearch).'%';
                $q->where('title', 'like', $term);
            }
            $tasks = $q->get();
        }

        $drawerTask = $this->drawerTaskId
            ? ProjectTask::with(['phase', 'comments.user', 'attachments'])->find($this->drawerTaskId)
            : null;

        $drawerLogs = $drawerTask
            ? ActivityLog::where('subject_type', ProjectTask::class)
                ->where('subject_id', $drawerTask->id)
                ->withExists('revertEntries')
                ->latest('created_at')
                ->latest('id')
                ->limit(25)
                ->get()
            : collect();

        $projectLogs = $this->tab === 'logs'
            ? ActivityLog::where('project_id', $this->project->id)
                ->with('user')
                ->withExists('revertEntries')
                ->latest('created_at')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();

        $allAttachments = $this->tab === 'notas'
            ? Attachment::where('attachable_type', ProjectTask::class)
                ->whereIn('attachable_id', $this->project->tasks()->pluck('project_tasks.id'))
                ->with('attachable')
                ->latest()
                ->get()
            : collect();

        $cadStandards = CadColorStandard::orderBy('sort_order')->get()->keyBy('rgb_code');
        $otherProjects = Project::where('user_id', Auth::id())->orderBy('name')->get(['id', 'name']);

        return view('livewire.project-workspace', [
            'phases' => $phases,
            'activePhase' => $activePhase,
            'tasks' => $tasks,
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'progressPct' => $progressPct,
            'drawerTask' => $drawerTask,
            'drawerNotesHtml' => $drawerTask ? SafeMarkdown::render($drawerTask->notes_markdown) : '',
            'drawerLogs' => $drawerLogs,
            'projectLogs' => $projectLogs,
            'allAttachments' => $allAttachments,
            'cadStandards' => $cadStandards,
            'otherProjects' => $otherProjects,
            'quickFlow' => (bool) Auth::user()->getPreference('quick_flow', true),
        ]);
    }
}
