<?php
/**
 * Plugin Name: ZERYON Cohort Engine
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics — Cohort definition, matching, and comparison
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store, zeryon-kpi-engine
 * Text Domain: zeryon-cohort-engine
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_COHORT_ENGINE_FILE', __FILE__);
define('ZERYON_COHORT_ENGINE_DIR', dirname(__FILE__));
define('ZERYON_COHORT_ENGINE_VERSION', '1.0.0');

// Register autoloader for ZERYON Cohort Engine classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\CohortEngine\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\CohortEngine\\')));
        $file = ZERYON_COHORT_ENGINE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Hook into zeryon_loaded to register cohort engine services
add_action('zeryon_loaded', static function ($container): void {
    $container->singleton(
        \Zeryon\CohortEngine\CohortDefinitionService::class,
        static fn() => new \Zeryon\CohortEngine\CohortDefinitionService()
    );

    $container->singleton(
        \Zeryon\CohortEngine\CohortMatcher::class,
        static fn() => new \Zeryon\CohortEngine\CohortMatcher()
    );

    $container->singleton(
        \Zeryon\CohortEngine\CohortSnapshotService::class,
        static fn() => new \Zeryon\CohortEngine\CohortSnapshotService()
    );
}, 10, 1);
