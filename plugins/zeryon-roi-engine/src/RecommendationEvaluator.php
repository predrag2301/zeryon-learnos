<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\RecommendationRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\KpiEngine\KpiDeltaCalculator;

/**
 * Rule-based recommendation engine for ROI insights
 */
class RecommendationEvaluator
{
    private RecommendationRepository $repository;
    private TrainingEventRepository $eventRepository;
    private KpiDefinitionRepository $kpiRepository;
    private KpiDeltaCalculator $deltaCalculator;

    public function __construct()
    {
        $this->repository = new RecommendationRepository();
        $this->eventRepository = new TrainingEventRepository();
        $this->kpiRepository = new KpiDefinitionRepository();
        $this->deltaCalculator = new KpiDeltaCalculator();
    }

    /**
     * Evaluate recommendations based on ROI result
     *
     * @param array<string, mixed> $roiResult ROI computation result
     * @param array<string> $cohortMembers User IDs in cohort
     * @param array<array<string, mixed>> $kpiMappings KPI mappings for training
     * @return void
     */
    public function evaluate(
        array $roiResult,
        array $cohortMembers,
        array $kpiMappings
    ): void {
        $trainingId = $roiResult['training_id'];
        $cohortId = $roiResult['cohort_id'];
        $roiPercentage = $roiResult['roi_percentage'];
        $totalCost = $roiResult['total_cost_eur'];
        $totalBenefit = $roiResult['total_benefit_eur'];

        // R1: High ROI flag
        $highRoiThreshold = $this->getThreshold('zeryon_threshold_high_roi', 200.0);
        if ($roiPercentage > $highRoiThreshold) {
            $this->repository->create([
                'training_id'     => $trainingId,
                'flag'            => 'HIGH_ROI',
                'severity'        => 'INFO',
                'message'         => sprintf('Strong ROI of %.1f%% — excellent return on learning investment', $roiPercentage),
                'data_summary'    => wp_json_encode(['roi_percentage' => $roiPercentage]),
            ]);
        }

        // R2: Low ROI flag
        $lowRoiThreshold = $this->getThreshold('zeryon_threshold_low_roi', 0.0);
        if ($roiPercentage < $lowRoiThreshold) {
            $this->repository->create([
                'training_id'     => $trainingId,
                'flag'            => 'LOW_ROI',
                'severity'        => 'CRITICAL',
                'message'         => sprintf('Low ROI of %.1f%% — review program effectiveness and content', $roiPercentage),
                'data_summary'    => wp_json_encode(['roi_percentage' => $roiPercentage]),
            ]);
        }

        // R3: Low completion rate with positive ROI
        $completionRate = $this->getCompletionRate($trainingId, $cohortMembers);
        if ($completionRate < 0.60 && $roiPercentage > 100.0) {
            $this->repository->create([
                'training_id'     => $trainingId,
                'flag'            => 'LOW_COMPLETION',
                'severity'        => 'WARNING',
                'message'         => sprintf(
                    'Completion rate %.1f%% is low — improving completion could increase ROI from %.1f%%',
                    $completionRate * 100,
                    $roiPercentage
                ),
                'data_summary'    => wp_json_encode(['completion_rate' => $completionRate]),
            ]);
        }

        // R4: Negative KPI impact
        foreach ($kpiMappings as $mapping) {
            $kpiId = $mapping['kpi_id'];
            $kpiDef = $this->kpiRepository->findById($kpiId);

            $meanDelta = $this->computeCohortMeanDelta($cohortMembers, $kpiId, $trainingId);
            if ($meanDelta !== null && $meanDelta < 0.0) {
                $this->repository->create([
                    'training_id'     => $trainingId,
                    'flag'            => 'NEGATIVE_KPI_IMPACT',
                    'severity'        => 'WARNING',
                    'message'         => sprintf(
                        'KPI "%s" shows negative mean delta (%.2f) — review training content effectiveness',
                        $kpiDef['kpi_name'] ?? $kpiId,
                        $meanDelta
                    ),
                    'data_summary'    => wp_json_encode(['kpi_id' => $kpiId, 'mean_delta' => $meanDelta]),
                ]);
            }
        }

        // R5: Over-time detection
        $avgTimeSpentHours = $this->getAverageTimeSpent($trainingId, $cohortMembers);
        $expectedHours = (float) get_option('zeryon_expected_hours_' . $trainingId, 2.0);

        if ($avgTimeSpentHours > $expectedHours * 2) {
            $this->repository->create([
                'training_id'     => $trainingId,
                'flag'            => 'OVER_TIME',
                'severity'        => 'INFO',
                'message'         => sprintf(
                    'Average time spent (%.1f hours) is 2× expected duration (%.1f hours) — review course length',
                    $avgTimeSpentHours,
                    $expectedHours
                ),
                'data_summary'    => wp_json_encode([
                    'avg_hours' => $avgTimeSpentHours,
                    'expected_hours' => $expectedHours,
                ]),
            ]);
        }
    }

    /**
     * Get configurable threshold from wp_options
     *
     * @param string $key Option key
     * @param float $default Default value
     * @return float
     */
    public function getThreshold(string $key, float $default): float
    {
        $value = get_option($key);
        if ($value !== false) {
            return (float) $value;
        }
        return $default;
    }

    /**
     * Compute completion rate for a training
     *
     * @param string $trainingId
     * @param array<string> $cohortMembers
     * @return float Completion rate (0.0 - 1.0)
     */
    private function getCompletionRate(string $trainingId, array $cohortMembers): float
    {
        if (empty($cohortMembers)) {
            return 0.0;
        }

        $completedCount = 0;
        foreach ($cohortMembers as $userId) {
            $events = $this->eventRepository->findByUserAndTraining($userId, $trainingId);
            foreach ($events as $event) {
                if ($event['event_type'] === 'completed') {
                    $completedCount++;
                    break;
                }
            }
        }

        return $completedCount / count($cohortMembers);
    }

    /**
     * Compute mean KPI delta for cohort
     *
     * @param array<string> $cohortMembers
     * @param string $kpiId
     * @param string $trainingId
     * @return float|null
     */
    private function computeCohortMeanDelta(array $cohortMembers, string $kpiId, string $trainingId): ?float
    {
        $deltas = [];
        foreach ($cohortMembers as $userId) {
            $delta = $this->deltaCalculator->compute($userId, $kpiId, $trainingId);
            if ($delta) {
                $deltas[] = $delta->deltaRaw;
            }
        }

        if (empty($deltas)) {
            return null;
        }

        return array_sum($deltas) / count($deltas);
    }

    /**
     * Get average time spent on training
     *
     * @param string $trainingId
     * @param array<string> $cohortMembers
     * @return float Average hours
     */
    private function getAverageTimeSpent(string $trainingId, array $cohortMembers): float
    {
        if (empty($cohortMembers)) {
            return 0.0;
        }

        $totalSeconds = 0;
        foreach ($cohortMembers as $userId) {
            $totalSeconds += $this->eventRepository->getTotalTimeSpent($userId, $trainingId);
        }

        return ($totalSeconds / count($cohortMembers)) / 3600.0;
    }
}
