<?php
/**
 * Plugin Name: ZERYON Bridge – LearnDash
 * Plugin URI: https://zeryon.local
 * Description: Captures LearnDash events and translates them to ZERYON domain events.
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Text Domain: zeryon-bridge-learndash
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_BRIDGE_LEARNDASH_FILE', __FILE__);
define('ZERYON_BRIDGE_LEARNDASH_DIR', dirname(__FILE__));
define('ZERYON_BRIDGE_LEARNDASH_VERSION', '1.0.0');

// Register PSR-4 autoloader for Zeryon\BridgeLearnDash
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\BridgeLearnDash\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\BridgeLearnDash\\')));
        $file = ZERYON_BRIDGE_LEARNDASH_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Activation hook
register_activation_hook(__FILE__, static function (): void {
    do_action('zeryon_bridge_learndash_activated');
});

// Hook into zeryon_loaded to wire all hook listeners
add_action('zeryon_loaded', static function (): void {
    try {
        // Register all LearnDash event hooks
        $courseCompletionHook = new \Zeryon\BridgeLearnDash\Hooks\CourseCompletionHook();
        $courseCompletionHook->register();

        $lessonCompletionHook = new \Zeryon\BridgeLearnDash\Hooks\LessonCompletionHook();
        $lessonCompletionHook->register();

        $quizCompletionHook = new \Zeryon\BridgeLearnDash\Hooks\QuizCompletionHook();
        $quizCompletionHook->register();

        $courseEnrollmentHook = new \Zeryon\BridgeLearnDash\Hooks\CourseEnrollmentHook();
        $courseEnrollmentHook->register();

        $timeTrackingHook = new \Zeryon\BridgeLearnDash\Hooks\TimeTrackingHook();
        $timeTrackingHook->register();
    } catch (Throwable $e) {
        error_log('[ZERYON][BridgeLearnDash] Failed to initialize hooks: ' . $e->getMessage());
    }
}, 20);
