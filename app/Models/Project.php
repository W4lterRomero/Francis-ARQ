<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'en_progreso' => 'En progreso',
        'en_revision' => 'En revisión',
        'completado' => 'Completado',
        'archivado' => 'Archivado',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'client_name',
        'location',
        'base_scale',
        'due_date',
        'responsible',
        'revision',
        'status',
        'notes_markdown',
        'custom_fields',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'custom_fields' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(ProjectPhase::class)->orderBy('sort_order')->orderBy('id');
    }

    public function tasks(): HasManyThrough
    {
        return $this->hasManyThrough(ProjectTask::class, ProjectPhase::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at')->latest('id');
    }

    public function getProgressAttribute(): float
    {
        $total = $this->tasks_count ?? $this->tasks()->count();
        if ($total === 0) {
            return 0.0;
        }
        $completed = $this->completed_tasks_count ?? $this->tasks()->where('is_completed', true)->count();

        return round(($completed / $total) * 100, 1);
    }
}
