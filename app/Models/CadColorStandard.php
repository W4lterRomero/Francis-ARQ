<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CadColorStandard extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'rgb_code',
        'hex_preview',
        'usage_notes',
        'applies_to_phases',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'applies_to_phases' => 'array',
            'sort_order' => 'integer',
        ];
    }
}
