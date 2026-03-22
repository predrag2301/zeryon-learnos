<?php

declare(strict_types=1);

namespace Zeryon\EventStore;

use Zeryon\Core\Contracts\EventInterface;

/**
 * Base event class implementing EventInterface
 */
abstract class BaseEvent implements EventInterface
{
    private string $eventId;
    private string $eventType;
    private string $aggregateType;
    private string $aggregateId;
    private array $payload;
    private int $schemaVersion;
    private int $occurredAt;

    /**
     * Constructor for base event
     *
     * @param string $eventType Event type identifier
     * @param string $aggregateType Aggregate type
     * @param string $aggregateId Aggregate ID
     * @param array<string, mixed> $payload Event payload
     * @param int $occurredAt UNIX timestamp (0 = now)
     */
    protected function __construct(
        string $eventType,
        string $aggregateType,
        string $aggregateId,
        array $payload,
        int $occurredAt = 0
    ) {
        $this->eventId = $this->generateUuid();
        $this->eventType = $eventType;
        $this->aggregateType = $aggregateType;
        $this->aggregateId = $aggregateId;
        $this->payload = $payload;
        $this->schemaVersion = 1;
        $this->occurredAt = $occurredAt ?: time();
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getAggregateType(): string
    {
        return $this->aggregateType;
    }

    public function getAggregateId(): string
    {
        return $this->aggregateId;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getSchemaVersion(): int
    {
        return $this->schemaVersion;
    }

    public function getOccurredAt(): int
    {
        return $this->occurredAt;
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
