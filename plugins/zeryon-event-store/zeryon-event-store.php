<?php
/**
 * Plugin Name: ZERYON Event Store
 * Plugin URI: https://zeryon.local
 * Description: ZERYON Learning Analytics — Event sourcing and outbox pattern
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-data-store
 * Text Domain: zeryon-event-store
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_EVENT_STORE_FILE', __FILE__);
define('ZERYON_EVENT_STORE_DIR', dirname(__FILE__));
define('ZERYON_EVENT_STORE_VERSION', '1.0.0');

// Register autoloader for ZERYON Event Store classes
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\EventStore\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\EventStore\\')));
        $file = ZERYON_EVENT_STORE_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Hook into zeryon_loaded to register event store
add_action('zeryon_loaded', static function ($container): void {
    // Bind event store into the container
    $container->singleton(
        \Zeryon\EventStore\EventStore::class,
        static fn() => new \Zeryon\EventStore\EventStore()
    );

    $container->singleton(
        \Zeryon\EventStore\OutboxProcessor::class,
        static fn() => new \Zeryon\EventStore\OutboxProcessor()
    );
}, 10, 1);

// Schedule outbox processing every minute
add_action('init', static function (): void {
    if (!wp_next_scheduled('zeryon_outbox_process')) {
        wp_schedule_event(time(), 'zeryon_every_minute', 'zeryon_outbox_process');
    }
});

// Register custom cron interval
add_filter('cron_schedules', [
    \Zeryon\EventStore\OutboxProcessor::class,
    'registerCronInterval',
]);

// Handle the outbox processing cron job
add_action('zeryon_outbox_process', static function (): void {
    try {
        $processor = new \Zeryon\EventStore\OutboxProcessor();
        $processor->process();
    } catch (Throwable $e) {
        error_log(sprintf('ZERYON Outbox processing failed: %s', $e->getMessage()));
    }
});
