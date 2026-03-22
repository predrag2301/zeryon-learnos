<?php

declare(strict_types=1);

namespace Zeryon\EventStore;

use Zeryon\Core\Contracts\EventInterface;

/**
 * Event store implementation with outbox pattern
 */
class EventStore
{
    /**
     * Append an event to the event store
     *
     * @param EventInterface $event The event to append
     * @throws Exception If append fails
     */
    public function append(EventInterface $event): void
    {
        global $wpdb;

        try {
            // Start transaction
            $wpdb->query('START TRANSACTION');

            // Write event to events table
            $eventTable = $wpdb->prefix . 'zeryon_events';
            $wpdb->insert($eventTable, [
                'id'              => $event->getEventId(),
                'event_type'      => $event->getEventType(),
                'aggregate_type'  => $event->getAggregateType(),
                'aggregate_id'    => $event->getAggregateId(),
                'payload'         => wp_json_encode($event->getPayload()),
                'schema_version'  => $event->getSchemaVersion(),
                'occurred_at'     => $event->getOccurredAt(),
                'recorded_at'     => time(),
            ]);

            if ($wpdb->last_error) {
                throw new Exception("Failed to insert event: {$wpdb->last_error}");
            }

            // Get registered consumers for this event type
            $consumers = $this->getRegisteredConsumers($event->getEventType());

            // Write outbox entries for each consumer
            $outboxTable = $wpdb->prefix . 'zeryon_event_outbox';
            foreach ($consumers as $consumer) {
                $outboxId = $this->generateUuid();

                $wpdb->insert($outboxTable, [
                    'id'           => $outboxId,
                    'event_id'     => $event->getEventId(),
                    'consumer'     => $consumer,
                    'status'       => 'PENDING',
                    'attempts'     => 0,
                    'scheduled_at' => time(),
                ]);

                if ($wpdb->last_error) {
                    throw new Exception("Failed to insert outbox entry: {$wpdb->last_error}");
                }
            }

            // Commit transaction
            $wpdb->query('COMMIT');

        } catch (Exception $e) {
            // Rollback on error
            $wpdb->query('ROLLBACK');
            throw $e;
        }
    }

    /**
     * Get registered consumers for an event type
     *
     * @param string $eventType
     * @return array<string> Consumer class names
     */
    private function getRegisteredConsumers(string $eventType): array
    {
        /**
         * Filter: zeryon_event_consumers
         *
         * Allow plugins to register event consumers.
         * Format: array of consumer class names
         */
        $consumersByType = apply_filters('zeryon_event_consumers', []);

        return $consumersByType[$eventType] ?? [];
    }

    /**
     * Generate a UUID v4
     *
     * @return string
     */
    private function generateUuid(): string
    {
        if (function_exists('wp_generate_uuid4')) {
            return wp_generate_uuid4();
        }

        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }
}
