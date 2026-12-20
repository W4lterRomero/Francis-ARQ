<?php

namespace App\Livewire;

use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\TaskTemplate;
use App\Services\ActivityLogger;
use App\Services\ProjectActions;
use App\Support\RgbHelper;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MasterTemplatePage extends Component
{
    public ?int $activePhaseId = null;

    public string $newPhaseCode = '';

    public string $newPhaseName = '';

    public string $newTaskTitle = '';

    // Sync with existing project
    public ?int $syncProjectId = null;

    public ?array $syncPreview = null;

    public function mount(): void
    {
        $this->activePhaseId = PhaseTemplate::orderBy('sort_order')->value('id');
    }

    public function addPhase(ActivityLogger $logger): void
    {
        $this->validate([
            'newPhaseCode' => ['required', 'string', 'max:40'],
            'newPhaseName' => ['required', 'string', 'max:120'],
        ]);

        $phase = PhaseTemplate::create([
            'code' => mb_strtoupper(trim($this->newPhaseCode)),
            'name' => trim($this->newPhaseName),
            'color_hex' => '#10b981',
            'sort_order' => (PhaseTemplate::max('sort_order') ?? -1) + 1,
            'is_active' => true,
        ]);

        $logger->log('created', $phase, "Plantilla fase: {$phase->code}", null, $phase->toArray());
        $this->activePhaseId = $phase->id;
        $this->reset(['newPhaseCode', 'newPhaseName']);
        $this->dispatch('toast', message: 'Fase agregada a Plantilla Maestra', type: 'success');
    }

    public function trashPhase(int $phaseId, ActivityLogger $logger): void
    {
        $phase = PhaseTemplate::findOrFail($phaseId);
        $phase->delete();
        $logger->log('trashed', $phase, "Plantilla fase: {$phase->code}", null, null, null, true);
        if ($this->activePhaseId === $phaseId) {
            $this->activePhaseId = PhaseTemplate::orderBy('sort_order')->value('id');
        }
        $this->dispatch('toast', message: 'Fase plantilla enviada a papelera', type: 'info');
    }

    public function addTask(ActivityLogger $logger): void
    {
        if (! $this->activePhaseId || trim($this->newTaskTitle) === '') {
            return;
        }
        $phase = PhaseTemplate::findOrFail($this->activePhaseId);
        $title = trim($this->newTaskTitle);
        $task = TaskTemplate::create([
            'phase_template_id' => $phase->id,
            'title' => $title,
            'rgb_tokens' => RgbHelper::extractFromText($title),
            'sort_order' => ($phase->tasks()->max('sort_order') ?? -1) + 1,
            'is_active' => true,
        ]);
        $logger->log('created', $task, "Plantilla tarea: {$title}", null, ['phase' => $phase->code]);
        $this->newTaskTitle = '';
    }

    public function updateTaskTitle(int $taskId, string $title, ActivityLogger $logger): void
    {
        $title = trim($title);
        if ($title === '') {
            return;
        }
        $task = TaskTemplate::findOrFail($taskId);
        $old = ['title' => $task->title];
        $task->update([
            'title' => $title,
            'rgb_tokens' => RgbHelper::extractFromText($title),
        ]);
        $logger->log('updated', $task, $title, $old, ['title' => $title], null, true);
        $this->dispatch('toast', message: 'Tarea plantilla actualizada', type: 'success');
    }

    public function trashTask(int $taskId, ActivityLogger $logger): void
    {
        $task = TaskTemplate::findOrFail($taskId);
        $task->delete();
        $logger->log('trashed', $task, $task->title, null, null, null, true);
        $this->dispatch('toast', message: 'Tarea plantilla eliminada', type: 'info');
    }

    public function previewSync(ProjectActions $actions): void
    {
        if (! $this->syncProjectId) {
            return;
        }
        $project = Project::where('user_id', Auth::id())->findOrFail($this->syncProjectId);
        $this->syncPreview = $actions->previewTemplateSync($project);
    }

    public function applySync(ProjectActions $actions): void
    {
        if (! $this->syncProjectId) {
            return;
        }
        $project = Project::where('user_id', Auth::id())->findOrFail($this->syncProjectId);
        $res = $actions->syncTemplateToProject($project);
        $this->syncPreview = null;
        $this->dispatch('toast', message: "Sincronizado: +{$res['added_phases']} fases, +{$res['added_tasks']} tareas", type: 'success');
    }

    public function render()
    {
        $phases = PhaseTemplate::withCount('tasks')->orderBy('sort_order')->orderBy('id')->get();
        $activePhase = $phases->firstWhere('id', $this->activePhaseId) ?? $phases->first();
        $tasks = $activePhase ? $activePhase->tasks()->get() : collect();
        $projects = Project::where('user_id', Auth::id())->orderBy('name')->get(['id', 'name']);

        return view('livewire.master-template-page', [
            'phases' => $phases,
            'activePhase' => $activePhase,
            'tasks' => $tasks,
            'totalTasks' => $phases->sum('tasks_count'),
            'projects' => $projects,
        ]);
    }
}
