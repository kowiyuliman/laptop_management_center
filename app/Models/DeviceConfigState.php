<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceConfigState extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'config_type',
        'desired_config',
        'reported_config',
        'last_verified_at',
        'sync_status',
    ];

    protected function casts(): array
    {
        return [
            'desired_config' => 'array',
            'reported_config' => 'array',
            'last_verified_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }
}

