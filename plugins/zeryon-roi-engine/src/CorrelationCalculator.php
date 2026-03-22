<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\DataStore\Repositories\CohortRepository;
use Zeryon\KpiEngine\KpiDeltaCalculator;

/**
 * Computes Pearson correlation between training metrics and KPI deltas
 */
class CorrelationCalculator
{
    private TrainingEventRepository $eventRepository;
    private CohortRepository $cohortRepository;
    private KpiDeltaCalculator $deltaCalculator;

    public function __construct()
    {
        $this->eventRepository = new TrainingEventRepository();
        $this->cohortRepository = new CohortRepository();
        $this->deltaCalculator = new KpiDeltaCalculator();
    }

    /**
     * Compute Pearson correlation between metric and KPI delta
     *
     * @param string $trainingId
     * @param string $kpiId
     * @param string $metric 'completion_rate' or 'time_spent_hours'
     * @param array<array{0: int, 1: int}> $periods Array of [periodStart, periodEnd] timestamps
     * @return CorrelationResult
     */
    public function computePearsonR(
        string $trainingId,
        string $kpiId,
        string $metric,
        array $periods
    ): CorrelationResult {
        $result = new CorrelationResult();
        $result->metric = $metric;
        $result->kpiId = $kpiId;
        $result->trainingId = $trainingId;

        $xValues = [];
        $yValues = [];

        foreach ($periods as $period) {
            [$periodStart, $periodEnd] = $period;

            // Get metric value (x)
            $x = $this->computeMetricValue($trainingId, $metric, $periodStart, $periodEnd);
            if ($x === null) {
                continue;
            }

            // Get mean KPI delta (y)
            $trainedCohort = $this->cohortRepository->findByTrainingAndType($trainingId, 'trained');
            if (!$trainedCohort) {
                continue;
            }

            $deltaResult = $this->deltaCalculator->computeForCohort($trainedCohort['id'], $kpiId, $trainingId);
            $y = $deltaResult->meanDeltaRaw;
            if ($y === null) {
                continue;
            }

            $xValues[] = $x;
            $yValues[] = $y;
        }

        $result->sampleSize = count($xValues);

        if ($result->sampleSize < 5) {
            $result->r = null;
            $result->warning = 'INSUFFICIENT_SAMPLE';
            return $result;
        }

        // Compute Pearson r
        $r = $this->pearsonR($xValues, $yValues);
        $result->r = $r;

        return $result;
    }

    /**
     * Compute metric value for a period
     *
     * @param string $trainingId
     * @param string $metric 'completion_rate' or 'time_spent_hours'
     * @param int $periodStart
     * @param int $periodEnd
     * @return float|null
     */
    private function computeMetricValue(
        string $trainingId,
        string $metric,
        int $periodStart,
        int $periodEnd
    ): ?float {
        if ($metric === 'completion_rate') {
            // Get all enrolled events in period
            $enrolledEvents = $this->eventRepository->findByTrainingAndEventType(
                $trainingId,
                'enrolled',
                $periodStart,
                $periodEnd
            );
            $enrolledUsers = array_unique(array_map(fn($e) => $e['user_id'], $enrolledEvents));

            // Get all completed events in period
            $completedEvents = $this->eventRepository->findByTrainingAndEventType(
                $trainingId,
                'completed',
                $periodStart,
                $periodEnd
            );
            $completedUsers = array_unique(array_map(fn($e) => $e['user_id'], $completedEvents));

            if (empty($enrolledUsers)) {
                return null;
            }

            return count($completedUsers) / count($enrolledUsers);
        } elseif ($metric === 'time_spent_hours') {
            // Get all time-spent events in period
            $events = $this->eventRepository->findByTrainingAndEventType(
                $trainingId,
                'time_spent',
                $periodStart,
                $periodEnd
            );

            if (empty($events)) {
                return null;
            }

            $totalSeconds = array_sum(array_map(fn($e) => $e['time_spent_seconds'] ?? 0, $events));
            return $totalSeconds / 3600.0;
        }

        return null;
    }

    /**
     * Compute Pearson correlation coefficient
     *
     * @param array<float> $xValues
     * @param array<float> $yValues
     * @return float Pearson r between -1 and +1
     */
    private function pearsonR(array $xValues, array $yValues): float
    {
        if (count($xValues) < 2) {
            return 0.0;
        }

        $n = count($xValues);
        $xMean = array_sum($xValues) / $n;
        $yMean = array_sum($yValues) / $n;

        $numerator = 0.0;
        $xVariance = 0.0;
        $yVariance = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $xDiff = $xValues[$i] - $xMean;
            $yDiff = $yValues[$i] - $yMean;

            $numerator += $xDiff * $yDiff;
            $xVariance += $xDiff * $xDiff;
            $yVariance += $yDiff * $yDiff;
        }

        $denominator = sqrt($xVariance * $yVariance);

        if ($denominator == 0.0) {
            return 0.0;
        }

        return $numerator / $denominator;
    }
}

/**
 * Data transfer object for correlation result
 */
class CorrelationResult
{
    public ?float $r = null;
    public int $sampleSize = 0;
    public ?string $warning = null;
    public string $metric = '';
    public string $kpiId = '';
    public string $trainingId = '';
}
