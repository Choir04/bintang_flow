<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_name',
        'address',
        'phone',
        'banner_price_per_m2',
        'express_1_2h_price',
        'express_3_5h_price',
        'express_6_12h_price',
        'express_max_1d_price',
        'design_fee',
        'eyelet_fee',
        'pocket_fee',
        'remaining_cash_note',
        'debt_note',
    ];

    protected function casts(): array
    {
        return [
            'banner_price_per_m2' => 'integer',
            'express_1_2h_price' => 'integer',
            'express_3_5h_price' => 'integer',
            'express_6_12h_price' => 'integer',
            'express_max_1d_price' => 'integer',
            'design_fee' => 'integer',
            'eyelet_fee' => 'integer',
            'pocket_fee' => 'integer',
            'remaining_cash_note' => 'integer',
            'debt_note' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'store_name' => 'Bintang Florist & Digital Printing',
                'address' => null,
                'phone' => null,
                'banner_price_per_m2' => 20000,
                'express_1_2h_price' => 50000,
                'express_3_5h_price' => 45000,
                'express_6_12h_price' => 35000,
                'express_max_1d_price' => 30000,
                'design_fee' => 10000,
                'eyelet_fee' => 5000,
                'pocket_fee' => 10000,
                'remaining_cash_note' => 0,
                'debt_note' => 0,
            ]
        );
    }

    /**
     * @return array<string, array{label: string, price: int}>
     */
    public function expressTiers(): array
    {
        return [
            '1_2h' => ['label' => 'Express 1–2 Jam Selesai', 'price' => (int) $this->express_1_2h_price],
            '3_5h' => ['label' => 'Express 3–5 Jam Selesai', 'price' => (int) $this->express_3_5h_price],
            '6_12h' => ['label' => 'Express 6–12 Jam Selesai', 'price' => (int) $this->express_6_12h_price],
            'max_1d' => ['label' => 'Express Selesai Hari Sama (Maks. 24 Jam)', 'price' => (int) $this->express_max_1d_price],
        ];
    }
}
