<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * ROI result repository
 */
class RoiResultRepository extends AbstractRepository
{
    /**
     * Insert a ROI result with idempotency
     *
     * @param array<string, mixed> $data ROI result data
     * @return string The ROI result ID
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
        $data['computed_at'] = $data['computed_at'] ?? $this->now();

        parent::insert('zeryon_roi_results', $data);

        return $id;
    }

    /**
     * Find ROI result by idempotency key
     *
     * @param string $key
     * @return array|null
     */
    public function findByIdempotencyKey(string $key): ?array
    {
        $table = $this->getTableName('zeryon_roi_results');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE idempotency_key = %s",
            $key
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find all ROI results for a training
     *
     * @param string $trainingId
     * @return array<array>
     */
    public function findByTrainingId(string $trainingId): array
    {
        $table = $this->getTableName('zeryon_roi_results');
        $rows = $this->query(
            "SELECT * FROM $table WHERE training_id = %s ORDER BY computed_at DESC",
            $trainingId
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Find latest ROI result for a training
     *
     * @param string $trainingId
     * @return array|null
     */
    public function findLatestForTraining(string $trainingId): ?array
    {
        $table = $this->getTableName('zeryon_roi_results');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE training_id = %s ORDER BY computed_at DESC LIMIT 1",
            $trainingId
        );

        return $row ? (array) $row : null;
    }
}
