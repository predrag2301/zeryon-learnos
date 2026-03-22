<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Abstract base repository for all ZERYON repositories
 */
abstract class AbstractRepository
{
    /**
     * Get the table name with WordPress prefix
     *
     * @param string $table Table name (must start with 'zeryon_')
     * @return string Full table name
     * @throws Exception
     */
    protected function getTableName(string $table): string
    {
        if (!str_starts_with($table, 'zeryon_')) {
            throw new Exception('Invalid table name: only ZERYON tables are allowed');
        }

        global $wpdb;
        return $wpdb->prefix . $table;
    }

    /**
     * Generate a UUID v4
     *
     * @return string
     */
    protected function generateUuid(): string
    {
        if (function_exists('wp_generate_uuid4')) {
            return wp_generate_uuid4();
        }

        // Fallback UUID v4 generator
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }

    /**
     * Get current timestamp
     *
     * @return int UNIX timestamp
     */
    protected function now(): int
    {
        return time();
    }

    /**
     * Prepare and execute a query
     *
     * @param string $query Query with %d, %s, %f placeholders
     * @param mixed ...$args Values to bind
     * @return array|object|null
     */
    protected function query(string $query, ...$args)
    {
        global $wpdb;

        if (!empty($args)) {
            $query = $wpdb->prepare($query, ...$args);
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_results($query);
    }

    /**
     * Get a single row
     *
     * @param string $query Query with %d, %s, %f placeholders
     * @param mixed ...$args Values to bind
     * @return object|null
     */
    protected function queryRow(string $query, ...$args)
    {
        global $wpdb;

        if (!empty($args)) {
            $query = $wpdb->prepare($query, ...$args);
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_row($query);
    }

    /**
     * Get a single value
     *
     * @param string $query Query with %d, %s, %f placeholders
     * @param mixed ...$args Values to bind
     * @return mixed
     */
    protected function queryVar(string $query, ...$args)
    {
        global $wpdb;

        if (!empty($args)) {
            $query = $wpdb->prepare($query, ...$args);
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_var($query);
    }

    /**
     * Insert a row
     *
     * @param string $table Table name
     * @param array<string, mixed> $data Data to insert
     * @return bool
     */
    protected function insert(string $table, array $data): bool
    {
        global $wpdb;

        $result = $wpdb->insert($this->getTableName($table), $data);
        return $result !== false;
    }

    /**
     * Update rows
     *
     * @param string $table Table name
     * @param array<string, mixed> $data Data to update
     * @param array<string, mixed> $where Where clause
     * @return bool
     */
    protected function update(string $table, array $data, array $where): bool
    {
        global $wpdb;

        $result = $wpdb->update($this->getTableName($table), $data, $where);
        return $result !== false;
    }

    /**
     * Hash a string (for idempotency keys)
     *
     * @param string $str
     * @return string SHA256 hash
     */
    protected function hash(string $str): string
    {
        return hash('sha256', $str);
    }
}
