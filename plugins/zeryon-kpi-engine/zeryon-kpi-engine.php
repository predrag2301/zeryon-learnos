<?php
/**
 * Plugin Name: ZERYON KPI Engine
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics — KPI definitions, versioning, snapshots, normalization, and delta calculation
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store
 * Text Domain: zeryon-kpi-engine
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_KPI_ENGINE_FILE', __FILE__);
define('ZERYON_KPI_ENGINE_DIR', dirname(__FILE__));
define('ZERYON_KPI_ENGINE_VERSION', '1.0.0');

// Register autoloader for ZERYON KPI Engine classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\KpiEngine\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\KpiEngine\\')));
        $file = ZERYON_KPI_ENGINE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Hook into zeryon_loaded to register KPI engine services
add_action('zeryon_loaded', static function ($container): void {
    // Bind KPI engine services into the container
    $container->singleton(
        \Zeryon\KpiEngine\KpiDefinitionService::class,
        static fn() => new \Zeryon\KpiEngine\KpiDefinitionService()
    );

    $container->singleton(
        \Zeryon\KpiEngine\KpiMappingService::class,
        static fn() => new \Zeryon\KpiEngine\KpiMappingService()
    );

    $container->singleton(
        \Zeryon\KpiEngine\KpiSnapshotService::class,
        static fn() => new \Zeryon\KpiEngine\KpiSnapshotService()
    );

    $container->singleton(
        \Zeryon\KpiEngine\KpiNormalizer::class,
        static fn() => new \Zeryon\KpiEngine\KpiNormalizer()
    );

    $container->singleton(
        \Zeryon\KpiEngine\KpiFormulaEvaluator::class,
        static fn() => new \Zeryon\KpiEngine\KpiFormulaEvaluator()
    );

    $container->singleton(
        \Zeryon\KpiEngine\KpiDeltaCalculator::class,
        static fn() => new \Zeryon\KpiEngine\KpiDeltaCalculator()
    );
}, 10, 1);
