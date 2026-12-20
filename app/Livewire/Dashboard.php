<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\ActivityLogger;
use App\Services\ProjectActions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    use AuthorizesRequests;

    #[Url]
    public string $statusFilter = 'todos';

    #[Url]
    public string $search = '';

    #[Url]
    public bool $crear = false;

    public bool $showCreateModal = false;

    public string $newName = '';

    public string $newClient = '';

    public string $newLocation = '';

    public string $newBaseScale = '1:50';

    public ?string $newDueDate = null;

    public function mount(): void
    {
        if ($this->crear) {
            $this->showCreateModal = true;
            $this->crear = false;
        }
    }

    public function openCreate(): void
    {
        $this->reset(['newName', 'newClient', 'newLocation', 'newDueDate']);
        $this->newBaseScale = '1:50';
        $this->showCreateModal = true;
    }

    public function createProject(ProjectActions $actions): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:180'],
            'newClient' => ['nullable', 'string', 'max:180'],
            'newLocation' => ['nullable', 'string', 'max:180'],
            'newBaseScale' => ['nullable', 'string', 'max:30'],
            'newDueDate' => ['nullable', 'date'],
        ]);

        $project = $actions->createFromMasterTemplate(Auth::user(), [
            'name' => trim($this->newName),
            'client_name' => trim($this->newClient) ?: null,
            'location' => trim($this->newLocation) ?: null,
            'base_scale' => trim($this->newBaseScale) ?: '1:50',
            'due_date' => $this->newDueDate ?: null,
            'status' => 'en_progreso',
        ]);

        $this->showCreateModal = false;
        $this->dispatch('toast', message: 'Proyecto creado desde Plantilla Maestra (13 fases / 142 tareas)', type: 'success');
        $this->redirect(route('projects.show', $project), navigate: false);
    }

    public function updateProjectField(int $projectId, string $field, mixed $value, ActivityLogger $logger): void
    {
        $allowed = ['name', 'client_name', 'location', 'base_scale', 'due_date', 'status', 'responsible', 'revision'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        $project = Project::findOrFail($projectId);
        $this->authorize('update', $project);

        if ($field === 'name' && trim((string) $value) === '') {
            return;
        }
        if ($field === 'status' && ! array_key_exists((string) $value, Project::STATUSES)) {
            return;
        }

        $old = $project->getAttribute($field);
        $cleanValue = $value === '' ? null : $value;
        $project->setAttribute($field, $cleanValue);
        $project->save();

        $logger->log(
            action: 'updated',
            subject: $project,
            subjectLabel: $project->name,
            oldValues: [$field => $old],
            newValues: [$field => $cleanValue],
            projectId: $project->id,
            isReversible: true,
        );

        $this->dispatch('toast', message: 'Campo actualizado', type: 'success');
    }

    public function duplicateProject(int $projectId, ProjectActions $actions): void
    {
        $source = Project::findOrFail($projectId);
        $this->authorize('view', $source);

        $clone = $actions->duplicateProject($source, Auth::user());
        $this->dispatch('toast', message: "Duplicado: {$clone->name}", type: 'success');
    }

    public function archiveProject(int $projectId, ActivityLogger $logger): void
    {
        $project = Project::findOrFail($projectId);
        $this->authorize('update', $project);

        $old = $project->status;
        $project->status = $old === 'archivado' ? 'en_progreso' : 'archivado';
        $project->save();

        $logger->log(
            action: 'updated',
            subject: $project,
            subjectLabel: $project->name,
            oldValues: ['status' => $old],
            newValues: ['status' => $project->status],
            projectId: $project->id,
            isReversible: true,
        );

        $this->dispatch('toast', message: $project->status === 'archivado' ? 'Proyecto archivado' : 'Proyecto reactivado', type: 'info');
    }

    public function trashProject(int $projectId, ActivityLogger $logger): void
    {
        $project = Project::findOrFail($projectId);
        $this->authorize('delete', $project);

        $project->delete();

        $logger->log(
            action: 'trashed',
            subject: $project,
            subjectLabel: $project->name,
            projectId: $project->id,
            isReversible: true,
        );

        $this->dispatch('toast', message: 'Proyecto enviado a papelera', type: 'info');
    }

    public function render()
    {
        $userId = Auth::id();

        $allProjects = Project::where('user_id', $userId)
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('is_completed', true),
            ])
            ->with(['phases' => fn ($q) => $q->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($tq) => $tq->where('is_completed', true),
            ])])
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->get();

        $filtered = $allProjects->filter(function (Project $p) {
            if ($this->statusFilter === 'todos') {
                if ($p->status === 'archivado') {
                    return false;
                }
            } elseif ($p->status !== $this->statusFilter) {
                return false;
            }

            if ($this->search !== '') {
                $q = mb_strtolower($this->search);

                return str_contains(mb_strtolower($p->name.' '.$p->client_name.' '.$p->location), $q);
            }

            return true;
        });

        $activeProjects = $allProjects->where('status', '!=', 'archivado');
        $totalTasks = $activeProjects->sum('tasks_count');
        $completedTasks = $activeProjects->sum('completed_tasks_count');
        $globalPct = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0;

        $criticalPending = ProjectTask::where('is_completed', false)
            ->where('priority', 'critica')
            ->whereHas('phase.project', fn ($q) => $q->where('user_id', $userId)->where('status', '!=', 'archivado'))
            ->count();

        $recentLogs = ActivityLog::where(fn ($q) => $q->where('user_id', $userId)->orWhereIn('project_id', $allProjects->pluck('id')))
            ->with('project')
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('livewire.dashboard', [
            'projects' => $filtered,
            'activeCount' => $activeProjects->count(),
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'globalPct' => $globalPct,
            'criticalPending' => $criticalPending,
            'recentLogs' => $recentLogs,
        ]);
    }
}
