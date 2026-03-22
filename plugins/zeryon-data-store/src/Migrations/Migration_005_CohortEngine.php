<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 005: Create cohort engine tables
 */
class Migration_005_CohortEngine extends AbstractMigration
{
    public function getVersion(): int
    {
        return 5;
    }

    public function up(): void
    {
        $this->createCohortsTable();
        $this->createCohortMembersTable();
    }

    private function createCohortsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_cohorts');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id                CHAR(36) NOT NULL,
            training_id       VARCHAR(255) NOT NULL,
            cohort_type       ENUM('trained','control') NOT NULL,
            department_id     VARCHAR(100),
            team_id           VARCHAR(100),
            salary_band       VARCHAR(50),
            enrollment_window_start BIGINT UNSIGNED NOT NULL,
            enrollment_window_end   BIGINT UNSIGNED NOT NULL,
            member_count      INT UNSIGNED NOT NULL DEFAULT 0,
            created_at        BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_training_type (training_id, cohort_type)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createCohortMembersTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_cohort_members');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id           CHAR(36) NOT NULL,
            cohort_id    CHAR(36) NOT NULL,
            user_id      CHAR(36) NOT NULL,
            added_at     BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_cohort_user (cohort_id, user_id),
            KEY idx_cohort (cohort_id),
            KEY idx_user (user_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
