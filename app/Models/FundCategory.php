<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
    ];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'category_id');
    }
}
