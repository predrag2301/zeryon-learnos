<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Adapters;

/**
 * Interface for external data adapters (CRM, HR)
 */
interface AdapterInterface
{
    /**
     * Fetch KPI data from external system
     *
     * @param array<string> $userEmailList List of user emails to fetch data for
     * @param int $fromTimestamp Start of time window (UNIX timestamp)
     * @param int $toTimestamp End of time window (UNIX timestamp)
     * @return array<array{user_email: string, kpi_code: string, raw_value: float, measured_at: int}>
     */
    public function fetchKpiData(array $userEmailList, int $fromTimestamp, int $toTimestamp): array;

    /**
     * Test connection to external system
     *
     * @return bool True if connection successful
     */
    public function testConnection(): bool;

    /**
     * Get the source system identifier
     *
     * @return string Source system name (e.g., 'salesforce_crm', 'csv_hr')
     */
    public function getSourceSystem(): string;
}
