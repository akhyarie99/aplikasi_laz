<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'image_path',
        'cta_label',
        'cta_url',
        'is_published',
        'schedule_mode',
        'scheduled_at',
        'recurrence_type',
        'recurrence_day',
        'recurrence_time',
        'broadcast_channels',
        'broadcast_target_group',
        'broadcast_donor_category_id',
        'is_schedule_active',
        'published_at',
        'last_pushed_at',
        'last_scheduled_run_at',
        'views_count',
        'wa_clicks_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_schedule_active' => 'boolean',
            'scheduled_at' => 'datetime',
            'recurrence_day' => 'integer',
            'broadcast_donor_category_id' => 'integer',
            'broadcast_channels' => 'array',
            'published_at' => 'datetime',
            'last_pushed_at' => 'datetime',
            'last_scheduled_run_at' => 'datetime',
            'views_count' => 'integer',
            'wa_clicks_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function broadcastDonorCategory(): BelongsTo
    {
        return $this->belongsTo(DonorCategory::class, 'broadcast_donor_category_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function scheduleSummary(): ?string
    {
        if ($this->schedule_mode === 'once' && $this->scheduled_at) {
            $dt = $this->scheduled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i');
            return $this->is_schedule_active
                ? "Terjadwal: {$dt} WIB"
                : "Terkirim sesuai jadwal ({$dt} WIB)";
        }

        if ($this->schedule_mode === 'recurring' && $this->recurrence_type) {
            $time = $this->recurrence_time ?: '06:30';
            $days = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            $prefix = match ($this->recurrence_type) {
                'daily' => 'Setiap Hari',
                'weekly' => 'Setiap ' . ($days[(int) $this->recurrence_day] ?? 'Jumat'),
                'monthly' => 'Setiap Tanggal ' . ((int) ($this->recurrence_day ?: 1)),
                default => 'Rutin',
            };

            $status = $this->is_schedule_active ? '' : ' (Nonaktif)';
            return "Rutin: {$prefix}, {$time} WIB{$status}";
        }

        return null;
    }
}
