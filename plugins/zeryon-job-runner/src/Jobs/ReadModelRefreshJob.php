<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\RoiEngine\ReadModelBuilder;
use Throwable;

/**
 * Refreshes read models for fast dashboard queries (Phase 3 implementation)
 */
class ReadModelRefreshJob extends AbstractJob
{
    public function getType(): string
    {
        return 'read_model_refresh';
    }

    /**
     * Handle read model refresh request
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

            $this->logInfo("Starting read model refresh for training: {$trainingId}");

            $builder = new ReadModelBuilder();
            $builder->refreshRoiSummary($trainingId, $periodStart, $periodEnd);

            $periodLabel = $builder->getPeriodLabel($periodStart, $periodEnd);
            $builder->refreshTrainingRanking($periodLabel);

            // Refresh recommendations read model
            $builder->refreshRecommendations($trainingId);

            $this->logInfo("Read model refresh completed for training: {$trainingId}");
        } catch (Throwable $e) {
            $this->logError('Read model refresh failed', $e);
            throw $e;
        }
    }
}
