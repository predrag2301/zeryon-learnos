<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

/**
 * Normalizes ingested KPI data for storage
 */
class DataNormalizer
{
    /**
     * Normalize a record for database insertion
     *
     * @param array<string, mixed> $record Raw KPI record
     * @param string $zeryonUserId ZERYON user ID
     * @param string $kpiId ZERYON KPI definition ID
     * @param string $batchId Ingestion batch ID
     * @param string $sourceSystem Source system identifier
     * @return array<string, mixed> Normalized record for insertion
     */
    public function normalize(
        array $record,
        string $zeryonUserId,
        string $kpiId,
        string $batchId,
        string $sourceSystem
    ): array {
        // Create idempotency key to prevent duplicates
        $idempotencyKey = hash('sha256', implode('|', [
            $zeryonUserId,
            $kpiId,
            $record['measured_at'] ?? 0,
            $sourceSystem,
        ]));

        return [
            'id'                => $this->generateUuid(),
            'idempotency_key'   => $idempotencyKey,
            'user_id'           => $zeryonUserId,
            'kpi_id'            => $kpiId,
            'raw_value'         => (float) $record['raw_value'],
            'measured_at'       => (int) $record['measured_at'],
            'source_system'     => $sourceSystem,
            'ingestion_batch'   => $batchId,
            'created_at'        => $this->now(),
        ];
    }

    /**
     * Generate a UUID v4
     *
     * @return string
     */
    private function generateUuid(): string
    {
        if (function_exists('wp_generate_uuid4')) {
            return wp_generate_uuid4();
        }

        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }

    /**
     * Get current ISO 8601 timestamp
     *
     * @return string
     */
    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
