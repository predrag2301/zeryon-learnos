<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * KPI snapshot repository for time-windowed measurements
 */
class KpiSnapshotRepository extends AbstractRepository
{
    /**
     * Insert a snapshot with idempotency
     *
     * @param array<string, mixed> $data Snapshot data
     * @return string The snapshot ID
     */
    public function insert(array $data): string
    {
        $idempotencyKey = $data['idempotency_key'] ?? '';

        // Check for existing
        if ($idempotencyKey) {
            $existing = $this->findByIdempotencyKey($idempotencyKey);
            if ($existing) {
                return $existing['id'];
            }
        }

        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $data['created_at'] ?? $this->now();

        parent::insert('zeryon_kpi_snapshots', $data);

        return $id;
    }

    /**
     * Find snapshot by idempotency key
     *
     * @param string $key
     * @return array|null
     */
    public function findByIdempotencyKey(string $key): ?array
    {
        $table = $this->getTableName('zeryon_kpi_snapshots');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE idempotency_key = %s",
            $key
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find baseline snapshot for a user/KPI/training
     *
     * @param string $userId
     * @param string $kpiId
     * @param string $trainingId
     * @return array|null
     */
    public function findBaseline(string $userId, string $kpiId, string $trainingId): ?array
    {
        $table = $this->getTableName('zeryon_kpi_snapshots');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE user_id = %s AND kpi_id = %s AND training_id = %s AND snapshot_type = 'baseline'",
            $userId,
            $kpiId,
            $trainingId
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find post-lag snapshot for a user/KPI/training
     *
     * @param string $userId
     * @param string $kpiId
     * @param string $trainingId
     * @return array|null
     */
    public function findPostLag(string $userId, string $kpiId, string $trainingId): ?array
    {
        $table = $this->getTableName('zeryon_kpi_snapshots');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE user_id = %s AND kpi_id = %s AND training_id = %s AND snapshot_type = 'post_lag'",
            $userId,
            $kpiId,
            $trainingId
        );

        return $row ? (array) $row : null;
    }

    /**
     * Count missing snapshots for a training
     *
     * @param string $trainingId
     * @return int
     */
    public function countMissingForTraining(string $trainingId): int
    {
        $table = $this->getTableName('zeryon_kpi_snapshots');
        $result = $this->queryVar(
            "SELECT COUNT(*) FROM $table WHERE training_id = %s AND is_missing = 1",
            $trainingId
        );

        return (int) ($result ?? 0);
    }
}
