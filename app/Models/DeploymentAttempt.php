<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeploymentAttempt extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'deployment_item_id',
        'attempt_number',
        'result',
        'exit_code',
        'started_at',
        'finished_at',
        'result_summary',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'exit_code' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function deploymentItem(): BelongsTo
    {
        return $this->belongsTo(DeploymentItem::class);
    }
}

