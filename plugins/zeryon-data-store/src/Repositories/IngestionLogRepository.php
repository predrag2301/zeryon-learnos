<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Ingestion log repository for data import tracking
 */
class IngestionLogRepository extends AbstractRepository
{
    /**
     * Create an ingestion log entry
     *
     * @param array<string, mixed> $data Log data
     * @return string The log ID
     */
    public function create(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $this->now();

        parent::insert('zeryon_ingestion_log', $data);

        return $id;
    }

    /**
     * Find latest ingestion log for a source system
     *
     * @param string $sourceSystem
     * @return array|null
     */
    public function findLatestBySource(string $sourceSystem): ?array
    {
        $table = $this->getTableName('zeryon_ingestion_log');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE source_system = %s ORDER BY completed_at DESC LIMIT 1",
            $sourceSystem
        );

        return $row ? (array) $row : null;
    }
}
