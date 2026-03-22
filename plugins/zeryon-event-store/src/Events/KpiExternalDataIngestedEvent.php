<?php

declare(strict_types=1);

namespace Zeryon\EventStore\Events;

use Zeryon\EventStore\BaseEvent;
use Zeryon\EventStore\EventTypes;

/**
 * Event fired when external KPI data is ingested
 */
class KpiExternalDataIngestedEvent extends BaseEvent
{
    /**
     * Create a KpiExternalDataIngestedEvent
     *
     * @param string $userId ZERYON user ID
     * @param string $kpiId KPI ID
     * @param float $rawValue The KPI value
     * @param int $measuredAt UNIX timestamp when KPI was measured
     * @param string $sourceSystem Source system (crm, hr, etc.)
     * @param string $batchId Ingestion batch ID
     * @param string $idempotencyKey Idempotency key for deduplication
     * @return self
     */
    public static function create(
        string $userId,
        string $kpiId,
        float $rawValue,
        int $measuredAt,
        string $sourceSystem,
        string $batchId,
        string $idempotencyKey
    ): self {
        return new self(
            EventTypes::KPI_EXTERNAL_INGESTED,
            'kpi',
            "{$kpiId}_{$userId}",
            [
                'user_id'         => $userId,
                'kpi_id'          => $kpiId,
                'raw_value'       => $rawValue,
                'source_system'   => $sourceSystem,
                'batch_id'        => $batchId,
                'idempotency_key' => $idempotencyKey,
            ],
            $measuredAt
        );
    }
}
