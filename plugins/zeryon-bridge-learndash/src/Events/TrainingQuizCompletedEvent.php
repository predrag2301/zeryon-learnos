<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Events;

use Zeryon\EventStore\BaseEvent;

/**
 * Event fired when a quiz within training is completed
 */
class TrainingQuizCompletedEvent extends BaseEvent
{
    /**
     * Create a TrainingQuizCompletedEvent
     *
     * @param string $userId ZERYON user ID
     * @param string $trainingId Course ID
     * @param string $quizId Quiz post ID
     * @param string $lessonId Lesson post ID (optional)
     * @param float $quizScore Quiz score as percentage (0-100)
     * @param bool $passed Whether quiz was passed
     * @param int $completedAt UNIX timestamp when quiz was completed
     * @param string $idempotencyKey Idempotency key for deduplication
     * @return self
     */
    public static function create(
        string $userId,
        string $trainingId,
        string $quizId,
        string $lessonId,
        float $quizScore,
        bool $passed,
        int $completedAt,
        string $idempotencyKey
    ): self {
        return new self(
            'training.quiz_completed',
            'training',
            "{$trainingId}_{$userId}_{$quizId}",
            [
                'user_id'           => $userId,
                'training_id'       => $trainingId,
                'quiz_id'           => $quizId,
                'lesson_id'         => $lessonId,
                'quiz_score'        => $quizScore,
                'passed'            => $passed,
                'idempotency_key'   => $idempotencyKey,
            ],
            $completedAt
        );
    }
}
