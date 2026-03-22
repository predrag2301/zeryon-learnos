<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Job state repository for async job processing
 */
class JobStateRepository extends AbstractRepository
{
    /**
     * Create a job with idempotency
     *
     * @param string $jobType
     * @param array<string, mixed> $payload
     * @param string $idempotencyKey
     * @return string The job ID
     */
    public function create(string $jobType, array $payload, string $idempotencyKey): string
    {
        // Check for existing
        $existing = $this->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            return $existing['id'];
        }

        $id = $this->generateUuid();

        parent::insert('zeryon_jobs', [
            'id'                => $id,
            'job_type'          => $jobType,
            'status'            => 'PENDING',
            'payload'           => wp_json_encode($payload),
            'idempotency_key'   => $idempotencyKey,
            'created_at'        => $this->now(),
        ]);

        return $id;
    }

    /**
     * Find job by idempotency key
     *
     * @param string $key
     * @return array|null
     */
    public function findByIdempotencyKey(string $key): ?array
    {
        $table = $this->getTableName('zeryon_jobs');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE idempotency_key = %s",
            $key
        );

        return $row ? (array) $row : null;
    }

    /**
     * Transition a job to a new status
     *
     * @param string $jobId
     * @param string $newStatus
     * @param string|null $errorMessage
     */
    public function transition(string $jobId, string $newStatus, ?string $errorMessage = null): void
    {
        $data = ['status' => $newStatus];

        if ($newStatus === 'RUNNING') {
            $data['started_at'] = $this->now();
        } elseif ($newStatus === 'DONE') {
            $data['completed_at'] = $this->now();
        } elseif ($newStatus === 'FAILED' && $errorMessage) {
            $data['error_message'] = $errorMessage;
            $data['completed_at'] = $this->now();
        }

        $this->update('zeryon_jobs', $data, ['id' => $jobId]);
    }

    /**
     * Find all running jobs of a type
     *
     * @param string $jobType
     * @return array<array>
     */
    public function findRunningByType(string $jobType): array
    {
        $table = $this->getTableName('zeryon_jobs');
        $rows = $this->query(
            "SELECT * FROM $table WHERE job_type = %s AND status = 'RUNNING'",
            $jobType
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Find all pending jobs
     *
     * @return array<array>
     */
    public function findPendingJobs(): array
    {
        $table = $this->getTableName('zeryon_jobs');
        $rows = $this->query("SELECT * FROM $table WHERE status = 'PENDING' ORDER BY created_at ASC");

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }
}
