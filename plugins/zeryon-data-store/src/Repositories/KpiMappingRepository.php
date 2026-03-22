<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * KPI mapping repository (training → KPI links)
 */
class KpiMappingRepository extends AbstractRepository
{
    /**
     * Find all mappings for a training
     *
     * @param string $trainingId
     * @return array<array>
     */
    public function findByTrainingId(string $trainingId): array
    {
        $table = $this->getTableName('zeryon_kpi_mappings');
        $rows = $this->query(
            "SELECT * FROM $table WHERE training_id = %s AND is_active = 1",
            $trainingId
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Find mapping for a specific training and KPI
     *
     * @param string $trainingId
     * @param string $kpiId
     * @return array|null
     */
    public function findByTrainingAndKpi(string $trainingId, string $kpiId): ?array
    {
        $table = $this->getTableName('zeryon_kpi_mappings');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE training_id = %s AND kpi_id = %s",
            $trainingId,
            $kpiId
        );

        return $row ? (array) $row : null;
    }

    /**
     * Create a new KPI mapping
     *
     * @param array<string, mixed> $data Mapping data
     * @return string The mapping ID
     */
    public function create(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $this->now();
        $data['updated_at'] = $this->now();

        parent::insert('zeryon_kpi_mappings', $data);

        return $id;
    }

    /**
     * Update a KPI mapping
     *
     * @param string $id
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): void
    {
        $data['updated_at'] = $this->now();
        parent::update('zeryon_kpi_mappings', $data, ['id' => $id]);
    }

    /**
     * Deactivate a mapping
     *
     * @param string $id
     */
    public function deactivate(string $id): void
    {
        $this->update('zeryon_kpi_mappings', ['is_active' => 0], ['id' => $id]);
    }

    /**
     * Validate that weights for a training sum to 1.0
     *
     * @param string $trainingId
     * @return bool True if valid (sum = 1.0 with tolerance 0.0001)
     */
    public function validateWeightSum(string $trainingId): bool
    {
        $table = $this->getTableName('zeryon_kpi_mappings');
        $result = $this->queryVar(
            "SELECT SUM(weight) FROM $table WHERE training_id = %s AND is_active = 1",
            $trainingId
        );

        $sum = (float) ($result ?? 0);
        $tolerance = 0.0001;

        return abs($sum - 1.0) < $tolerance;
    }
}
