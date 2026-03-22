<?php

declare(strict_types=1);

namespace Zeryon\JobRunner;

use Zeryon\DataStore\Repositories\JobStateRepository;

/**
 * Dispatches jobs to the queue
 */
class JobDispatcher
{
    private JobStateRepository $jobStateRepository;

    public function __construct(JobStateRepository $jobStateRepository)
    {
        $this->jobStateRepository = $jobStateRepository;
    }

    /**
     * Dispatch a job for execution
     *
     * @param string $jobType Job type identifier
     * @param array<string, mixed> $payload Job payload
     * @return string Job ID
     */
    public function dispatch(string $jobType, array $payload): string
    {
        // Generate idempotency key
        $idempotencyKey = hash('sha256', $jobType . '|' . json_encode($payload));

        // Check for existing job
        $existing = $this->jobStateRepository->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            $existingStatus = $existing['status'] ?? null;

            // If already completed successfully, return the ID (no re-run)
            if ($existingStatus === 'DONE') {
                return $existing['id'];
            }

            // If pending or running, return existing ID (already queued)
            if (in_array($existingStatus, ['PENDING', 'RUNNING'], true)) {
                return $existing['id'];
            }

            // If failed, allow retry by creating new job
        }

        // Create new job
        $jobId = $this->jobStateRepository->insert([
            'job_type'         => $jobType,
            'payload'          => json_encode($payload),
            'status'           => 'PENDING',
            'idempotency_key'  => $idempotencyKey,
        ]);

        return $jobId;
    }

    /**
     * Dispatch a job to run after a delay
     *
     * @param string $jobType Job type
     * @param array<string, mixed> $payload Job payload
     * @param int $delaySeconds Delay in seconds
     */
    public function dispatchDelayed(string $jobType, array $payload, int $delaySeconds): void
    {
        $hookName = 'zeryon_run_job_' . $jobType;
        $timestamp = time() + $delaySeconds;

        wp_schedule_single_event($timestamp, $hookName, [$payload]);
    }

    /**
     * Execute a specific job
     *
     * @param string $jobId Job ID
     * @throws \Exception If job execution fails
     */
    public function execute(string $jobId): void
    {
        $job = $this->jobStateRepository->findById($jobId);
        if (!$job) {
            throw new \RuntimeException("Job not found: {$jobId}");
        }

        $jobType = $job['job_type'] ?? null;
        if (!$jobType) {
            throw new \RuntimeException("Job has no type: {$jobId}");
        }

        // Transition to RUNNING
        $stateMachine = new StateMachine\StateMachine();
        try {
            $stateMachine->transition($jobId, StateMachine\StateMachine::RUNNING);
        } catch (StateMachine\StateMachineException $e) {
            throw new \RuntimeException("Cannot transition job to RUNNING: " . $e->getMessage());
        }

        try {
            // Get job registry from container
            $container = $GLOBALS['zeryon_container'] ?? null;
            if (!$container) {
                throw new \RuntimeException('ZERYON container not available');
            }

            $registry = $container->get(\Zeryon\JobRunner\Registry\JobRegistry::class);
            $handlerClass = $registry->resolve($jobType);

            // Instantiate handler
            $handler = new $handlerClass();
            $payload = $job['payload'] ? json_decode($job['payload'], true) : [];

            // Execute handler
            $handler->handle($payload);

            // Transition to DONE
            $stateMachine->transition($jobId, StateMachine\StateMachine::DONE);

            error_log("[ZERYON][JobRunner][$jobType][$jobId] Job completed successfully");
        } catch (Throwable $e) {
            // Transition to FAILED
            try {
                $stateMachine->transition($jobId, StateMachine\StateMachine::FAILED, $e->getMessage());
            } catch (Throwable $transitionError) {
                error_log("[ZERYON][JobRunner][$jobType][$jobId] Failed to transition to FAILED: " . $transitionError->getMessage());
            }

            error_log("[ZERYON][JobRunner][$jobType][$jobId] Job failed: " . $e->getMessage());
            throw $e;
        }
    }
}
