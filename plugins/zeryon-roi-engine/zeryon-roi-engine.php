<?php
/**
 * Plugin Name: ZERYON ROI Engine
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics — ROI calculation, cost/benefit analysis, correlation, and recommendations
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store, zeryon-kpi-engine, zeryon-cohort-engine
 * Text Domain: zeryon-roi-engine
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_ROI_ENGINE_FILE', __FILE__);
define('ZERYON_ROI_ENGINE_DIR', dirname(__FILE__));
define('ZERYON_ROI_ENGINE_VERSION', '1.0.0');

// Register autoloader for ZERYON ROI Engine classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\RoiEngine\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\RoiEngine\\')));
        $file = ZERYON_ROI_ENGINE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Hook into zeryon_loaded to register ROI engine services
add_action('zeryon_loaded', static function ($container): void {
    $container->singleton(
        \Zeryon\RoiEngine\RoiCalculationService::class,
        static fn() => new \Zeryon\RoiEngine\RoiCalculationService()
    );

    $container->singleton(
        \Zeryon\RoiEngine\CostCalculator::class,
        static fn() => new \Zeryon\RoiEngine\CostCalculator()
    );

    $container->singleton(
        \Zeryon\RoiEngine\BenefitCalculator::class,
        static fn() => new \Zeryon\RoiEngine\BenefitCalculator()
    );

    $container->singleton(
        \Zeryon\RoiEngine\AttributionEngine::class,
        static fn() => new \Zeryon\RoiEngine\AttributionEngine()
    );

    $container->singleton(
        \Zeryon\RoiEngine\CorrelationCalculator::class,
        static fn() => new \Zeryon\RoiEngine\CorrelationCalculator()
    );

    $container->singleton(
        \Zeryon\RoiEngine\RecommendationEvaluator::class,
        static fn() => new \Zeryon\RoiEngine\RecommendationEvaluator()
    );

    $container->singleton(
        \Zeryon\RoiEngine\ReadModelBuilder::class,
        static fn() => new \Zeryon\RoiEngine\ReadModelBuilder()
    );
}, 10, 1);
