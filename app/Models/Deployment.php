<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deployment extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'status',
        'target_type',
        'wallpaper_id',
        'power_profile_id',
        'payload',
        'created_by',
        'approved_by',
        'scheduled_at',
        'started_at',
        'finished_at',
    ];

    protected $appends = [
        'target_count',
        'succeeded_count',
        'failed_count',
        'pending_count',
        'success_rate',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeploymentItem::class);
    }

    public function wallpaper(): BelongsTo
    {
        return $this->belongsTo(Wallpaper::class);
    }

    public function powerProfile(): BelongsTo
    {
        return $this->belongsTo(PowerProfile::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getTargetCountAttribute(): int
    {
        if (array_key_exists('target_count', $this->attributes)) {
            return (int) $this->attributes['target_count'];
        }
        return $this->items()->count();
    }

    public function getSucceededCountAttribute(): int
    {
        if (array_key_exists('succeeded_count', $this->attributes)) {
            return (int) $this->attributes['succeeded_count'];
        }
        return $this->items()->where('status', 'succeeded')->count();
    }

    public function getFailedCountAttribute(): int
    {
        if (array_key_exists('failed_count', $this->attributes)) {
            return (int) $this->attributes['failed_count'];
        }
        return $this->items()->where('status', 'failed')->count();
    }

    public function getPendingCountAttribute(): int
    {
        if (array_key_exists('pending_count', $this->attributes)) {
            return (int) $this->attributes['pending_count'];
        }
        return $this->items()->whereIn('status', ['pending', 'running'])->count();
    }

    public function getSuccessRateAttribute(): float
    {
        $total = $this->target_count;
        if ($total === 0) {
            return 0.0;
        }

        return round(($this->succeeded_count / $total) * 100, 1);
    }
}

