<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Repository for external KPI data (from CRM/HR systems)
 */
class ExternalKpiDataRepository extends AbstractRepository
{
    /**
     * Find external KPI data for a user/KPI in a time period
     *
     * @param string $userId
     * @param string $kpiId
     * @param int $periodStart Start timestamp
     * @param int $periodEnd End timestamp
     * @return array<array<string, mixed>> Records sorted DESC by measured_at
     */
    public function findByUserKpiPeriod(
        string $userId,
        string $kpiId,
        int $periodStart,
        int $periodEnd
    ): array {
        $table = $this->getTableName('zeryon_external_kpi_data');
        $rows = $this->query(
            "SELECT * FROM $table WHERE user_id = %s AND kpi_id = %s AND measured_at >= %d AND measured_at <= %d ORDER BY measured_at DESC",
            $userId,
            $kpiId,
            $periodStart,
            $periodEnd
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Insert external KPI data point
     *
     * @param array<string, mixed> $data
     * @return string The data ID
     */
    public function insert(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $data['created_at'] ?? $this->now();

        parent::insert('zeryon_external_kpi_data', $data);

        return $id;
    }
}
