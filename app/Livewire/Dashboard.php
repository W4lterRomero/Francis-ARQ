<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\ActivityLogger;
use App\Services\ProjectActions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    use AuthorizesRequests;

    #[Url]
    public ?int $selectedProjectId = null;

    #[Url]
    public string $statusFilter = 'todos';

    #[Url]
    public string $search = '';

    #[Url]
    public bool $crear = false;

    public bool $showCreateModal = false;

    public bool $showAllProjects = true;

    public bool $showAddCustomField = false;

    public string $newCfLabel = '';

    public string $newCfType = 'texto';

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

        if (! $this->selectedProjectId) {
            $this->selectedProjectId = Project::where('user_id', Auth::id())
                ->where('status', '!=', 'archivado')
                ->orderBy('sort_order')
                ->orderByDesc('updated_at')
                ->value('id');
        }
    }

    public function selectProject(int $projectId): void
    {
        $exists = Project::where('user_id', Auth::id())->whereKey($projectId)->exists();
        if ($exists) {
            $this->selectedProjectId = $projectId;
            $this->showAddCustomField = false;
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

        $this->selectedProjectId = $project->id;
        $this->showCreateModal = false;
        $this->dispatch('toast', message: 'Proyecto creado con 13 fases, 142 tareas y campos base', type: 'success');
    }

    public function updateProjectField(int $projectId, string $field, mixed $value, ActivityLogger $logger): void
    {
        $allowed = ['name', 'client_name', 'location', 'base_scale', 'due_date', 'status', 'responsible', 'revision', 'notes_markdown'];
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

        $this->dispatch('toast', message: 'Guardado', type: 'success');
    }

    public function addCustomField(ActivityLogger $logger): void
    {
        if (! $this->selectedProjectId) {
            return;
        }
        $project = Project::findOrFail($this->selectedProjectId);
        $this->authorize('update', $project);

        $label = trim($this->newCfLabel);
        if ($label === '') {
            return;
        }

        $old = $project->custom_fields ?? [];
        $fields = $old;
        $fields[] = [
            'id' => Str::slug($label, '_').'_'.Str::lower(Str::random(4)),
            'label' => $label,
            'type' => in_array($this->newCfType, ['texto', 'numero', 'fecha', 'enlace'], true) ? $this->newCfType : 'texto',
            'value' => '',
        ];
        $project->custom_fields = $fields;
        $project->save();

        $logger->log('updated', $project, $project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $project->id, true);
        $this->reset(['newCfLabel', 'showAddCustomField']);
        $this->dispatch('toast', message: 'Campo agregado', type: 'success');
    }

    public function updateCustomFieldValue(string $fieldId, string $value, ActivityLogger $logger): void
    {
        if (! $this->selectedProjectId) {
            return;
        }
        $project = Project::findOrFail($this->selectedProjectId);
        $this->authorize('update', $project);

        $old = $project->custom_fields ?? [];
        $fields = $old;
        foreach ($fields as &$f) {
            if (($f['id'] ?? '') === $fieldId) {
                $f['value'] = $value;
            }
        }
        unset($f);
        $project->custom_fields = $fields;
        $project->save();

        $logger->log('updated', $project, $project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $project->id, true);
        $this->dispatch('toast', message: 'Guardado', type: 'success');
    }

    public function removeCustomField(string $fieldId, ActivityLogger $logger): void
    {
        if (! $this->selectedProjectId) {
            return;
        }
        $project = Project::findOrFail($this->selectedProjectId);
        $this->authorize('update', $project);

        $old = $project->custom_fields ?? [];
        $fields = array_values(array_filter($old, fn ($f) => ($f['id'] ?? '') !== $fieldId));
        $project->custom_fields = $fields;
        $project->save();

        $logger->log('updated', $project, $project->name, ['custom_fields' => $old], ['custom_fields' => $fields], $project->id, true);
        $this->dispatch('toast', message: 'Campo eliminado', type: 'info');
    }

    public function saveCustomFieldsAsDefault(): void
    {
        if (! $this->selectedProjectId) {
            return;
        }
        $project = Project::findOrFail($this->selectedProjectId);
        $this->authorize('update', $project);

        $template = array_map(fn ($f) => [
            'id' => $f['id'],
            'label' => $f['label'],
            'type' => $f['type'] ?? 'texto',
            'value' => '',
        ], $project->custom_fields ?? []);

        Auth::user()->setPreference('default_custom_fields', $template);
        $this->dispatch('toast', message: 'Esquema guardado para nuevos proyectos', type: 'success');
    }

    public function loadPhasesIntoSelected(ProjectActions $actions): void
    {
        if (! $this->selectedProjectId) {
            return;
        }
        $project = Project::findOrFail($this->selectedProjectId);
        $this->authorize('update', $project);

        if (PhaseTemplate::where('is_active', true)->count() === 0) {
            app(\Database\Seeders\CadStandardSeeder::class)->run();
            app(\Database\Seeders\TemplateChecklistSeeder::class)->run();
        }
        $res = $actions->syncTemplateToProject($project);
        $this->dispatch('toast', message: "Cargadas {$res['added_phases']} fases y {$res['added_tasks']} tareas", type: 'success');
    }

    public function duplicateProject(int $projectId, ProjectActions $actions): void
    {
        $source = Project::findOrFail($projectId);
        $this->authorize('view', $source);

        $clone = $actions->duplicateProject($source, Auth::user());
        $this->selectedProjectId = $clone->id;
        $this->dispatch('toast', message: "Duplicado: {$clone->name}", type: 'success');
    }

    public function archiveProject(int $projectId, ActivityLogger $logger): void
    {
        $project = Project::findOrFail($projectId);
        $this->authorize('update', $project);

        $old = $project->status;
        $project->status = $old === 'archivado' ? 'en_progreso' : 'archivado';
        $project->save();

        $logger->log('updated', $project, $project->name, ['status' => $old], ['status' => $project->status], $project->id, true);
        $this->dispatch('toast', message: $project->status === 'archivado' ? 'Proyecto archivado' : 'Proyecto reactivado', type: 'info');
    }

    public function trashProject(int $projectId, ActivityLogger $logger): void
    {
        $project = Project::findOrFail($projectId);
        $this->authorize('delete', $project);

        $project->delete();
        $logger->log('trashed', $project, $project->name, null, null, $project->id, true);

        if ($this->selectedProjectId === $projectId) {
            $this->selectedProjectId = Project::where('user_id', Auth::id())->where('status', '!=', 'archivado')->value('id');
        }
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
            ])->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->get();

        $selectedProject = $allProjects->firstWhere('id', $this->selectedProjectId) ?? $allProjects->firstWhere('status', '!=', 'archivado') ?? $allProjects->first();
        if ($selectedProject) {
            $this->selectedProjectId = $selectedProject->id;
        }

        $selectedPhases = $selectedProject ? $selectedProject->phases : collect();
        $selTotal = $selectedProject ? (int) $selectedProject->tasks_count : 0;
        $selDone = $selectedProject ? (int) $selectedProject->completed_tasks_count : 0;
        $selPct = $selTotal > 0 ? round(($selDone / $selTotal) * 100, 1) : 0.0;
        $selCritical = $selectedProject
            ? ProjectTask::where('is_completed', false)
                ->where('priority', 'critica')
                ->whereHas('phase', fn ($q) => $q->where('project_id', $selectedProject->id))
                ->count()
            : 0;

        $selectedLogs = $selectedProject
            ? ActivityLog::where('project_id', $selectedProject->id)
                ->latest('created_at')
                ->latest('id')
                ->limit(7)
                ->get()
            : collect();

        $filteredProjects = $allProjects->filter(function (Project $p) {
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

        return view('livewire.dashboard', [
            'allProjects' => $allProjects,
            'projects' => $filteredProjects,
            'selectedProject' => $selectedProject,
            'selectedPhases' => $selectedPhases,
            'selTotal' => $selTotal,
            'selDone' => $selDone,
            'selPct' => $selPct,
            'selCritical' => $selCritical,
            'selectedLogs' => $selectedLogs,
        ]);
    }
}
