<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Services\ProjectActions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ActivityLogsPage extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url]
    public string $projectId = '';

    #[Url]
    public string $actionFilter = '';

    #[Url]
    public string $search = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingProjectId(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function revertLog(int $logId, ProjectActions $actions): void
    {
        $log = ActivityLog::findOrFail($logId);
        $this->authorize('revert', $log);

        $res = $actions->revertLog($log);
        $this->dispatch('toast', message: $res['message'], type: $res['ok'] ? 'success' : 'error');
    }

    public function clearFilters(): void
    {
        $this->reset(['projectId', 'actionFilter', 'search', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $userId = Auth::id();
        $projects = Project::withTrashed()->where('user_id', $userId)->orderBy('name')->get(['id', 'name']);
        $projectIds = $projects->pluck('id');

        $query = ActivityLog::query()
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhereIn('project_id', $projectIds))
            ->with(['user', 'project'])
            ->withExists('revertEntries')
            ->latest('created_at')
            ->latest('id');

        if ($this->projectId !== '') {
            $query->where('project_id', (int) $this->projectId);
        }
        if ($this->actionFilter !== '') {
            $query->where('action', $this->actionFilter);
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where('subject_label', 'like', $term);
        }
        if ($this->dateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        $actionsList = [
            'created' => 'Creado',
            'updated' => 'Editado',
            'toggled' => 'Estado check',
            'bulk_toggled' => 'Check masivo',
            'reordered' => 'Reordenado',
            'moved' => 'Movido',
            'trashed' => 'En papelera',
            'restored' => 'Restaurado',
            'force_deleted' => 'Eliminado definitivo',
            'reverted' => 'Revertido',
            'comment_added' => 'Comentario agregado',
            'comment_updated' => 'Comentario editado',
            'comment_trashed' => 'Comentario en papelera',
            'attachment_uploaded' => 'Adjunto subido',
            'attachment_trashed' => 'Adjunto en papelera',
            'synced' => 'Sincronizado',
            'duplicated' => 'Duplicado',
        ];

        return view('livewire.activity-logs-page', [
            'logs' => $query->paginate(40),
            'projects' => $projects,
            'actionsList' => $actionsList,
            'hasFilters' => $this->projectId !== '' || $this->actionFilter !== '' || trim($this->search) !== '' || $this->dateFrom !== '' || $this->dateTo !== '',
        ]);
    }
}
