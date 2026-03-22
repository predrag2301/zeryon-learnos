<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\RoiEngine\RoiCalculationService;
use Throwable;

/**
 * Computes ROI for training programs (Phase 3 implementation)
 */
class RoiComputationJob extends AbstractJob
{
    public function getType(): string
    {
        return 'roi_computation';
    }

    /**
     * Handle ROI computation request
     *
     * Payload structure:
     * {
     *   "training_id": "uuid",
     *   "cohort_id": "uuid",
     *   "period_start": 1234567890,
     *   "period_end": 1234567890
     * }
     *
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload): void
    {
        try {
            $trainingId = $payload['training_id'] ?? null;
            $cohortId = $payload['cohort_id'] ?? null;
            $periodStart = (int) ($payload['period_start'] ?? 0);
            $periodEnd = (int) ($payload['period_end'] ?? 0);

            if (!$trainingId || !$cohortId || $periodStart <= 0 || $periodEnd <= 0) {
                throw new \InvalidArgumentException('Missing or invalid payload parameters');
            }

            $this->logInfo("Starting ROI computation for training: {$trainingId}, cohort: {$cohortId}");

            // Call the ROI calculation service
            $roiService = new RoiCalculationService();
            $result = $roiService->compute($trainingId, $cohortId, $periodStart, $periodEnd);

            $this->logInfo(sprintf(
                "ROI computation completed: %.2f%% ROI, €%.2f total benefit, €%.2f total cost",
                $result['roi_percentage'],
                $result['total_benefit_eur'],
                $result['total_cost_eur']
            ));
        } catch (Throwable $e) {
            $this->logError('ROI computation failed', $e);
            throw $e;
        }
    }
}
