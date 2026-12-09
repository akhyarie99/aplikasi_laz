<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'donor_id',
        'endpoint',
        'public_key',
        'auth_token',
        'content_encoding',
        'role_group',
        'notify_dzikir_daily',
        'notify_prayer_times',
        'city_id',
        'notify_sedekah_subuh',
        'notify_friday_kahfi',
        'notify_fasting_sunnah',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'notify_dzikir_daily' => 'boolean',
            'notify_prayer_times' => 'boolean',
            'notify_sedekah_subuh' => 'boolean',
            'notify_friday_kahfi' => 'boolean',
            'notify_fasting_sunnah' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class, 'donor_id');
    }
}
