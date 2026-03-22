<?php

declare(strict_types=1);

namespace Zeryon\Gdpr;

class GdprAuditLog
{
    public static function log(string $operation, string $entityId, string $details = ''): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_audit_log';

        $wpdb->insert(
            $table,
            [
                'id' => wp_generate_uuid4(),
                'operation' => 'gdpr.' . $operation,
                'entity_type' => 'gdpr',
                'entity_id' => $entityId,
                'input_hash' => hash('sha256', $entityId . $operation),
                'output_summary' => json_encode(['details' => $details]),
                'actor' => 'gdpr',
                'created_at' => time(),
            ],
            ['%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d']
        );
    }
}
