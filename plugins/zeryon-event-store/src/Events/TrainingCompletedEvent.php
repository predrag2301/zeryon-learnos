<?php

declare(strict_types=1);

namespace Zeryon\EventStore\Events;

use Zeryon\EventStore\BaseEvent;
use Zeryon\EventStore\EventTypes;

/**
 * Event fired when training is completed
 */
class TrainingCompletedEvent extends BaseEvent
{
    /**
     * Create a TrainingCompletedEvent
     *
     * @param string $userId ZERYON user ID
     * @param string $trainingId Training ID
     * @param string $trainingType 'course', 'learning_path', or 'group'
     * @param int $completedAt UNIX timestamp when training was completed
     * @param int $timeSpentSeconds Total time spent in seconds
     * @param string $idempotencyKey Idempotency key for deduplication
     * @return self
     */
    public static function create(
        string $userId,
        string $trainingId,
        string $trainingType,
        int $completedAt,
        int $timeSpentSeconds,
        string $idempotencyKey
    ): self {
        return new self(
            EventTypes::TRAINING_COMPLETED,
            'training',
            "{$trainingId}_{$userId}",
            [
                'user_id'             => $userId,
                'training_id'         => $trainingId,
                'training_type'       => $trainingType,
                'time_spent_seconds'  => $timeSpentSeconds,
                'idempotency_key'     => $idempotencyKey,
            ],
            $completedAt
        );
    }
}
