<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PowerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'ac_screen_timeout',
        'ac_sleep_timeout',
        'dc_screen_timeout',
        'dc_sleep_timeout',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'ac_screen_timeout' => 'integer',
            'ac_sleep_timeout' => 'integer',
            'dc_screen_timeout' => 'integer',
            'dc_sleep_timeout' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class);
    }

    /**
     * Standard JSON format as defined in PRD Section 6
     */
    public function toConfigPayload(): array
    {
        return [
            'version' => 1,
            'profile_id' => $this->id,
            'profile_name' => $this->name,
            'ac' => [
                'screen_timeout_minutes' => $this->ac_screen_timeout,
                'sleep_timeout_minutes' => $this->ac_sleep_timeout,
            ],
            'battery' => [
                'screen_timeout_minutes' => $this->dc_screen_timeout,
                'sleep_timeout_minutes' => $this->dc_sleep_timeout,
            ],
        ];
    }
}

