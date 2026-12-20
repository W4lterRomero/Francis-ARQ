<?php

namespace App\Livewire;

use App\Models\Attachment;
use App\Models\CadColorStandard;
use App\Models\Comment;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TrashPage extends Component
{
    use AuthorizesRequests;

    public function restoreItem(string $type, int $id, ActivityLogger $logger): void
    {
        $model = $this->findAuthorized($type, $id, 'restore');
        if (! $model) {
            return;
        }
        $model->restore();
        $label = $model->name ?? $model->title ?? $model->original_name ?? class_basename($model).' #'.$id;
        $projectId = $model instanceof Project ? $model->id : ($model->project_id ?? null);

        $logger->log('restored', $model, (string) $label, ['deleted' => true], ['deleted' => false], $projectId);
        $this->dispatch('toast', message: 'Elemento restaurado', type: 'success');
    }

    public function forceDeleteItem(string $type, int $id, ActivityLogger $logger): void
    {
        $model = $this->findAuthorized($type, $id, 'forceDelete');
        if (! $model) {
            return;
        }
        $label = $model->name ?? $model->title ?? $model->original_name ?? class_basename($model).' #'.$id;
        $projectId = $model instanceof Project ? $model->id : ($model->project_id ?? null);

        if ($model instanceof Attachment) {
            Storage::disk($model->disk)->delete($model->path);
            if ($model->thumbnail_path) {
                Storage::disk($model->disk)->delete($model->thumbnail_path);
            }
        }

        $modelClass = $model::class;
        $model->forceDelete();

        $logger->log('force_deleted', $modelClass, (string) $label, null, null, $projectId, false, null, null, $id);
        $this->dispatch('toast', message: 'Eliminado definitivamente (log conservado)', type: 'info');
    }

    protected function findAuthorized(string $type, int $id, string $ability): mixed
    {
        $userId = Auth::id();
        $ownedProjectIds = Project::withTrashed()->where('user_id', $userId)->pluck('id');

        return match ($type) {
            'project' => tap(Project::onlyTrashed()->findOrFail($id), fn ($m) => $this->authorize($ability, $m)),
            'phase' => ProjectPhase::onlyTrashed()->whereIn('project_id', $ownedProjectIds)->findOrFail($id),
            'task' => tap(ProjectTask::onlyTrashed()->findOrFail($id), fn ($m) => $this->authorize($ability, $m)),
            'comment' => Comment::onlyTrashed()->where('user_id', $userId)->findOrFail($id),
            'attachment' => tap(Attachment::onlyTrashed()->findOrFail($id), fn ($m) => $this->authorize($ability, $m)),
            'cad' => CadColorStandard::onlyTrashed()->findOrFail($id),
            'template' => PhaseTemplate::onlyTrashed()->findOrFail($id),
            default => null,
        };
    }

    public function render()
    {
        $userId = Auth::id();
        $ownedProjectIds = Project::withTrashed()->where('user_id', $userId)->pluck('id');
        $ownedPhaseIds = ProjectPhase::withTrashed()->whereIn('project_id', $ownedProjectIds)->pluck('id');

        return view('livewire.trash-page', [
            'projects' => Project::onlyTrashed()->where('user_id', $userId)->latest('deleted_at')->get(),
            'phases' => ProjectPhase::onlyTrashed()->whereIn('project_id', $ownedProjectIds)->latest('deleted_at')->get(),
            'tasks' => ProjectTask::onlyTrashed()->whereIn('project_phase_id', $ownedPhaseIds)->latest('deleted_at')->get(),
            'comments' => Comment::onlyTrashed()->where('user_id', $userId)->latest('deleted_at')->get(),
            'attachments' => Attachment::onlyTrashed()->where('user_id', $userId)->latest('deleted_at')->get(),
            'cadStandards' => CadColorStandard::onlyTrashed()->latest('deleted_at')->get(),
            'templates' => PhaseTemplate::onlyTrashed()->latest('deleted_at')->get(),
        ]);
    }
}
