<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_name',
        'slug',
        'owner_name',
        'phone_whatsapp',
        'category',
        'city',
        'address',
        'promo_badge',
        'description',
        'partnership_scheme',
        'image_path',
        'website_url',
        'status',
        'is_featured',
        'views_count',
        'wa_clicks_count',
        'donor_id',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'views_count' => 'integer',
        'wa_clicks_count' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class, 'donor_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function getWhatsappUrlAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone_whatsapp) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }
        $msg = urlencode("Assalamu'alaikum, saya melihat promo {$this->business_name} dari aplikasi LAZ Al Azhar Cilacap.");

        return "https://wa.me/{$digits}?text={$msg}";
    }
}
