<?php

namespace App\Models;

use App\Support\RupiahHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'code',
        'title',
        'slug',
        'description',
        'prayer_text_template',
        'prayer_voice_path',
        'prayer_voice_mode',
        'prayer_voice_language',
        'prayer_voice_gender',
        'prayer_voice_script',
        'image_path',
        'target_amount',
        'start_date',
        'end_date',
        'is_featured',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FundCategory::class, 'category_id');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'program_id');
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(Disbursement::class, 'program_id');
    }

    public function getCollectedAmountAttribute(): int
    {
        return (int) $this->transactionItems()
            ->whereHas('transaction', fn ($q) => $q->where('status', 'paid'))
            ->sum('amount');
    }

    public function getDisbursedAmountAttribute(): int
    {
        return (int) $this->disbursements()->sum('amount');
    }

    /**
     * Render personalized prayer text with placeholders ({nama}, {program}, {nominal}).
     */
    public function renderPrayerText(string $donorName, int $amount): string
    {
        $formattedAmount = 'Rp ' . number_format($amount, 0, ',', '.');
        $terbilangAmount = strtolower(RupiahHelper::terbilang($amount));

        $template = trim((string) $this->prayer_text_template);
        if ($template === '') {
            $template = "Assalamu'alaikum warahmatullahi wabarakatuh Bapak/Ibu {nama}.\n\n"
                . "Jazakumullahu khairan katsiran atas donasi Anda sebesar {nominal} untuk program {program}.\n\n"
                . "Ājarakallāhu fīmā a'thaita, wa bāraka fīmā abqaita, wa ja'alahu laka thahūrā.\n"
                . "Semoga Allah membalas kebaikan Bapak/Ibu {nama} dengan pahala berlipat, memberkahi harta dan keluarga, serta menjadikannya amal jariyah yang terus mengalir. Aamiin.";
        }

        $rendered = str_replace(
            ['{nama}', '{nama_sapaan}', '{program}', '{nominal}', '{nominal_terbilang}'],
            [$donorName, $donorName, $this->title, $formattedAmount, $terbilangAmount],
            $template
        );

        return preg_replace('/\[\/?(ar|id|en)\]/i', '', $rendered) ?? $rendered;
    }
}
