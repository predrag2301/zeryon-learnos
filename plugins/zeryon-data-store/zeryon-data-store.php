<?php
/**
 * Plugin Name: ZERYON Data Store
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics — Data persistence, migrations, and repositories
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core
 * Text Domain: zeryon-data-store
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_DATA_STORE_FILE', __FILE__);
define('ZERYON_DATA_STORE_DIR', dirname(__FILE__));
define('ZERYON_DATA_STORE_VERSION', '1.0.0');

// Register autoloader for ZERYON Data Store classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\DataStore\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\DataStore\\')));
        $file = ZERYON_DATA_STORE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Activation hook - run migrations
register_activation_hook(__FILE__, static function (): void {
    try {
        \Zeryon\DataStore\Migrations\MigrationRunner::run();
    } catch (Throwable $e) {
        wp_die(sprintf('ZERYON Data Store activation failed: %s', esc_html($e->getMessage())));
    }
});

// Hook into zeryon_loaded to register repositories
add_action('zeryon_loaded', static function ($container): void {
    // Bind repositories into the container
    $container->singleton(
        \Zeryon\DataStore\Repositories\UserRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\UserRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\TrainingEventRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\TrainingEventRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\KpiDefinitionRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\KpiDefinitionRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\KpiMappingRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\KpiMappingRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\KpiSnapshotRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\KpiSnapshotRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\RoiResultRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\RoiResultRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\CohortRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\CohortRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\JobStateRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\JobStateRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\AuditLogRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\AuditLogRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\IngestionLogRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\IngestionLogRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\CostModelRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\CostModelRepository()
    );

    $container->singleton(
        \Zeryon\DataStore\Repositories\RecommendationRepository::class,
        static fn() => new \Zeryon\DataStore\Repositories\RecommendationRepository()
    );
}, 10, 1);
