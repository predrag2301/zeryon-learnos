<?php

declare(strict_types=1);

namespace Zeryon\CohortEngine;

use Zeryon\KpiEngine\KpiDeltaCalculator;
use Zeryon\DataStore\Repositories\CohortComparisonRepository;

/**
 * Service for computing and storing cohort-level KPI comparisons
 */
class CohortSnapshotService
{
    private CohortComparisonRepository $repository;
    private KpiDeltaCalculator $deltaCalculator;

    public function __construct()
    {
        $this->repository = new CohortComparisonRepository();
        $this->deltaCalculator = new KpiDeltaCalculator();
    }

    /**
     * Compute trained vs control cohort deltas and store
     *
     * @param string $trainedCohortId
     * @param string|null $controlCohortId
     * @param string $kpiId
     * @param string $trainingId
     * @return void
     */
    public function computeAndStore(
        string $trainedCohortId,
        ?string $controlCohortId,
        string $kpiId,
        string $trainingId
    ): void {
        // Compute trained cohort delta
        $trainedDelta = $this->deltaCalculator->computeForCohort($trainedCohortId, $kpiId, $trainingId);

        $controlDelta = null;
        if ($controlCohortId) {
            $controlDelta = $this->deltaCalculator->computeForCohort($controlCohortId, $kpiId, $trainingId);
        }

        // Store comparison
        $this->repository->insert([
            'training_id'              => $trainingId,
            'kpi_id'                   => $kpiId,
            'trained_cohort_id'        => $trainedCohortId,
            'control_cohort_id'        => $controlCohortId,
            'trained_mean_delta_raw'   => $trainedDelta->meanDeltaRaw,
            'trained_mean_delta_normalized' => $trainedDelta->meanDeltaNormalized,
            'trained_valid_count'      => $trainedDelta->validCount,
            'trained_excluded_count'   => $trainedDelta->excludedCount,
            'control_mean_delta_raw'   => $controlDelta?->meanDeltaRaw,
            'control_mean_delta_normalized' => $controlDelta?->meanDeltaNormalized,
            'control_valid_count'      => $controlDelta?->validCount ?? 0,
            'control_excluded_count'   => $controlDelta?->excludedCount ?? 0,
        ]);
    }

    /**
     * Refresh cohort comparison read model for a training/KPI/period
     *
     * @param string $trainingId
     * @param string $kpiId
     * @param int $periodStart
     * @return void
     */
    public function refreshReadModel(string $trainingId, string $kpiId, int $periodStart): void
    {
        // This would be called after ROI computation to rebuild read models
        // Implementation depends on specific read model schema design
    }
}
