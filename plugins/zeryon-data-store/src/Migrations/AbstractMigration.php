<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Migrations;

/**
 * Abstract base class for all migrations
 */
abstract class AbstractMigration
{
    /**
     * Get the migration version number
     *
     * @return int
     */
    abstract public function getVersion(): int;

    /**
     * Execute the migration
     */
    abstract public function up(): void;

    /**
     * Run the migration with error handling
     *
     * @throws Exception If migration fails
     */
    final public function run(): void
    {
        try {
            $this->up();
        } catch (Exception $e) {
            throw new Exception(
                sprintf(
                    'Migration %d failed: %s',
                    $this->getVersion(),
                    $e->getMessage()
                ),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Get the table prefix (only for ZERYON tables)
     *
     * @return string
     */
    protected function getTablePrefix(): string
    {
        global $wpdb;
        return $wpdb->prefix;
    }

    /**
     * Get full table name with prefix
     *
     * @param string $table Table name (without prefix)
     * @return string Full table name
     */
    protected function getTableName(string $table): string
    {
        if (!str_starts_with($table, 'zeryon_')) {
            throw new Exception('Invalid table name: only ZERYON tables are allowed');
        }

        return $this->getTablePrefix() . $table;
    }

    /**
     * Execute raw SQL with proper error handling
     *
     * @param string $sql
     * @throws Exception
     */
    protected function executeSql(string $sql): void
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query($sql);

        if ($result === false) {
            throw new Exception(sprintf('SQL Error: %s', $wpdb->last_error));
        }
    }
}
