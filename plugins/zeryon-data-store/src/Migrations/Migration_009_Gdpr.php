<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 009: Create GDPR compliance tables
 */
class Migration_009_Gdpr extends AbstractMigration
{
    public function getVersion(): int
    {
        return 9;
    }

    public function up(): void
    {
        $this->createDeletionRequestsTable();
        $this->createRetentionPoliciesTable();
    }

    private function createDeletionRequestsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_deletion_requests');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id           CHAR(36) NOT NULL,
            user_id      CHAR(36) NOT NULL,
            status       ENUM('pending','processing','completed') NOT NULL,
            requested_at BIGINT UNSIGNED NOT NULL,
            completed_at BIGINT UNSIGNED DEFAULT NULL,
            created_at   BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_user (user_id),
            KEY idx_status (status)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createRetentionPoliciesTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_retention_policies');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id             CHAR(36) NOT NULL,
            table_name     VARCHAR(100) NOT NULL,
            retention_days INT UNSIGNED NOT NULL,
            is_active      TINYINT(1) NOT NULL DEFAULT 1,
            created_at     BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_table (table_name),
            KEY idx_active (is_active)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
