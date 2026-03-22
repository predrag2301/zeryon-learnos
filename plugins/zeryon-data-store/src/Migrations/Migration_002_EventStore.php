<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration 002: Create event store tables
 */
class Migration_002_EventStore extends AbstractMigration
{
    public function getVersion(): int
    {
        return 2;
    }

    public function up(): void
    {
        $this->createEventsTable();
        $this->createEventOutboxTable();
    }

    private function createEventsTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_events');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            event_type      VARCHAR(255) NOT NULL,
            aggregate_type  VARCHAR(100) NOT NULL,
            aggregate_id    VARCHAR(255) NOT NULL,
            payload         JSON NOT NULL,
            schema_version  TINYINT UNSIGNED NOT NULL DEFAULT 1,
            occurred_at     BIGINT UNSIGNED NOT NULL,
            recorded_at     BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_aggregate (aggregate_type, aggregate_id),
            KEY idx_event_type (event_type),
            KEY idx_occurred_at (occurred_at)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private function createEventOutboxTable(): void
    {
        global $wpdb;

        $table = $this->getTableName('zeryon_event_outbox');
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id              CHAR(36) NOT NULL,
            event_id        CHAR(36) NOT NULL,
            consumer        VARCHAR(255) NOT NULL,
            status          ENUM('PENDING','PROCESSING','DONE','FAILED') NOT NULL DEFAULT 'PENDING',
            attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
            last_error      TEXT DEFAULT NULL,
            scheduled_at    BIGINT UNSIGNED NOT NULL,
            processed_at    BIGINT UNSIGNED DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_status_scheduled (status, scheduled_at),
            KEY idx_event_id (event_id)
        ) ENGINE=InnoDB $charset";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
