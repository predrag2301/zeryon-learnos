<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Migration runner for ZERYON database schema
 */
class MigrationRunner
{
    private const DB_VERSION_OPTION = 'zeryon_db_version';
    private const CURRENT_VERSION = 11;

    /**
     * Run all pending migrations
     */
    public static function run(): void
    {
        $currentVersion = self::getVersion();
        $migrations = self::getAllMigrations();

        foreach ($migrations as $migration) {
            if ($migration->getVersion() > $currentVersion) {
                try {
                    $migration->run();
                    self::setVersion($migration->getVersion());
                } catch (Throwable $e) {
                    wp_die(sprintf(
                        'Migration %d failed: %s',
                        $migration->getVersion(),
                        esc_html($e->getMessage())
                    ));
                }
            }
        }
    }

    /**
     * Get the current database version
     *
     * @return int
     */
    public static function getVersion(): int
    {
        return (int) get_option(self::DB_VERSION_OPTION, 0);
    }

    /**
     * Set the database version
     *
     * @param int $version
     */
    public static function setVersion(int $version): void
    {
        update_option(self::DB_VERSION_OPTION, $version);
    }

    /**
     * Get all migration instances in order
     *
     * @return array<AbstractMigration>
     */
    private static function getAllMigrations(): array
    {
        return [
            new Migration_001_CoreSchema(),
            new Migration_002_EventStore(),
            new Migration_003_KpiEngine(),
            new Migration_004_RoiEngine(),
            new Migration_005_CohortEngine(),
            new Migration_006_Jobs(),
            new Migration_007_Ingestion(),
            new Migration_008_AuditLog(),
            new Migration_009_Gdpr(),
            new Migration_010_ReadModels(),
            new Migration_011_RecommendationsReadModel(),
        ];
    }
}
