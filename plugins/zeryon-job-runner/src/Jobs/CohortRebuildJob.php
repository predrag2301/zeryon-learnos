<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\CohortEngine\CohortMatcher;
use Throwable;

/**
 * Rebuilds cohort membership (Phase 3 implementation)
 */
class CohortRebuildJob extends AbstractJob
{
    public function getType(): string
    {
        return 'cohort_rebuild';
    }

    /**
     * Handle cohort rebuild request
     *
     * Payload structure:
     * {
     *   "training_id": "uuid",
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
            $periodStart = (int) ($payload['period_start'] ?? 0);
            $periodEnd = (int) ($payload['period_end'] ?? 0);

            if (!$trainingId || $periodStart <= 0 || $periodEnd <= 0) {
                throw new \InvalidArgumentException('Missing or invalid payload parameters');
            }

            $this->logInfo("Starting cohort rebuild for training: {$trainingId}");

            // Build trained and control cohorts
            $matcher = new CohortMatcher();
            $pair = $matcher->matchCohorts($trainingId, $periodStart, $periodEnd);

            $this->logInfo(sprintf(
                "Cohorts built: trained=%s, control=%s",
                $pair->trainedCohortId,
                $pair->controlCohortId ?? 'null'
            ));
        } catch (Throwable $e) {
            $this->logError('Cohort rebuild failed', $e);
            throw $e;
        }
    }
}
