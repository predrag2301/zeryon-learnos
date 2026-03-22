<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 004: Create ROI engine tables
 */
class Migration_004_RoiEngine extends AbstractMigration
{
    public function getVersion(): int
    {
        return 4;
    }

    public function up(): void
    {
        $this->createRoiResultsTable();
        $this->createRoiCostComponentsTable();
        $this->createRoiBenefitComponentsTable();
        $this->createRecommendationsTable();
    }

    private function createRoiResultsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_roi_results');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                   CHAR(36) NOT NULL,
            idempotency_key      VARCHAR(255) NOT NULL,
            training_id          VARCHAR(255) NOT NULL,
            cohort_id            CHAR(36) NOT NULL,
            period_start         BIGINT UNSIGNED NOT NULL,
            period_end           BIGINT UNSIGNED NOT NULL,
            total_cost           DECIMAL(15,2) NOT NULL DEFAULT 0,
            total_benefit        DECIMAL(15,2) NOT NULL DEFAULT 0,
            roi_percentage       DECIMAL(10,4) NOT NULL,
            included_users       INT UNSIGNED NOT NULL,
            excluded_users       INT UNSIGNED NOT NULL DEFAULT 0,
            exclusion_reasons    TEXT,
            computed_at          BIGINT UNSIGNED NOT NULL,
            computation_version  VARCHAR(50) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_idempotency (idempotency_key),
            KEY idx_training (training_id),
            KEY idx_period (period_start, period_end)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createRoiCostComponentsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_roi_cost_components');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id             CHAR(36) NOT NULL,
            roi_result_id  CHAR(36) NOT NULL,
            component_type ENUM('training_time','content_production','overhead') NOT NULL,
            user_id        CHAR(36) DEFAULT NULL,
            amount_eur     DECIMAL(15,2) NOT NULL,
            description    VARCHAR(255),
            PRIMARY KEY (id),
            KEY idx_roi_result (roi_result_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createRoiBenefitComponentsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_roi_benefit_components');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                  CHAR(36) NOT NULL,
            roi_result_id       CHAR(36) NOT NULL,
            user_id             CHAR(36) NOT NULL,
            kpi_id              CHAR(36) NOT NULL,
            kpi_delta_raw       DECIMAL(15,4),
            kpi_delta_normalized DECIMAL(7,4),
            attribution_weight  DECIMAL(5,4) NOT NULL,
            monetization_factor DECIMAL(15,4) NOT NULL,
            benefit_eur         DECIMAL(15,2) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_roi_result (roi_result_id),
            KEY idx_user_kpi (user_id, kpi_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createRecommendationsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_recommendations');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            training_id     VARCHAR(255) NOT NULL,
            rule_code       VARCHAR(100) NOT NULL,
            flag_type       ENUM('HIGH_ROI','LOW_ROI','LOW_COMPLETION','NEGATIVE_KPI_IMPACT','OVER_TIME') NOT NULL,
            severity        ENUM('INFO','WARNING','CRITICAL') NOT NULL,
            title           VARCHAR(255) NOT NULL,
            message         TEXT NOT NULL,
            roi_result_id   CHAR(36) DEFAULT NULL,
            generated_at    BIGINT UNSIGNED NOT NULL,
            is_dismissed    TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_training (training_id),
            KEY idx_flag_type (flag_type)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
