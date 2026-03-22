<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 006: Create job queue table
 */
class Migration_006_Jobs extends AbstractMigration
{
    public function getVersion(): int
    {
        return 6;
    }

    public function up(): void
    {
        $this->createJobsTable();
    }

    private function createJobsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_jobs');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            job_type        VARCHAR(100) NOT NULL,
            status          ENUM('PENDING','RUNNING','DONE','FAILED') NOT NULL DEFAULT 'PENDING',
            payload         JSON NOT NULL,
            idempotency_key VARCHAR(255) NOT NULL,
            started_at      BIGINT UNSIGNED DEFAULT NULL,
            completed_at    BIGINT UNSIGNED DEFAULT NULL,
            error_message   TEXT DEFAULT NULL,
            created_at      BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_idempotency (idempotency_key),
            KEY idx_type_status (job_type, status)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
