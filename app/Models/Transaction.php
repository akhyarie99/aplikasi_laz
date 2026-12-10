<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'donor_id',
        'is_anonymous',
        'gross_amount',
        'admin_fee',
        'net_amount',
        'payment_type',
        'payment_channel',
        'midtrans_transaction_id',
        'qr_url',
        'va_number',
        'midtrans_payload',
        'status',
        'paid_at',
        'expired_at',
        'wa_receipt_sent_at',
        'prayer_voice_generated_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'gross_amount' => 'integer',
            'admin_fee' => 'integer',
            'net_amount' => 'integer',
            'midtrans_payload' => 'array',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
            'wa_receipt_sent_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class, 'donor_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a unique invoice number in the format LAZ-YYYYMMDD-XXXX.
     */
    public static function generateInvoiceNumber(): string
    {
        $datePrefix = 'LAZ-' . now('Asia/Jakarta')->format('Ymd') . '-';

        do {
            $suffix = strtoupper(Str::random(4));
            $invoice = $datePrefix . $suffix;
        } while (self::where('invoice_number', $invoice)->exists());

        return $invoice;
    }

    public function getDisplayDonorNameAttribute(): string
    {
        if ($this->is_anonymous) {
            return 'Hamba Allah';
        }

        return $this->donor?->name ?? 'Donatur';
    }

    public function receiptVerificationToken(): string
    {
        return substr(hash_hmac('sha256', 'receipt:' . $this->invoice_number, (string) config('app.key')), 0, 10);
    }

    public function shortReceiptUrl(): string
    {
        return route('receipts.short', [
            'invoiceNumber' => $this->invoice_number,
            'token' => $this->receiptVerificationToken(),
        ]);
    }
}
