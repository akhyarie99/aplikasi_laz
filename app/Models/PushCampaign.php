<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushCampaign extends Model
{
    protected $fillable = [
        'uuid',
        'announcement_id',
        'title',
        'body',
        'target_url',
        'target_group',
        'sent_count',
        'failed_count',
        'expired_count',
        'delivered_count',
        'clicked_count',
        'wa_clicks_count',
        'created_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'expired_count' => 'integer',
            'delivered_count' => 'integer',
            'clicked_count' => 'integer',
            'wa_clicks_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveryRate(): float
    {
        if ($this->sent_count <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->delivered_count / $this->sent_count) * 100, 1));
    }

    public function openRate(): float
    {
        $base = $this->delivered_count > 0 ? $this->delivered_count : $this->sent_count;
        if ($base <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->clicked_count / $base) * 100, 1));
    }
}
