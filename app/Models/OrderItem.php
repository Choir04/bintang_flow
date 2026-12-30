<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'item_type',
        'description',
        'is_express',
        'express_duration_label',
        'price_per_m2_applied',
        'is_price_overridden',
        'actual_length_cm',
        'actual_width_cm',
        'billed_length_cm',
        'billed_width_cm',
        'quantity',
        'has_design',
        'has_eyelet',
        'pocket_count',
        'subtotal_amount',
    ];

    protected function casts(): array
    {
        return [
            'is_express' => 'boolean',
            'price_per_m2_applied' => 'integer',
            'is_price_overridden' => 'boolean',
            'actual_length_cm' => 'float',
            'actual_width_cm' => 'float',
            'billed_length_cm' => 'integer',
            'billed_width_cm' => 'integer',
            'quantity' => 'integer',
            'has_design' => 'boolean',
            'has_eyelet' => 'boolean',
            'pocket_count' => 'integer',
            'subtotal_amount' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getBilledAreaM2Attribute(): float
    {
        if ($this->item_type !== 'banner' || !$this->billed_length_cm || !$this->billed_width_cm) {
            return 0.0;
        }
        return round(($this->billed_length_cm / 100) * ($this->billed_width_cm / 100), 4);
    }
}
