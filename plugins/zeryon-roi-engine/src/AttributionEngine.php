<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

/**
 * Computes weighted attribution of KPI deltas to training benefit
 */
class AttributionEngine
{
    /**
     * Compute benefit from a KPI delta
     *
     * @param float $deltaRaw Raw KPI delta
     * @param array<string, mixed> $kpiMapping KPI mapping with weight
     * @param array<string, mixed> $kpiDefinition KPI definition with monetization_factor
     * @return float Benefit in EUR (can be negative)
     */
    public function computeBenefit(float $deltaRaw, array $kpiMapping, array $kpiDefinition): float
    {
        $weight = (float) ($kpiMapping['weight'] ?? 0.0);
        $monetizationFactor = (float) ($kpiDefinition['monetization_factor'] ?? 0.0);

        return $this->computeWeightedAttribution($deltaRaw, $weight, $monetizationFactor);
    }

    /**
     * Compute weighted attribution
     *
     * @param float $deltaRaw Raw delta value
     * @param float $weight Attribution weight (0.0 - 1.0)
     * @param float $monetizationFactor EUR value per unit of delta
     * @return float Benefit in EUR
     */
    public function computeWeightedAttribution(float $deltaRaw, float $weight, float $monetizationFactor): float
    {
        return $deltaRaw * $monetizationFactor * $weight;
    }
}
