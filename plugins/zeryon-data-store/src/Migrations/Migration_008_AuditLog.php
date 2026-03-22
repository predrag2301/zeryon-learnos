<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 008: Create audit log table
 */
class Migration_008_AuditLog extends AbstractMigration
{
    public function getVersion(): int
    {
        return 8;
    }

    public function up(): void
    {
        $this->createAuditLogTable();
    }

    private function createAuditLogTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_audit_log');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            operation       VARCHAR(100) NOT NULL,
            entity_type     VARCHAR(100) NOT NULL,
            entity_id       VARCHAR(255) NOT NULL,
            input_hash      VARCHAR(64) NOT NULL,
            output_summary  JSON DEFAULT NULL,
            actor           VARCHAR(100) NOT NULL,
            occurred_at     BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_operation (operation),
            KEY idx_entity (entity_type, entity_id),
            KEY idx_occurred_at (occurred_at)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
