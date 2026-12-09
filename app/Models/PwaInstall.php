<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PwaInstall extends Model
{
    protected $fillable = [
        'device_uuid',
        'platform',
        'browser',
        'install_source',
        'user_agent',
        'installed_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
