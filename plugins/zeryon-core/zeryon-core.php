<?php
/**
 * Plugin Name: ZERYON Core
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics System — Core infrastructure and DI container
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Text Domain: zeryon-core
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_CORE_FILE', __FILE__);
define('ZERYON_CORE_DIR', dirname(__FILE__));
define('ZERYON_CORE_VERSION', '1.0.0');

// Register autoloader for ZERYON Core classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\Core\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\Core\\')));
        $file = ZERYON_CORE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Activation hook
register_activation_hook(__FILE__, static function (): void {
    do_action('zeryon_core_activated');
});

// Plugin initialization
add_action('plugins_loaded', static function (): void {
    // Bootstrap the ZERYON container
    try {
        $container = new \Zeryon\Core\Container\ZeryonContainer();

        // Register core bindings
        $container->singleton(
            \Zeryon\Core\Config\ZeryonConfig::class,
            static fn() => new \Zeryon\Core\Config\ZeryonConfig()
        );

        // Store container in global for access across plugins
        $GLOBALS['zeryon_container'] = $container;

        // Fire action for other plugins to hook into
        do_action('zeryon_loaded', $container);

        // Check for required sibling plugins
        self::checkSiblingPlugins();

    } catch (Throwable $e) {
        wp_die(
            sprintf(
                'ZERYON Core initialization failed: %s',
                esc_html($e->getMessage())
            )
        );
    }
}, 5); // Priority 5 to run early

/**
 * Check that all required ZERYON plugins are active
 */
function checkSiblingPlugins(): void {
    $required_plugins = [
        'zeryon-data-store/zeryon-data-store.php',
        'zeryon-event-store/zeryon-event-store.php',
    ];

    $active_plugins = apply_filters('active_plugins', get_option('active_plugins'));
    $missing = [];

    foreach ($required_plugins as $plugin) {
        if (!in_array($plugin, $active_plugins, true)) {
            $missing[] = $plugin;
        }
    }

    if (!empty($missing)) {
        add_action('admin_notices', static function () use ($missing): void {
            printf(
                '<div class="notice notice-warning is-dismissible"><p><strong>ZERYON Core:</strong> The following required plugins are not active: %s</p></div>',
                esc_html(implode(', ', $missing))
            );
        });
    }
}
