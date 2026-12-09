<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonorBroadcast extends Model
{
    use HasFactory;

    protected $fillable = [
        'donor_category_id',
        'title',
        'message',
        'target_url',
        'image_path',
        'channels',
        'push_target_group',
        'schedule_mode',
        'scheduled_at',
        'safe_mode',
        'min_delay_seconds',
        'max_delay_seconds',
        'batch_size',
        'batch_pause_minutes',
        'daily_limit',
        'active_start_hour',
        'active_end_hour',
        'status',
        'wa_total',
        'wa_sent_count',
        'wa_failed_count',
        'push_sent_count',
        'dispatched_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'scheduled_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'safe_mode' => 'boolean',
            'min_delay_seconds' => 'integer',
            'max_delay_seconds' => 'integer',
            'batch_size' => 'integer',
            'batch_pause_minutes' => 'integer',
            'daily_limit' => 'integer',
            'active_start_hour' => 'integer',
            'active_end_hour' => 'integer',
            'wa_total' => 'integer',
            'wa_sent_count' => 'integer',
            'wa_failed_count' => 'integer',
            'push_sent_count' => 'integer',
        ];
    }

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DonorCategory::class, 'donor_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(DonorBroadcastRecipient::class, 'donor_broadcast_id');
    }
}
