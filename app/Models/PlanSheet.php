<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanSheet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'sheet_key',
        'code',
        'name',
        'level',
        'revision',
        'disk',
        'path',
        'original_name',
        'size_bytes',
        'source_path',
        'source_modified',
        'uploaded_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'size_bytes' => 'integer',
            'source_modified' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->whereNotNull('approved_at');
    }

    public function label(): string
    {
        return trim("{$this->code} {$this->name}");
    }
}
