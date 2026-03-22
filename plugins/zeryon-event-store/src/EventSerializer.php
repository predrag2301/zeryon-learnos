<?php

declare(strict_types=1);

namespace Zeryon\EventStore;

use Zeryon\Core\Contracts\EventInterface;

/**
 * Event serialization and deserialization
 */
class EventSerializer
{
    /**
     * Serialize an event to JSON
     *
     * @param EventInterface $event
     * @return string JSON string
     */
    public static function serialize(EventInterface $event): string
    {
        $data = [
            'id'              => $event->getEventId(),
            'event_type'      => $event->getEventType(),
            'aggregate_type'  => $event->getAggregateType(),
            'aggregate_id'    => $event->getAggregateId(),
            'payload'         => $event->getPayload(),
            'schema_version'  => $event->getSchemaVersion(),
            'occurred_at'     => $event->getOccurredAt(),
        ];

        return wp_json_encode($data);
    }

    /**
     * Deserialize an event from JSON
     *
     * @param string $json JSON string
     * @return BaseEvent Reconstructed event
     * @throws Exception If deserialization fails
     */
    public static function deserialize(string $json): BaseEvent
    {
        $data = json_decode($json, true);

        if (!$data || !is_array($data)) {
            throw new Exception('Invalid event JSON');
        }

        return new class(
            $data['event_type'] ?? '',
            $data['aggregate_type'] ?? '',
            $data['aggregate_id'] ?? '',
            $data['payload'] ?? [],
            $data['occurred_at'] ?? 0
        ) extends BaseEvent {
            // Anonymous event class for deserialization
        };
    }
}
