<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Events;

use Zeryon\EventStore\BaseEvent;

/**
 * Event fired when learning time is recorded
 */
class LearningTimeRecordedEvent extends BaseEvent
{
    /**
     * Create a LearningTimeRecordedEvent
     *
     * @param string $userId ZERYON user ID
     * @param string $trainingId Course ID
     * @param string $lessonId Lesson post ID
     * @param int $timeSpentSeconds Time spent in seconds
     * @param int $recordedAt UNIX timestamp when time was recorded
     * @param string $idempotencyKey Idempotency key for deduplication
     * @return self
     */
    public static function create(
        string $userId,
        string $trainingId,
        string $lessonId,
        int $timeSpentSeconds,
        int $recordedAt,
        string $idempotencyKey
    ): self {
        return new self(
            'training.time_recorded',
            'training',
            "{$trainingId}_{$userId}_{$lessonId}",
            [
                'user_id'           => $userId,
                'training_id'       => $trainingId,
                'lesson_id'         => $lessonId,
                'time_spent_seconds' => $timeSpentSeconds,
                'idempotency_key'   => $idempotencyKey,
            ],
            $recordedAt
        );
    }
}
