<?php
/**
 * Plugin Name: ZERYON Ingestion
 * Plugin URI: https://zeryon.local
 * Description: External CRM and HR data adapters and ingestion pipeline.
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Text Domain: zeryon-ingestion
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_INGESTION_FILE', __FILE__);
define('ZERYON_INGESTION_DIR', dirname(__FILE__));
define('ZERYON_INGESTION_VERSION', '1.0.0');

// Register PSR-4 autoloader for Zeryon\Ingestion
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\Ingestion\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\Ingestion\\')));
        $file = ZERYON_INGESTION_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Activation hook
register_activation_hook(__FILE__, static function (): void {
    do_action('zeryon_ingestion_activated');
});

// Plugin initialization
add_action('plugins_loaded', static function (): void {
    // This plugin doesn't require bootstrap, but remains available for ingestion operations
    // The zeryon-job-runner will handle ingestion job execution
}, 25);
