<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationSyncRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'integration',
        'status',
        'started_at',
        'finished_at',
        'records_processed',
        'error_summary',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'records_processed' => 'integer',
        ];
    }
}

