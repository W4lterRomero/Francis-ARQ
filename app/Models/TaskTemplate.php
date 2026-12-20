<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'phase_template_id',
        'title',
        'default_scale',
        'notes',
        'rgb_tokens',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rgb_tokens' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function phaseTemplate(): BelongsTo
    {
        return $this->belongsTo(PhaseTemplate::class);
    }
}
