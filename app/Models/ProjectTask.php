<?php

namespace App\Models;

use App\Support\RgbHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectTask extends Model
{
    use HasFactory, SoftDeletes;

    public const PRIORITIES = [
        'normal' => 'Normal',
        'alta' => 'Alta',
        'critica' => 'Crítica',
    ];

    protected $fillable = [
        'project_phase_id',
        'title',
        'is_completed',
        'completed_at',
        'priority',
        'scale',
        'notes_markdown',
        'labels',
        'rgb_tokens',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'labels' => 'array',
            'rgb_tokens' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(ProjectPhase::class, 'project_phase_id');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    /**
     * Combine explicitly assigned rgb_tokens with any detected inline in title.
     *
     * @return list<string>
     */
    public function getResolvedRgbTokensAttribute(): array
    {
        $explicit = is_array($this->rgb_tokens) ? $this->rgb_tokens : [];
        $detected = RgbHelper::extractFromText($this->title);

        return array_values(array_unique(array_merge($explicit, $detected)));
    }
}
