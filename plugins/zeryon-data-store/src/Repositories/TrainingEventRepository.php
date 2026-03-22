<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Training event repository for learning activity facts
 */
class TrainingEventRepository extends AbstractRepository
{
    /**
     * Insert a training event with idempotency
     *
     * @param array<string, mixed> $data Event data
     * @return string The event ID
     */
    public function insert(array $data): string
    {
        $table = $this->getTableName('zeryon_training_events');
        $idempotencyKey = $data['idempotency_key'] ?? '';

        // Check if already exists
        if ($idempotencyKey) {
            $existing = $this->findByIdempotencyKey($idempotencyKey);
            if ($existing) {
                return $existing['id'];
            }
        }

        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['created_at'] = $data['created_at'] ?? $this->now();

        parent::insert('zeryon_training_events', $data);

        return $id;
    }

    /**
     * Find event by idempotency key
     *
     * @param string $key
     * @return array|null
     */
    public function findByIdempotencyKey(string $key): ?array
    {
        $table = $this->getTableName('zeryon_training_events');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE idempotency_key = %s",
            $key
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find all events for a user and training
     *
     * @param string $userId
     * @param string $trainingId
     * @return array<array>
     */
    public function findByUserAndTraining(string $userId, string $trainingId): array
    {
        $table = $this->getTableName('zeryon_training_events');
        $rows = $this->query(
            "SELECT * FROM $table WHERE user_id = %s AND training_id = %s ORDER BY event_at ASC",
            $userId,
            $trainingId
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Find events by training and event type in a time range
     *
     * @param string $trainingId
     * @param string $eventType
     * @param int $fromTs Start timestamp
     * @param int $toTs End timestamp
     * @return array<array>
     */
    public function findByTrainingAndEventType(string $trainingId, string $eventType, int $fromTs, int $toTs): array
    {
        $table = $this->getTableName('zeryon_training_events');
        $rows = $this->query(
            "SELECT * FROM $table WHERE training_id = %s AND event_type = %s AND event_at >= %d AND event_at <= %d ORDER BY event_at ASC",
            $trainingId,
            $eventType,
            $fromTs,
            $toTs
        );

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Get total time spent on training by user
     *
     * @param string $userId
     * @param string $trainingId
     * @return int Total seconds
     */
    public function getTotalTimeSpent(string $userId, string $trainingId): int
    {
        $table = $this->getTableName('zeryon_training_events');
        $result = $this->queryVar(
            "SELECT SUM(time_spent_seconds) FROM $table WHERE user_id = %s AND training_id = %s",
            $userId,
            $trainingId
        );

        return (int) ($result ?? 0);
    }
}
