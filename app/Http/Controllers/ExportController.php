<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    use AuthorizesRequests;

    public function projectJson(Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load(['phases.tasks.comments', 'phases.tasks.attachments', 'activityLogs']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'project' => $project->toArray(),
        ];

        $filename = Str::slug($project->name).'-backup.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function projectCsv(Project $project): StreamedResponse
    {
        $this->authorize('view', $project);

        $project->load(['phases.tasks']);
        $filename = Str::slug($project->name).'-checklist.csv';

        return response()->streamDownload(function () use ($project) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fase Código', 'Fase Nombre', 'Tarea', 'Completada', 'Fecha Completado', 'Prioridad', 'Escala', 'RGB']);

            foreach ($project->phases as $phase) {
                foreach ($phase->tasks as $task) {
                    fputcsv($out, [
                        $phase->code,
                        $phase->name,
                        $task->title,
                        $task->is_completed ? 'SI' : 'NO',
                        $task->completed_at?->toDateTimeString() ?? '',
                        $task->priority,
                        $task->scale ?? '',
                        implode(' | ', $task->resolved_rgb_tokens),
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function projectPrint(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load(['phases' => fn ($q) => $q->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($tq) => $tq->where('is_completed', true)])->with('tasks')]);
        $total = $project->phases->sum('tasks_count');
        $completed = $project->phases->sum('completed_tasks_count');
        $progress = $total > 0 ? round(($completed / $total) * 100, 1) : 0;

        return view('exports.project-print', compact('project', 'total', 'completed', 'progress'));
    }

    public function accountJson(Request $request): Response
    {
        $user = $request->user();
        $projects = Project::where('user_id', $user->id)
            ->with(['phases.tasks.comments', 'phases.tasks.attachments'])
            ->get();

        $logs = ActivityLog::where('user_id', $user->id)
            ->orWhereIn('project_id', $projects->pluck('id'))
            ->latest('created_at')
            ->limit(2000)
            ->get();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => ['name' => $user->name, 'email' => $user->email],
            'projects' => $projects->toArray(),
            'activity_logs' => $logs->toArray(),
        ];

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="francis-planos-respaldo-completo.json"',
        ]);
    }

    public function logsExport(Request $request, string $format): Response|StreamedResponse
    {
        $user = $request->user();
        $projectIds = Project::withTrashed()->where('user_id', $user->id)->pluck('id');

        $query = ActivityLog::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('project_id', $projectIds))
            ->latest('created_at')
            ->latest('id');

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->input('project_id'));
        }
        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where('subject_label', 'like', $term);
        }

        $logs = $query->limit(5000)->get();

        if ($format === 'json') {
            return response(json_encode($logs->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="activity-logs.json"',
            ]);
        }

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Fecha', 'Acción', 'Entidad', 'Elemento', 'Proyecto ID', 'Antes', 'Después', 'Reversible', 'Batch UUID']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->id,
                    $log->created_at?->toDateTimeString(),
                    $log->action,
                    class_basename($log->subject_type),
                    $log->subject_label,
                    $log->project_id,
                    json_encode($log->old_values, JSON_UNESCAPED_UNICODE),
                    json_encode($log->new_values, JSON_UNESCAPED_UNICODE),
                    $log->is_reversible ? 'SI' : 'NO',
                    $log->batch_uuid,
                ]);
            }
            fclose($out);
        }, 'activity-logs.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
