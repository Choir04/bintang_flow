<?php

namespace App\Services;

use App\Models\StoreSetting;

class BannerPricingService
{
    /**
     * Aturan acuan ukuran bahan banner (berlaku sama untuk Reguler & Express):
     * - <= 100 cm        => 100 cm (1 m)
     * - > 100 s.d. 150   => 150 cm (1.5 m)
     * - > 150 s.d. 200   => 200 cm (2 m)
     * - > 200 s.d. 300   => 300 cm (3 m)
     * - > 300 cm         => kelipatan 100 cm ke atas (310–400 => 400 cm, 410–500 => 500 cm, dst.)
     */
    public function billedDimensionCm(float $actualCm): int
    {
        if ($actualCm <= 100) {
            return 100;
        }
        if ($actualCm <= 150) {
            return 150;
        }
        if ($actualCm <= 200) {
            return 200;
        }
        if ($actualCm <= 300) {
            return 300;
        }

        return (int) (ceil($actualCm / 100) * 100);
    }

    /**
     * Hitung subtotal item banner secara akurat di sisi server.
     *
     * @param  array{
     *     actual_length_cm: float|int|string,
     *     actual_width_cm: float|int|string,
     *     quantity?: int|string,
     *     is_express?: bool|int|string,
     *     express_tier?: string|null,
     *     price_per_m2_applied?: int|string|null,
     *     has_design?: bool|int|string,
     *     has_eyelet?: bool|int|string,
     *     pocket_count?: int|string,
     * }  $input
     * @return array{
     *     actual_length_cm: float,
     *     actual_width_cm: float,
     *     billed_length_cm: int,
     *     billed_width_cm: int,
     *     area_m2: float,
     *     quantity: int,
     *     is_express: bool,
     *     express_duration_label: string|null,
     *     price_per_m2_applied: int,
     *     is_price_overridden: bool,
     *     has_design: bool,
     *     has_eyelet: bool,
     *     pocket_count: int,
     *     base_print_amount: int,
     *     design_amount: int,
     *     eyelet_amount: int,
     *     pocket_amount: int,
     *     subtotal_amount: int,
     * }
     */
    public function calculate(array $input, StoreSetting $setting, bool $allowPriceOverride = false): array
    {
        $actualLength = max(1.0, (float) ($input['actual_length_cm'] ?? 0));
        $actualWidth = max(1.0, (float) ($input['actual_width_cm'] ?? 0));
        $quantity = max(1, (int) ($input['quantity'] ?? 1));
        $isExpress = filter_var($input['is_express'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $tiers = $setting->expressTiers();
        $expressLabel = null;
        $defaultPrice = (int) $setting->banner_price_per_m2;

        if ($isExpress) {
            $tierKey = (string) ($input['express_tier'] ?? 'max_1d');
            if (!isset($tiers[$tierKey])) {
                $tierKey = 'max_1d';
            }
            $expressLabel = $tiers[$tierKey]['label'];
            $defaultPrice = $tiers[$tierKey]['price'];
        }

        $priceInput = $input['price_per_m2_applied'] ?? null;
        $pricePerM2 = $defaultPrice;
        $isPriceOverridden = false;

        if ($allowPriceOverride && $priceInput !== null && $priceInput !== '' && (int) $priceInput >= 0) {
            $pricePerM2 = (int) $priceInput;
            $isPriceOverridden = ($pricePerM2 !== $defaultPrice);
        }

        $billedLength = $this->billedDimensionCm($actualLength);
        $billedWidth = $this->billedDimensionCm($actualWidth);
        $areaM2 = ($billedLength / 100) * ($billedWidth / 100);

        $hasDesign = filter_var($input['has_design'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $hasEyelet = filter_var($input['has_eyelet'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pocketCount = max(0, (int) ($input['pocket_count'] ?? 0));

        $basePrintAmount = (int) round($areaM2 * $pricePerM2) * $quantity;
        $designAmount = $hasDesign ? (int) $setting->design_fee : 0;
        $eyeletAmount = $hasEyelet ? ((int) $setting->eyelet_fee * $quantity) : 0;
        $pocketAmount = $pocketCount * (int) $setting->pocket_fee;

        $subtotalAmount = $basePrintAmount + $designAmount + $eyeletAmount + $pocketAmount;

        return [
            'actual_length_cm' => $actualLength,
            'actual_width_cm' => $actualWidth,
            'billed_length_cm' => $billedLength,
            'billed_width_cm' => $billedWidth,
            'area_m2' => round($areaM2, 4),
            'quantity' => $quantity,
            'is_express' => $isExpress,
            'express_duration_label' => $expressLabel,
            'price_per_m2_applied' => $pricePerM2,
            'is_price_overridden' => $isPriceOverridden,
            'has_design' => $hasDesign,
            'has_eyelet' => $hasEyelet,
            'pocket_count' => $pocketCount,
            'base_print_amount' => $basePrintAmount,
            'design_amount' => $designAmount,
            'eyelet_amount' => $eyeletAmount,
            'pocket_amount' => $pocketAmount,
            'subtotal_amount' => $subtotalAmount,
        ];
    }
}
