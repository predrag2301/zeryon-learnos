<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 001: Create core schema tables
 */
class Migration_001_CoreSchema extends AbstractMigration
{
    public function getVersion(): int
    {
        return 1;
    }

    public function up(): void
    {
        $this->createUsersTable();
        $this->createTrainingEventsTable();
    }

    private function createUsersTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_users');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id               CHAR(36) NOT NULL,
            wp_user_id       BIGINT UNSIGNED NOT NULL,
            department_id    VARCHAR(100),
            team_id          VARCHAR(100),
            salary_band      VARCHAR(50),
            created_at       BIGINT UNSIGNED NOT NULL,
            updated_at       BIGINT UNSIGNED NOT NULL,
            anonymized_at    BIGINT UNSIGNED DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_wp_user_id (wp_user_id),
            KEY idx_department (department_id),
            KEY idx_team (team_id),
            KEY idx_salary_band (salary_band)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createTrainingEventsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_training_events');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                CHAR(36) NOT NULL,
            idempotency_key   VARCHAR(255) NOT NULL,
            user_id           CHAR(36) NOT NULL,
            training_id       VARCHAR(255) NOT NULL,
            training_type     ENUM('course','learning_path','group') NOT NULL,
            event_type        ENUM('enrolled','completed','quiz_passed','time_recorded') NOT NULL,
            event_at          BIGINT UNSIGNED NOT NULL,
            time_spent_seconds INT UNSIGNED DEFAULT 0,
            quiz_score        DECIMAL(5,2) DEFAULT NULL,
            source            ENUM('learndash','manual','import') NOT NULL,
            created_at        BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_idempotency (idempotency_key),
            KEY idx_user_training (user_id, training_id),
            KEY idx_training_event (training_id, event_type),
            KEY idx_event_at (event_at)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
