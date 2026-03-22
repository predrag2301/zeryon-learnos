<?php

declare(strict_types=1);

namespace Zeryon\Core\Config;

/**
 * ZERYON configuration management using WordPress options
 */
class ZeryonConfig
{
    private const OPTION_PREFIX = 'zeryon_';

    /**
     * Get a configuration value
     *
     * @param string $key The configuration key
     * @param mixed $default Default value if key does not exist
     * @return mixed The configuration value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = get_option(self::OPTION_PREFIX . $key);

        if ($value === false) {
            return $default;
        }

        return $value;
    }

    /**
     * Set a configuration value
     *
     * @param string $key The configuration key
     * @param mixed $value The value to set
     */
    public function set(string $key, mixed $value): void
    {
        update_option(self::OPTION_PREFIX . $key, $value);
    }

    /**
     * Get all ZERYON configuration values
     *
     * @return array<string, mixed> All configuration values
     */
    public function all(): array
    {
        global $wpdb;

        // Get all options starting with ZERYON prefix
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_name, option_value FROM $wpdb->options WHERE option_name LIKE %s",
                self::OPTION_PREFIX . '%'
            )
        );

        $config = [];
        if ($results) {
            foreach ($results as $row) {
                $key = substr($row->option_name, strlen(self::OPTION_PREFIX));
                $config[$key] = maybe_unserialize($row->option_value);
            }
        }

        return $config;
    }

    /**
     * Delete a configuration value
     *
     * @param string $key The configuration key
     */
    public function delete(string $key): void
    {
        delete_option(self::OPTION_PREFIX . $key);
    }
}
