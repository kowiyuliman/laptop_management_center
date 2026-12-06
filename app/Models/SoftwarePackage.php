<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoftwarePackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'version',
        'description',
        'category',
        'source_type',
        'package_id',
        'download_url',
        'file_path',
        'file_name',
        'file_size',
        'installer_type',
        'install_args',
        'uninstall_args',
        'process_names',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'file_size' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

