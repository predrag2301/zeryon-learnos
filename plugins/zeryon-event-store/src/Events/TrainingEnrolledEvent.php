<?php

declare(strict_types=1);

namespace Zeryon\EventStore\Events;

use Zeryon\EventStore\BaseEvent;
use Zeryon\EventStore\EventTypes;

/**
 * Event fired when user enrolls in training
 */
class TrainingEnrolledEvent extends BaseEvent
{
    /**
     * Create a TrainingEnrolledEvent
     *
     * @param string $userId ZERYON user ID
     * @param string $trainingId Training ID
     * @param string $trainingType 'course', 'learning_path', or 'group'
     * @param int $enrolledAt UNIX timestamp when enrolled
     * @param string $idempotencyKey Idempotency key for deduplication
     * @return self
     */
    public static function create(
        string $userId,
        string $trainingId,
        string $trainingType,
        int $enrolledAt,
        string $idempotencyKey
    ): self {
        return new self(
            EventTypes::TRAINING_ENROLLED,
            'training',
            "{$trainingId}_{$userId}",
            [
                'user_id'         => $userId,
                'training_id'     => $trainingId,
                'training_type'   => $trainingType,
                'idempotency_key' => $idempotencyKey,
            ],
            $enrolledAt
        );
    }
}
