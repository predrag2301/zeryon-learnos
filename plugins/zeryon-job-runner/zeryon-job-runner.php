<?php
/**
 * Plugin Name: ZERYON Job Runner
 * Plugin URI: https://zeryon.local
 * Description: Background job state machine and scheduler.
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Text Domain: zeryon-job-runner
 * Domain Path: /languages
 */

declare(strict_types=1);

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_JOB_RUNNER_FILE', __FILE__);
define('ZERYON_JOB_RUNNER_DIR', dirname(__FILE__));
define('ZERYON_JOB_RUNNER_VERSION', '1.0.0');

// Register PSR-4 autoloader for Zeryon\JobRunner
spl_autoload_register(static function (string $class): void {
    if (strpos($class, 'Zeryon\\JobRunner\\') === 0) {
        $path = str_replace('\\', '/', substr($class, strlen('Zeryon\\JobRunner\\')));
        $file = ZERYON_JOB_RUNNER_DIR . '/src/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Activation hook
register_activation_hook(__FILE__, static function (): void {
    do_action('zeryon_job_runner_activated');
});

// Hook into zeryon_loaded to wire job runner infrastructure
add_action('zeryon_loaded', static function (): void {
    try {
        $container = $GLOBALS['zeryon_container'] ?? null;
        if (!$container) {
            throw new \RuntimeException('ZERYON container not initialized');
        }

        // Initialize job registry
        $registry = new \Zeryon\JobRunner\Registry\JobRegistry();
        $container->singleton(\Zeryon\JobRunner\Registry\JobRegistry::class, static fn() => $registry);

        // Register job handlers
        $registry->register('kpi_snapshot', \Zeryon\JobRunner\Jobs\KpiSnapshotJob::class);
        $registry->register('roi_computation', \Zeryon\JobRunner\Jobs\RoiComputationJob::class);
        $registry->register('cohort_rebuild', \Zeryon\JobRunner\Jobs\CohortRebuildJob::class);
        $registry->register('external_ingestion', \Zeryon\JobRunner\Jobs\ExternalIngestionJob::class);
        $registry->register('read_model_refresh', \Zeryon\JobRunner\Jobs\ReadModelRefreshJob::class);

        // Register WP-Cron intervals
        add_filter('cron_schedules', [\Zeryon\JobRunner\JobScheduler::class, 'registerIntervals']);

        // Schedule recurring jobs
        $scheduler = new \Zeryon\JobRunner\JobScheduler();
        $scheduler->registerRecurringJobs();

        // Wire up WP-Cron execution hooks
        foreach (['kpi_snapshot', 'roi_computation', 'cohort_rebuild', 'external_ingestion', 'read_model_refresh'] as $jobType) {
            add_action('zeryon_run_job_' . $jobType, static function (array $payload) use ($jobType): void {
                try {
                    $executor = new \Zeryon\JobRunner\JobExecutor();
                    $executor->run($jobType, $payload);
                } catch (Throwable $e) {
                    error_log('[ZERYON][JobRunner] Error executing job ' . $jobType . ': ' . $e->getMessage());
                }
            });
        }

        // Register outbox processing hook
        add_action('zeryon_process_outbox', static function (): void {
            // This will be called by the outbox processor from zeryon-event-store
        });
    } catch (Throwable $e) {
        error_log('[ZERYON][JobRunner] Initialization error: ' . $e->getMessage());
    }
}, 25);
