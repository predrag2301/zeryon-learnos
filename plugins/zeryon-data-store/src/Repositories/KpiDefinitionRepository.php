<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * KPI definition repository
 */
class KpiDefinitionRepository extends AbstractRepository
{
    /**
     * Find KPI by ID
     *
     * @param string $id
     * @return array|null
     */
    public function findById(string $id): ?array
    {
        $table = $this->getTableName('zeryon_kpi_definitions');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE id = %s",
            $id
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find latest active version of a KPI by code
     *
     * @param string $kpiCode
     * @return array|null
     */
    public function findByCode(string $kpiCode): ?array
    {
        $table = $this->getTableName('zeryon_kpi_definitions');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE kpi_code = %s AND is_active = 1 ORDER BY version DESC LIMIT 1",
            $kpiCode
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find all KPIs
     *
     * @param bool $activeOnly Only return active KPIs
     * @return array<array>
     */
    public function findAll(bool $activeOnly = true): array
    {
        $table = $this->getTableName('zeryon_kpi_definitions');
        $sql = "SELECT * FROM $table";

        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }

        $sql .= " ORDER BY kpi_code ASC, version DESC";

        $rows = $this->query($sql);

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Create a new KPI definition
     *
     * @param array<string, mixed> $data KPI data
     * @return string The KPI ID
     */
    public function create(array $data): string
    {
        $table = $this->getTableName('zeryon_kpi_definitions');
        $kpiCode = $data['kpi_code'] ?? '';

        // Get next version
        $maxVersion = $this->queryVar(
            "SELECT MAX(version) FROM $table WHERE kpi_code = %s",
            $kpiCode
        );

        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['version'] = (int) ($maxVersion ?? 0) + 1;
        $data['created_at'] = $this->now();

        parent::insert('zeryon_kpi_definitions', $data);

        return $id;
    }

    /**
     * Deactivate a KPI definition
     *
     * @param string $id
     */
    public function deactivate(string $id): void
    {
        $this->update('zeryon_kpi_definitions', ['is_active' => 0], ['id' => $id]);
    }
}
