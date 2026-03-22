<?php

declare(strict_types=1);

namespace Zeryon\JobRunner;

/**
 * Schedules recurring and one-time jobs
 */
class JobScheduler
{
    /**
     * Schedule a recurring job
     *
     * @param string $wpCronHook WP-Cron hook name
     * @param string $frequency Cron frequency (e.g., 'daily', 'hourly')
     * @param int $timestamp Start timestamp (0 = use default)
     */
    public function schedule(string $wpCronHook, string $frequency, int $timestamp = 0): void
    {
        // Check if already scheduled
        if (wp_next_scheduled($wpCronHook)) {
            return;
        }

        $time = $timestamp ?: time();
        wp_schedule_event($time, $frequency, $wpCronHook);
    }

    /**
     * Schedule a one-time job
     *
     * @param string $wpCronHook WP-Cron hook name
     * @param int $timestamp When to run
     * @param array<string, mixed> $args Hook arguments
     */
    public function scheduleSingle(string $wpCronHook, int $timestamp, array $args = []): void
    {
        if (!wp_next_scheduled($wpCronHook, $args)) {
            wp_schedule_single_event($timestamp, $wpCronHook, $args);
        }
    }

    /**
     * Register custom cron schedules
     *
     * @param array<string, array> $schedules WP-Cron schedules
     * @return array<string, array>
     */
    public static function registerIntervals(array $schedules): array
    {
        $schedules['zeryon_every_minute'] = [
            'interval' => 60,
            'display'  => 'Every Minute (ZERYON)',
        ];

        $schedules['zeryon_hourly'] = [
            'interval' => 3600,
            'display'  => 'Hourly (ZERYON)',
        ];

        return $schedules;
    }

    /**
     * Register all recurring ZERYON jobs
     */
    public function registerRecurringJobs(): void
    {
        // Daily ingestion at 01:00 UTC
        $this->scheduleAtTime('zeryon_ingestion_daily', 'daily', 1, 0);

        // Daily cohort rebuild at 02:00 UTC
        $this->scheduleAtTime('zeryon_cohort_rebuild_daily', 'daily', 2, 0);

        // Weekly retention at Sunday 03:00 UTC
        $this->scheduleWeekly('zeryon_retention_weekly', 0, 3, 0);

        // Process outbox every minute
        $this->schedule('zeryon_process_outbox', 'zeryon_every_minute');
    }

    /**
     * Schedule an event at a specific UTC time each day
     *
     * @param string $wpCronHook WP-Cron hook name
     * @param string $frequency Frequency (e.g., 'daily')
     * @param int $hour UTC hour (0-23)
     * @param int $minute UTC minute (0-59)
     */
    private function scheduleAtTime(string $wpCronHook, string $frequency, int $hour, int $minute): void
    {
        if (wp_next_scheduled($wpCronHook)) {
            return;
        }

        // Calculate next occurrence at the specified UTC time
        $nowUtc = gmdate('Y-m-d H:i:s');
        $now = time();

        // Next occurrence time
        $nextTime = strtotime(gmdate('Y-m-d', $now) . ' ' . sprintf('%02d:%02d:00', $hour, $minute));

        if ($nextTime <= $now) {
            $nextTime = strtotime(gmdate('Y-m-d', $now) . ' ' . sprintf('%02d:%02d:00', $hour, $minute)) + 86400;
        }

        wp_schedule_event($nextTime, $frequency, $wpCronHook);
    }

    /**
     * Schedule an event at a specific UTC time on a specific day of week
     *
     * @param string $wpCronHook WP-Cron hook name
     * @param int $dayOfWeek Day of week (0 = Sunday, 6 = Saturday)
     * @param int $hour UTC hour (0-23)
     * @param int $minute UTC minute (0-59)
     */
    private function scheduleWeekly(string $wpCronHook, int $dayOfWeek, int $hour, int $minute): void
    {
        if (wp_next_scheduled($wpCronHook)) {
            return;
        }

        // Calculate next occurrence at the specified day/time
        $now = time();
        $dayName = [
            'Sunday', 'Monday', 'Tuesday', 'Wednesday',
            'Thursday', 'Friday', 'Saturday'
        ][$dayOfWeek];

        $nextTime = strtotime(
            'next ' . $dayName . ' ' . sprintf('%02d:%02d:00 UTC', $hour, $minute),
            $now
        );

        wp_schedule_event($nextTime, 'weekly', $wpCronHook);
    }
}
