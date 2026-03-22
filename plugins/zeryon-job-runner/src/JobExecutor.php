<?php

declare(strict_types=1);

namespace Zeryon\JobRunner;

use Zeryon\DataStore\Repositories\JobStateRepository;

/**
 * Executes jobs from WP-Cron hooks
 */
class JobExecutor
{
    private JobStateRepository $jobStateRepository;
    private JobDispatcher $jobDispatcher;

    public function __construct()
    {
        $container = $GLOBALS['zeryon_container'] ?? null;
        if (!$container) {
            throw new \RuntimeException('ZERYON container not initialized');
        }

        $this->jobStateRepository = $container->get(JobStateRepository::class);
        $this->jobDispatcher = new JobDispatcher($this->jobStateRepository);
    }

    /**
     * Run the most recent pending job of a given type with matching payload
     *
     * @param string $jobType Job type
     * @param array<string, mixed> $payload Job payload
     */
    public function run(string $jobType, array $payload): void
    {
        try {
            // Find the most recent PENDING job matching type and payload
            $idempotencyKey = hash('sha256', $jobType . '|' . json_encode($payload));
            $job = $this->jobStateRepository->findByIdempotencyKey($idempotencyKey);

            if (!$job) {
                error_log("[ZERYON][JobRunner] No pending job found for type: {$jobType}");
                return;
            }

            // Execute it
            $this->jobDispatcher->execute($job['id']);
        } catch (Throwable $e) {
            error_log('[ZERYON][JobRunner] Error running job: ' . $e->getMessage());
        }
    }
}
