<?php

declare(strict_types=1);

namespace Zeryon\EventStore\Consumers;

use Zeryon\Core\Contracts\EventInterface;

/**
 * Abstract base class for event consumers
 */
abstract class AbstractConsumer
{
    /**
     * Handle an event
     *
     * @param EventInterface|array<string, mixed> $event The event to handle
     * @throws Exception If handling fails
     */
    abstract public function handle($event): void;

    /**
     * Check if an event has already been processed by this consumer
     *
     * @param string $eventId
     * @param string $consumerClass
     * @return bool
     */
    protected function isAlreadyProcessed(string $eventId, string $consumerClass): bool
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_event_outbox';
        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE event_id = %s AND consumer = %s AND status = 'DONE'",
                $eventId,
                $consumerClass
            )
        );

        return (int) $result > 0;
    }
}
