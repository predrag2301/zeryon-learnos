<?php

declare(strict_types=1);

namespace Zeryon\EventStore;

/**
 * Outbox processor for reliable event delivery
 */
class OutboxProcessor
{
    private const MAX_ATTEMPTS = 3;
    private const BATCH_SIZE = 10;

    /**
     * Process pending outbox entries
     *
     * @throws Exception If processing fails
     */
    public function process(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_event_outbox';

        // Get pending entries (limit batch size)
        $outboxEntries = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE status = 'PENDING' AND scheduled_at <= %d ORDER BY scheduled_at ASC LIMIT %d",
                time(),
                self::BATCH_SIZE
            )
        );

        if (!$outboxEntries) {
            return;
        }

        foreach ($outboxEntries as $entry) {
            try {
                // Mark as processing
                $wpdb->update($table, ['status' => 'PROCESSING'], ['id' => $entry->id]);

                // Get the event
                $eventTable = $wpdb->prefix . 'zeryon_events';
                $event = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT * FROM $eventTable WHERE id = %s",
                        $entry->event_id
                    ),
                    ARRAY_A
                );

                if (!$event) {
                    throw new Exception("Event not found: {$entry->event_id}");
                }

                // Instantiate and call consumer
                $this->callConsumer($entry->consumer, $event);

                // Mark as done
                $wpdb->update(
                    $table,
                    [
                        'status'       => 'DONE',
                        'processed_at' => time(),
                    ],
                    ['id' => $entry->id]
                );

            } catch (Exception $e) {
                // Handle error
                $attempts = (int) $entry->attempts + 1;

                if ($attempts >= self::MAX_ATTEMPTS) {
                    // Mark as failed
                    $wpdb->update(
                        $table,
                        [
                            'status'      => 'FAILED',
                            'last_error'  => $e->getMessage(),
                            'attempts'    => $attempts,
                            'processed_at' => time(),
                        ],
                        ['id' => $entry->id]
                    );

                    error_log(sprintf(
                        'ZERYON Outbox entry failed after %d attempts: %s',
                        $attempts,
                        $e->getMessage()
                    ));
                } else {
                    // Reset to pending for retry
                    $wpdb->update(
                        $table,
                        [
                            'status'      => 'PENDING',
                            'attempts'    => $attempts,
                            'last_error'  => $e->getMessage(),
                            'scheduled_at' => time() + (60 * $attempts), // Backoff
                        ],
                        ['id' => $entry->id]
                    );
                }
            }
        }
    }

    /**
     * Call a consumer to handle an event
     *
     * @param string $consumerClass Consumer class name
     * @param array<string, mixed> $event Event data
     * @throws Exception
     */
    private function callConsumer(string $consumerClass, array $event): void
    {
        if (!class_exists($consumerClass)) {
            throw new Exception("Consumer class not found: $consumerClass");
        }

        $consumer = new $consumerClass();

        if (!method_exists($consumer, 'handle')) {
            throw new Exception("Consumer does not have handle method: $consumerClass");
        }

        // Reconstruct the event for the consumer
        $eventData = json_decode($event['payload'], true) ?: [];
        $consumer->handle([
            'id'              => $event['id'],
            'event_type'      => $event['event_type'],
            'aggregate_type'  => $event['aggregate_type'],
            'aggregate_id'    => $event['aggregate_id'],
            'payload'         => $eventData,
            'schema_version'  => $event['schema_version'],
            'occurred_at'     => $event['occurred_at'],
            'recorded_at'     => $event['recorded_at'],
        ]);
    }

    /**
     * Register custom WordPress cron interval
     *
     * @param array<string, array> $schedules Existing schedules
     * @return array<string, array> Updated schedules
     */
    public static function registerCronInterval(array $schedules): array
    {
        $schedules['zeryon_every_minute'] = [
            'interval' => 60,
            'display' => 'Every Minute (ZERYON)',
        ];

        return $schedules;
    }
}
