<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hadith extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'narrator',
        'arabic_text',
        'latin_text',
        'translation',
        'category',
        'is_memorization_target',
    ];

    protected function casts(): array
    {
        return [
            'is_memorization_target' => 'boolean',
        ];
    }
}
