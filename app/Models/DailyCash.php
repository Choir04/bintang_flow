<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCash extends Model
{
    use HasFactory;

    protected $fillable = [
        'cash_date',
        'morning_start',
        'morning_end',
        'night_end',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'cash_date' => 'date',
            'morning_start' => 'integer',
            'morning_end' => 'integer',
            'night_end' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
