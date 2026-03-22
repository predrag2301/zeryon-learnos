<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

/**
 * Normalizes KPI raw values to 0-100 scale
 */
class KpiNormalizer
{
    /**
     * Normalize a raw value to 0-100 scale
     *
     * @param float $rawValue The raw value to normalize
     * @param float $minValue Minimum possible value
     * @param float $maxValue Maximum possible value
     * @return float Normalized value between 0.0 and 100.0, rounded to 4 decimals
     */
    public function normalize(float $rawValue, float $minValue, float $maxValue): float
    {
        // Handle edge case: min == max
        if ($minValue >= $maxValue) {
            return 0.0;
        }

        // Formula: ((raw - min) / (max - min)) * 100
        $normalized = (($rawValue - $minValue) / ($maxValue - $minValue)) * 100.0;

        // Clamp to [0.0, 100.0]
        $normalized = max(0.0, min(100.0, $normalized));

        // Round to 4 decimal places
        return round($normalized, 4);
    }

    /**
     * Denormalize a normalized value back to raw scale
     *
     * @param float $normalizedValue Value between 0.0 and 100.0
     * @param float $minValue Minimum possible value
     * @param float $maxValue Maximum possible value
     * @return float Raw value on original scale
     */
    public function denormalize(float $normalizedValue, float $minValue, float $maxValue): float
    {
        // Inverse: (normalized / 100) * (max - min) + min
        return ($normalizedValue / 100.0) * ($maxValue - $minValue) + $minValue;
    }
}
