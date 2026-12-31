<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A point marked on a sheet. Position is a fraction of the page, and it hangs from the sheet key
 * instead of one revision, so it stays in place when a new revision arrives.
 */
class SitePin extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'project_id',
        'sheet_key',
        'page',
        'x',
        'y',
        'body',
        'responsible',
        'created_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'x' => 'float',
            'y' => 'float',
            'closed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }
}
