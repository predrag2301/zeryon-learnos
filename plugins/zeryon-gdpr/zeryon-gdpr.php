<?php
/**
 * Plugin Name: ZERYON GDPR
 * Plugin URI: https://zeryon.local
 * Description: GDPR compliance — erasure requests, anonymization, retention enforcement
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store
 * Text Domain: zeryon-gdpr
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_GDPR_FILE', __FILE__);
define('ZERYON_GDPR_DIR', dirname(__FILE__));
define('ZERYON_GDPR_VERSION', '1.0.0');

spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\Gdpr\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\Gdpr\\')));
        $file = ZERYON_GDPR_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

register_activation_hook(__FILE__, static function (): void {
    \Zeryon\Gdpr\RetentionPolicyService::seedDefaultPolicies();
});

add_action('zeryon_loaded', static function ($container): void {
    $container->singleton(
        \Zeryon\Gdpr\DeletionRequestService::class,
        static fn() => new \Zeryon\Gdpr\DeletionRequestService()
    );

    $container->singleton(
        \Zeryon\Gdpr\AnonymizationEngine::class,
        static fn() => new \Zeryon\Gdpr\AnonymizationEngine()
    );

    $container->singleton(
        \Zeryon\Gdpr\RetentionPolicyService::class,
        static fn() => new \Zeryon\Gdpr\RetentionPolicyService()
    );

    $container->singleton(
        \Zeryon\Gdpr\ConsentTracker::class,
        static fn() => new \Zeryon\Gdpr\ConsentTracker()
    );

    $container->singleton(
        \Zeryon\Gdpr\GdprAuditLog::class,
        static fn() => new \Zeryon\Gdpr\GdprAuditLog()
    );
}, 10, 1);

add_action('zeryon_weekly_maintenance', static function (): void {
    \Zeryon\Gdpr\RetentionPolicyService::enforce();
});
