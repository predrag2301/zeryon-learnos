<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Adapters;

/**
 * CSV-based HR data adapter
 */
class CsvHrAdapter extends HrAdapter
{
    /**
     * Fetch KPI data from CSV file
     *
     * @param array<string> $userEmailList List of user emails to filter
     * @param int $fromTimestamp Start timestamp
     * @param int $toTimestamp End timestamp
     * @return array<array{user_email: string, kpi_code: string, raw_value: float, measured_at: int}>
     */
    public function fetchKpiData(array $userEmailList, int $fromTimestamp, int $toTimestamp): array
    {
        $filePath = $this->getConfig('file_path');

        if (!$filePath || !file_exists($filePath)) {
            return [];
        }

        $results = [];
        $userEmailSet = array_flip($userEmailList);

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return [];
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return [];
        }

        // Find column indices
        $emailIndex = array_search('user_email', $header, true);
        $kpiCodeIndex = array_search('kpi_code', $header, true);
        $rawValueIndex = array_search('raw_value', $header, true);
        $measuredDateIndex = array_search('measured_date', $header, true);

        if ($emailIndex === false || $kpiCodeIndex === false || $rawValueIndex === false || $measuredDateIndex === false) {
            fclose($handle);
            return [];
        }

        // Read data rows
        while (($row = fgetcsv($handle)) !== false) {
            $email = $row[$emailIndex] ?? '';
            $kpiCode = $row[$kpiCodeIndex] ?? '';
            $rawValue = $row[$rawValueIndex] ?? '';
            $measuredDate = $row[$measuredDateIndex] ?? '';

            // Filter by email list
            if (!isset($userEmailSet[$email])) {
                continue;
            }

            // Convert date to timestamp
            $timestamp = strtotime($measuredDate);
            if (!$timestamp) {
                continue;
            }

            // Filter by date range
            if ($timestamp < $fromTimestamp || $timestamp > $toTimestamp) {
                continue;
            }

            $results[] = [
                'user_email'  => $email,
                'kpi_code'    => $kpiCode,
                'raw_value'   => (float) $rawValue,
                'measured_at' => $timestamp,
            ];
        }

        fclose($handle);
        return $results;
    }

    /**
     * Test connection to CSV file
     *
     * @return bool
     */
    public function testConnection(): bool
    {
        $filePath = $this->getConfig('file_path');
        return $filePath && file_exists($filePath) && is_readable($filePath);
    }

    /**
     * Get the source system identifier
     *
     * @return string
     */
    public function getSourceSystem(): string
    {
        return 'csv_hr';
    }
}
