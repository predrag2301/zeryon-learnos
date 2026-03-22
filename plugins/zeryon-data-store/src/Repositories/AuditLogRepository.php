<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Audit log repository for operation tracking
 */
class AuditLogRepository extends AbstractRepository
{
    /**
     * Log an operation
     *
     * @param string $operation Operation name
     * @param string $entityType Entity type
     * @param string $entityId Entity ID
     * @param string $inputHash SHA256 of input parameters
     * @param array<string, mixed> $outputSummary Output summary
     * @param string $actor Actor name (system, admin, api, etc.)
     */
    public function log(
        string $operation,
        string $entityType,
        string $entityId,
        string $inputHash,
        array $outputSummary = [],
        string $actor = 'system'
    ): void {
        $id = $this->generateUuid();

        parent::insert('zeryon_audit_log', [
            'id'             => $id,
            'operation'      => $operation,
            'entity_type'    => $entityType,
            'entity_id'      => $entityId,
            'input_hash'     => $inputHash,
            'output_summary' => wp_json_encode($outputSummary),
            'actor'          => $actor,
            'occurred_at'    => $this->now(),
        ]);
    }
}
