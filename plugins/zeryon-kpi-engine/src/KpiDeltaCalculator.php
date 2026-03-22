<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

use Zeryon\DataStore\Repositories\KpiSnapshotRepository;
use Zeryon\DataStore\Repositories\CohortRepository;

/**
 * Calculates KPI deltas (before/after changes)
 */
class KpiDeltaCalculator
{
    private KpiSnapshotRepository $snapshotRepository;
    private CohortRepository $cohortRepository;

    public function __construct()
    {
        $this->snapshotRepository = new KpiSnapshotRepository();
        $this->cohortRepository = new CohortRepository();
    }

    /**
     * Compute delta for a user's KPI
     *
     * @param string $userId
     * @param string $kpiId
     * @param string $trainingId
     * @return DeltaResult|null NULL if either snapshot is missing
     */
    public function compute(string $userId, string $kpiId, string $trainingId): ?DeltaResult
    {
        $baseline = $this->snapshotRepository->findBaseline($userId, $kpiId, $trainingId);
        $postLag = $this->snapshotRepository->findPostLag($userId, $kpiId, $trainingId);

        // Return null if either snapshot is missing or marked as missing
        if (!$baseline || !$postLag) {
            return null;
        }

        if ($baseline['is_missing'] || $postLag['is_missing']) {
            return null;
        }

        $result = new DeltaResult();
        $result->baselineRaw = (float) $baseline['raw_value'];
        $result->postLagRaw = (float) $postLag['raw_value'];
        $result->deltaRaw = $result->postLagRaw - $result->baselineRaw;
        $result->deltaNormalized = ((float) $postLag['normalized_value']) - ((float) $baseline['normalized_value']);

        return $result;
    }

    /**
     * Compute mean delta for a cohort
     *
     * @param string $cohortId
     * @param string $kpiId
     * @param string $trainingId
     * @return CohortDeltaResult
     */
    public function computeForCohort(string $cohortId, string $kpiId, string $trainingId): CohortDeltaResult
    {
        $result = new CohortDeltaResult();

        // Get cohort members
        $members = $this->cohortRepository->getMembers($cohortId);

        $deltaRawValues = [];
        $deltaNormalizedValues = [];

        foreach ($members as $userId) {
            $delta = $this->compute($userId, $kpiId, $trainingId);

            if ($delta) {
                $deltaRawValues[] = $delta->deltaRaw;
                $deltaNormalizedValues[] = $delta->deltaNormalized;
                $result->validCount++;
            } else {
                $result->excludedCount++;
            }
        }

        // Compute means
        if ($result->validCount > 0) {
            $result->meanDeltaRaw = array_sum($deltaRawValues) / $result->validCount;
            $result->meanDeltaNormalized = array_sum($deltaNormalizedValues) / $result->validCount;
        } else {
            $result->meanDeltaRaw = null;
            $result->meanDeltaNormalized = null;
        }

        return $result;
    }
}

/**
 * Data transfer object for delta result
 */
class DeltaResult
{
    public float $deltaRaw;
    public float $deltaNormalized;
    public float $baselineRaw;
    public float $postLagRaw;
}

/**
 * Data transfer object for cohort delta result
 */
class CohortDeltaResult
{
    public ?float $meanDeltaRaw = null;
    public ?float $meanDeltaNormalized = null;
    public int $validCount = 0;
    public int $excludedCount = 0;
}
