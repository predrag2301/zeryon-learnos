<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 003: Create KPI engine tables
 */
class Migration_003_KpiEngine extends AbstractMigration
{
    public function getVersion(): int
    {
        return 3;
    }

    public function up(): void
    {
        $this->createKpiDefinitionsTable();
        $this->createKpiMappingsTable();
        $this->createKpiSnapshotsTable();
    }

    private function createKpiDefinitionsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_kpi_definitions');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id               CHAR(36) NOT NULL,
            kpi_code         VARCHAR(100) NOT NULL,
            kpi_name         VARCHAR(255) NOT NULL,
            version          INT UNSIGNED NOT NULL DEFAULT 1,
            is_active        TINYINT(1) NOT NULL DEFAULT 1,
            formula          TEXT NOT NULL,
            unit             VARCHAR(50) NOT NULL,
            min_value        DECIMAL(15,4) NOT NULL,
            max_value        DECIMAL(15,4) NOT NULL,
            monetization_factor DECIMAL(15,4) NOT NULL DEFAULT 0,
            source_system    ENUM('crm','hr','learndash','manual') NOT NULL,
            source_field_map VARCHAR(500),
            created_at       BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_code_version (kpi_code, version),
            KEY idx_kpi_code (kpi_code),
            KEY idx_active (is_active)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createKpiMappingsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_kpi_mappings');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id               CHAR(36) NOT NULL,
            training_id      VARCHAR(255) NOT NULL,
            kpi_id           CHAR(36) NOT NULL,
            weight           DECIMAL(5,4) NOT NULL,
            lag_days         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
            is_active        TINYINT(1) NOT NULL DEFAULT 1,
            created_at       BIGINT UNSIGNED NOT NULL,
            updated_at       BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_training_kpi (training_id, kpi_id),
            KEY idx_training (training_id),
            KEY idx_kpi (kpi_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createKpiSnapshotsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_kpi_snapshots');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                CHAR(36) NOT NULL,
            idempotency_key   VARCHAR(255) NOT NULL,
            user_id           CHAR(36) NOT NULL,
            kpi_id            CHAR(36) NOT NULL,
            snapshot_type     ENUM('baseline','post_lag') NOT NULL,
            training_id       VARCHAR(255) NOT NULL,
            raw_value         DECIMAL(15,4),
            normalized_value  DECIMAL(7,4),
            is_missing        TINYINT(1) NOT NULL DEFAULT 0,
            missing_reason    VARCHAR(255) DEFAULT NULL,
            snapshot_at       BIGINT UNSIGNED NOT NULL,
            period_start      BIGINT UNSIGNED NOT NULL,
            period_end        BIGINT UNSIGNED NOT NULL,
            created_at        BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_idempotency (idempotency_key),
            KEY idx_user_kpi (user_id, kpi_id),
            KEY idx_training (training_id),
            KEY idx_snapshot_type (snapshot_type),
            KEY idx_snapshot_at (snapshot_at)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
