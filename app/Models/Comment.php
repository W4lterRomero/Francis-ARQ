<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    public const TAGS = [
        'nota' => 'Nota',
        'revision' => 'Revisión',
        'obra' => 'Obra',
        'cliente' => 'Cliente',
        'bloqueado' => 'Bloqueado',
        'aprobado' => 'Aprobado',
    ];

    protected $fillable = [
        'user_id',
        'commentable_type',
        'commentable_id',
        'tag',
        'body',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
