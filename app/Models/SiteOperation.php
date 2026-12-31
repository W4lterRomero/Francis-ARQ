<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteOperation extends Model
{
    protected $fillable = [
        'uuid',
        'project_id',
        'user_id',
        'type',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }
}
