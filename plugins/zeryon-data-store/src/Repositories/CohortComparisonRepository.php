<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Repository for cohort comparison (trained vs control)
 */
class CohortComparisonRepository extends AbstractRepository
{
    /**
     * Insert a cohort comparison record
     *
     * @param array<string, mixed> $data
     * @return string The comparison ID
     */
    public function insert(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $this->now();

        parent::insert('zeryon_rm_cohort_comparison', $data);

        return $id;
    }

    /**
     * Find comparison for training/KPI
     *
     * @param string $trainingId
     * @param string $kpiId
     * @return array<string, mixed>|null
     */
    public function findByTrainingAndKpi(string $trainingId, string $kpiId): ?array
    {
        $table = $this->getTableName('zeryon_rm_cohort_comparison');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE training_id = %s AND kpi_id = %s ORDER BY created_at DESC LIMIT 1",
            $trainingId,
            $kpiId
        );

        return $row ? (array) $row : null;
    }
}
