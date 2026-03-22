<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 011: Create recommendations read model and add covering index
 */
class Migration_011_RecommendationsReadModel extends AbstractMigration
{
    public function getVersion(): int
    {
        return 11;
    }

    public function up(): void
    {
        $this->createRecommendationsReadModelTable();
        $this->addCoveringIndexToTrainingRanking();
    }

    private function createRecommendationsReadModelTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_recommendations');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            training_id        VARCHAR(255) NOT NULL,
            flag_type          ENUM('HIGH_ROI','LOW_ROI','LOW_COMPLETION','NEGATIVE_KPI_IMPACT','OVER_TIME') NOT NULL,
            severity           ENUM('INFO','WARNING','CRITICAL') NOT NULL,
            title              VARCHAR(255) NOT NULL,
            message            TEXT NOT NULL,
            roi_result_id      CHAR(36) DEFAULT NULL,
            generated_at       BIGINT UNSIGNED NOT NULL,
            is_dismissed       TINYINT(1) NOT NULL DEFAULT 0,
            refreshed_at       BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (training_id, flag_type),
            KEY idx_severity (severity),
            KEY idx_dismissed (is_dismissed)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function addCoveringIndexToTrainingRanking(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_rm_training_ranking');

        // Use ALTER TABLE with IF NOT EXISTS to ensure idempotency
        $wpdb->query("ALTER TABLE {$table}
            ADD KEY IF NOT EXISTS idx_period_training (period_label, training_id)");
    }
}
