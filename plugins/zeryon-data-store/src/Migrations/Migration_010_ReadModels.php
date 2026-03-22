<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 010: Create read model tables for dashboard performance
 */
class Migration_010_ReadModels extends AbstractMigration
{
    public function getVersion(): int
    {
        return 10;
    }

    public function up(): void
    {
        $this->createRoiSummaryTable();
        $this->createKpiTrendsTable();
        $this->createTrainingRankingTable();
        $this->createCohortComparisonTable();
    }

    private function createRoiSummaryTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_roi_summary');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            training_id       VARCHAR(255) NOT NULL,
            training_title    VARCHAR(500) NOT NULL,
            period_start      BIGINT UNSIGNED NOT NULL,
            period_end        BIGINT UNSIGNED NOT NULL,
            roi_percentage    DECIMAL(10,4),
            total_cost        DECIMAL(15,2),
            total_benefit     DECIMAL(15,2),
            included_users    INT UNSIGNED,
            flag              ENUM('HIGH','NORMAL','LOW') DEFAULT 'NORMAL',
            refreshed_at      BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (training_id, period_start, period_end)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createKpiTrendsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_kpi_trends');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            training_id       VARCHAR(255) NOT NULL,
            kpi_id            CHAR(36) NOT NULL,
            period_start      BIGINT UNSIGNED NOT NULL,
            avg_baseline      DECIMAL(15,4),
            avg_post_lag      DECIMAL(15,4),
            avg_delta         DECIMAL(15,4),
            cohort_size       INT UNSIGNED,
            refreshed_at      BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (training_id, kpi_id, period_start)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createTrainingRankingTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_training_ranking');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            rank_position     INT UNSIGNED NOT NULL,
            training_id       VARCHAR(255) NOT NULL,
            training_title    VARCHAR(500) NOT NULL,
            roi_percentage    DECIMAL(10,4),
            period_label      VARCHAR(100) NOT NULL,
            refreshed_at      BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (rank_position, period_label)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createCohortComparisonTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_cohort_comparison');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            training_id        VARCHAR(255) NOT NULL,
            kpi_id             CHAR(36) NOT NULL,
            period_start       BIGINT UNSIGNED NOT NULL,
            trained_mean_delta DECIMAL(15,4),
            control_mean_delta DECIMAL(15,4),
            trained_size       INT UNSIGNED,
            control_size       INT UNSIGNED,
            refreshed_at       BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (training_id, kpi_id, period_start)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
