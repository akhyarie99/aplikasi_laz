<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone_whatsapp',
        'email',
        'gender',
        'city',
        'address',
        'npwp',
        'nik',
        'avatar_path',
        'wa_crm_contact_id',
        'monthly_donation_target',
        'reminder_sedekah_subuh',
        'reminder_sedekah_friday',
    ];

    protected function casts(): array
    {
        return [
            'monthly_donation_target' => 'integer',
            'reminder_sedekah_subuh' => 'boolean',
            'reminder_sedekah_friday' => 'boolean',
        ];
    }

    protected $appends = [
        'avatar_url',
    ];

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://')) {
            return $this->avatar_path;
        }

        return asset('storage/' . ltrim($this->avatar_path, '/'));
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'donor_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(DonorCategory::class, 'donor_donor_category');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'donor_id');
    }
}
