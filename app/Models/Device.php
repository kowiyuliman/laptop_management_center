<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'mesh_device_id',
        'mesh_group_id',
        'hostname',
        'os_name',
        'os_version',
        'ip_address',
        'mac_address',
        'connection_status',
        'last_seen_at',
        'last_synced_at',
    ];

    protected $appends = ['room_number', 'room_name'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(DeviceGroup::class, 'device_group_members', 'device_id', 'device_group_id')
            ->withTimestamps();
    }

    public function configStates(): HasMany
    {
        return $this->hasMany(DeviceConfigState::class);
    }

    public function wallpaperState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'wallpaper');
    }

    public function powerState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'power_profile');
    }

    public function screenLockState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'screen_lock');
    }

    public function usbStorageState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'usb_storage');
    }

    public function powerActionState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'power_action');
    }

    public function powerRestartScheduleState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'power_schedule_restart');
    }

    public function powerShutdownScheduleState(): HasOne
    {
        return $this->hasOne(DeviceConfigState::class)->where('config_type', 'power_schedule_shutdown');
    }

    public function deploymentItems(): HasMany
    {
        return $this->hasMany(DeploymentItem::class);
    }

    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('connection_status', 'online');
    }

    public function scopeOffline(Builder $query): Builder
    {
        return $query->where('connection_status', 'offline');
    }

    public function isOnline(): bool
    {
        return $this->connection_status === 'online';
    }

    public function getRoomNumberAttribute(): ?string
    {
        if (!$this->ip_address) {
            return null;
        }
        if (preg_match('/^192\.168\.(\d+)\./', $this->ip_address, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function getRoomNameAttribute(): ?string
    {
        $room = $this->room_number;
        return $room !== null ? "Ruangan {$room}" : null;
    }

    public function scopeInRoom(Builder $query, string|int $room): Builder
    {
        return $query->where('ip_address', 'like', "192.168.{$room}.%");
    }
}

