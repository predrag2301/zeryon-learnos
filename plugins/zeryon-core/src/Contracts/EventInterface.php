<?php

declare(strict_types=1);

namespace Zeryon\Core\Contracts;

/**
 * Event interface - all domain events must implement this
 */
interface EventInterface
{
    /**
     * Get the unique event ID
     *
     * @return string UUID v4
     */
    public function getEventId(): string;

    /**
     * Get the event type
     *
     * @return string Event type identifier (e.g., "training.completed")
     */
    public function getEventType(): string;

    /**
     * Get the aggregate type
     *
     * @return string Aggregate type (e.g., "training", "user", "kpi")
     */
    public function getAggregateType(): string;

    /**
     * Get the aggregate ID
     *
     * @return string The aggregate identifier
     */
    public function getAggregateId(): string;

    /**
     * Get the event payload
     *
     * @return array<string, mixed> Event data
     */
    public function getPayload(): array;

    /**
     * Get the schema version
     *
     * @return int Schema version for this event
     */
    public function getSchemaVersion(): int;

    /**
     * Get when the event occurred
     *
     * @return int UNIX timestamp
     */
    public function getOccurredAt(): int;
}
