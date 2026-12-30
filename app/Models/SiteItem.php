<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteItem extends Model
{
    use SoftDeletes;

    public const PROGRESS_STEPS = [0, 25, 50, 75, 100];

    /**
     * Starting proposal, editable per project. Sheet codes follow ARQINTERNO's numbering.
     */
    public const SUGGESTED = [
        ['name' => 'Trazo y excavación', 'sheet_code' => '09'],
        ['name' => 'Fundaciones', 'sheet_code' => '06'],
        ['name' => 'Paredes', 'sheet_code' => '05'],
        ['name' => 'Entrepiso', 'sheet_code' => '07'],
        ['name' => 'Techo', 'sheet_code' => null],
        ['name' => 'Instalaciones hidráulicas', 'sheet_code' => '11'],
        ['name' => 'Instalaciones eléctricas', 'sheet_code' => '10'],
        ['name' => 'Acabados', 'sheet_code' => '08'],
        ['name' => 'Puertas y ventanas', 'sheet_code' => null],
        ['name' => 'Obras exteriores', 'sheet_code' => '01'],
    ];

    protected $fillable = [
        'project_id',
        'name',
        'sheet_code',
        'weight',
        'progress',
        'blocked_reason',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'progress' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }
}
