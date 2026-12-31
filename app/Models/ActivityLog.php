<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'project_id',
        'batch_uuid',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'old_values',
        'new_values',
        'is_reversible',
        'reverted_log_id',
        'reverted_at',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'is_reversible' => 'boolean',
            'reverted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('ActivityLog es estrictamente append-only y no puede modificarse.');
        });

        static::deleting(function () {
            throw new RuntimeException('ActivityLog es estrictamente append-only y no puede eliminarse.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function revertedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverted_log_id');
    }

    public function revertEntries(): HasMany
    {
        return $this->hasMany(self::class, 'reverted_log_id');
    }

    public function wasReverted(): bool
    {
        return $this->reverted_at !== null || $this->revertEntries()->exists();
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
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
            'sheet_uploaded' => 'Hoja subida',
            'sheet_approved' => 'Hoja aprobada',
            'sheet_withdrawn' => 'Hoja retirada de obra',
            'sheet_deleted' => 'Hoja eliminada',
            'pin_added' => 'Punto marcado',
            'pin_closed' => 'Punto resuelto',
            'pin_reopened' => 'Punto abierto de nuevo',
            'client_link_created' => 'Enlace de cliente creado',
            'client_link_removed' => 'Enlace de cliente desactivado',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
