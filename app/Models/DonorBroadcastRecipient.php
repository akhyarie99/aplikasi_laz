<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorBroadcastRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'donor_broadcast_id',
        'donor_id',
        'donor_name',
        'phone_whatsapp',
        'rendered_message',
        'status',
        'error_message',
        'scheduled_for',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(DonorBroadcast::class, 'donor_broadcast_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class, 'donor_id');
    }
}
