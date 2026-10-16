<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DeviceGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'mesh_group_id',
        'source',
    ];

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_group_members', 'device_group_id', 'device_id')
            ->withTimestamps();
    }
}

