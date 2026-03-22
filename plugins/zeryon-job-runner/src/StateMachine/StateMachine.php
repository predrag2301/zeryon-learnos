<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\StateMachine;

/**
 * Job state machine for controlling job execution flow
 */
class StateMachine
{
    public const PENDING = 'PENDING';
    public const RUNNING = 'RUNNING';
    public const DONE = 'DONE';
    public const FAILED = 'FAILED';

    /**
     * Transition job to a new state
     *
     * @param string $jobId Job ID
     * @param string $toStatus Target status
     * @param string|null $errorMessage Error message if transitioning to FAILED
     * @throws StateMachineException If transition is invalid
     */
    public function transition(string $jobId, string $toStatus, ?string $errorMessage = null): void
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_jobs';

        // Get current state
        $job = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE id = %s FOR UPDATE", $jobId),
            ARRAY_A
        );

        if (!$job) {
            throw new StateMachineException("Job not found: {$jobId}");
        }

        $currentStatus = $job['status'] ?? self::PENDING;

        // Validate transition
        if (!$this->canTransition($currentStatus, $toStatus)) {
            throw new StateMachineException(
                "Invalid transition from {$currentStatus} to {$toStatus} for job {$jobId}"
            );
        }

        // Check for conflicting running jobs if transitioning TO RUNNING
        if ($toStatus === self::RUNNING) {
            $runningCount = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE job_type = %s AND status = %s AND id != %s",
                $job['job_type'],
                self::RUNNING,
                $jobId
            ));

            if ((int) $runningCount > 0) {
                throw new StateMachineException(
                    "Another job of type {$job['job_type']} is already running"
                );
            }
        }

        // Prepare update data
        $updateData = ['status' => $toStatus];

        if ($toStatus === self::RUNNING) {
            $updateData['started_at'] = gmdate('Y-m-d H:i:s');
        } elseif ($toStatus === self::DONE || $toStatus === self::FAILED) {
            $updateData['completed_at'] = gmdate('Y-m-d H:i:s');
        }

        if ($toStatus === self::FAILED && $errorMessage) {
            $updateData['error_message'] = $errorMessage;
        }

        // Perform update
        $wpdb->update(
            $table,
            $updateData,
            ['id' => $jobId],
            ['%s', '%s', '%s'],
            ['%s']
        );
    }

    /**
     * Check if a transition is valid
     *
     * @param string $currentStatus Current status
     * @param string $toStatus Target status
     * @return bool
     */
    public function canTransition(string $currentStatus, string $toStatus): bool
    {
        $validTransitions = [
            self::PENDING => [self::RUNNING, self::FAILED],
            self::RUNNING => [self::DONE, self::FAILED],
            self::DONE    => [],
            self::FAILED  => [],
        ];

        return in_array($toStatus, $validTransitions[$currentStatus] ?? [], true);
    }

    /**
     * Check if a job of the given type is currently running
     *
     * @param string $jobType Job type
     * @return bool
     */
    public function isRunning(string $jobType): bool
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_jobs';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE job_type = %s AND status = %s",
            $jobType,
            self::RUNNING
        ));

        return (int) $count > 0;
    }
}
