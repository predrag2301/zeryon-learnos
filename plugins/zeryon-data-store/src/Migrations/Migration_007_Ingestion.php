<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 007: Create data ingestion tables
 */
class Migration_007_Ingestion extends AbstractMigration
{
    public function getVersion(): int
    {
        return 7;
    }

    public function up(): void
    {
        $this->createExternalKpiDataTable();
        $this->createIngestionLogTable();
        $this->createCostModelsTable();
    }

    private function createExternalKpiDataTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_external_kpi_data');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                CHAR(36) NOT NULL,
            idempotency_key   VARCHAR(255) NOT NULL,
            user_id           CHAR(36) NOT NULL,
            kpi_id            CHAR(36) NOT NULL,
            raw_value         DECIMAL(15,4) NOT NULL,
            measured_at       BIGINT UNSIGNED NOT NULL,
            source_system     VARCHAR(100) NOT NULL,
            ingestion_batch   CHAR(36) NOT NULL,
            created_at        BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_idempotency (idempotency_key),
            KEY idx_user_kpi_date (user_id, kpi_id, measured_at)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createIngestionLogTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_ingestion_log');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            source_system   VARCHAR(100) NOT NULL,
            batch_id        CHAR(36) NOT NULL,
            records_fetched INT UNSIGNED NOT NULL DEFAULT 0,
            records_valid   INT UNSIGNED NOT NULL DEFAULT 0,
            records_skipped INT UNSIGNED NOT NULL DEFAULT 0,
            records_failed  INT UNSIGNED NOT NULL DEFAULT 0,
            status          ENUM('SUCCESS','PARTIAL','FAILED') NOT NULL,
            error_details   JSON DEFAULT NULL,
            started_at      BIGINT UNSIGNED NOT NULL,
            completed_at    BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_source (source_system),
            KEY idx_batch (batch_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createCostModelsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_cost_models');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                          CHAR(36) NOT NULL,
            org_id                      VARCHAR(100) NOT NULL DEFAULT 'default',
            hourly_rate_default         DECIMAL(10,2) NOT NULL,
            hourly_rate_by_salary_band  JSON NOT NULL,
            content_production_default  DECIMAL(10,2) NOT NULL DEFAULT 0,
            is_active                   TINYINT(1) NOT NULL DEFAULT 1,
            created_at                  BIGINT UNSIGNED NOT NULL,
            updated_at                  BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_org (org_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
