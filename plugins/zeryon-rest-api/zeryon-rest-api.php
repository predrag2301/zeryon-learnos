<?php
/**
 * Plugin Name: ZERYON REST API
 * Plugin URI: https://zeryon.local
 * Description: REST API endpoints for ZERYON dashboard and external integrations
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store, zeryon-kpi-engine, zeryon-roi-engine
 * Text Domain: zeryon-rest-api
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_REST_API_FILE', __FILE__);
define('ZERYON_REST_API_DIR', dirname(__FILE__));
define('ZERYON_REST_API_VERSION', '1.0.0');

spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\RestApi\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\RestApi\\')));
        $file = ZERYON_REST_API_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

add_action('rest_api_init', static function (): void {
    \Zeryon\RestApi\RouteRegistrar::register();
});

add_action('zeryon_loaded', static function ($container): void {
    $container->singleton(
        \Zeryon\RestApi\RouteRegistrar::class,
        static fn() => new \Zeryon\RestApi\RouteRegistrar()
    );

    $container->singleton(
        \Zeryon\RestApi\Middleware\AuthMiddleware::class,
        static fn() => new \Zeryon\RestApi\Middleware\AuthMiddleware()
    );

    $container->singleton(
        \Zeryon\RestApi\Middleware\RateLimiter::class,
        static fn() => new \Zeryon\RestApi\Middleware\RateLimiter()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\DashboardController::class,
        static fn() => new \Zeryon\RestApi\Controllers\DashboardController()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\TrainingController::class,
        static fn() => new \Zeryon\RestApi\Controllers\TrainingController()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\RoiController::class,
        static fn() => new \Zeryon\RestApi\Controllers\RoiController()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\KpiController::class,
        static fn() => new \Zeryon\RestApi\Controllers\KpiController()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\CohortController::class,
        static fn() => new \Zeryon\RestApi\Controllers\CohortController()
    );

    $container->singleton(
        \Zeryon\RestApi\Controllers\ConfigController::class,
        static fn() => new \Zeryon\RestApi\Controllers\ConfigController()
    );

    $container->singleton(
        \Zeryon\RestApi\Transformers\RoiTransformer::class,
        static fn() => new \Zeryon\RestApi\Transformers\RoiTransformer()
    );

    $container->singleton(
        \Zeryon\RestApi\Transformers\KpiTrendTransformer::class,
        static fn() => new \Zeryon\RestApi\Transformers\KpiTrendTransformer()
    );

    $container->singleton(
        \Zeryon\RestApi\Schemas\ResponseSchema::class,
        static fn() => new \Zeryon\RestApi\Schemas\ResponseSchema()
    );
}, 10, 1);
