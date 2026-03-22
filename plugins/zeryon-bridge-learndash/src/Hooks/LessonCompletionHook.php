<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Hooks;

use Zeryon\EventStore\Events\TrainingCompletedEvent;
use Zeryon\EventStore\EventStore;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\BridgeLearnDash\Mappers\UserMapper;
use Zeryon\BridgeLearnDash\Mappers\CourseEventMapper;
use Zeryon\Gdpr\ConsentTracker;

/**
 * Captures LearnDash lesson completion events
 */
class LessonCompletionHook
{
    private UserRepository $userRepository;
    private TrainingEventRepository $trainingEventRepository;
    private EventStore $eventStore;
    private UserMapper $userMapper;
    private CourseEventMapper $courseEventMapper;

    public function __construct()
    {
        $container = $GLOBALS['zeryon_container'] ?? null;
        if (!$container) {
            throw new \RuntimeException('ZERYON container not initialized');
        }

        $this->userRepository = $container->get(UserRepository::class);
        $this->trainingEventRepository = $container->get(TrainingEventRepository::class);
        $this->eventStore = $container->get(EventStore::class);
        $this->userMapper = new UserMapper($this->userRepository);
        $this->courseEventMapper = new CourseEventMapper();
    }

    /**
     * Register the hook listener
     */
    public function register(): void
    {
        add_action('learndash_lesson_completed', [$this, 'handle'], 10, 1);
    }

    /**
     * Handle lesson completion event
     *
     * @param array $data LearnDash completion data
     */
    public function handle(array $data): void
    {
        try {
            // Extract data
            $wpUser = $data['user'] ?? null;
            $lesson = $data['lesson'] ?? null;
            $course = $data['course'] ?? null;

            if (!$wpUser || !$lesson || !$course) {
                error_log('[ZERYON][BridgeLearnDash][LessonCompletion] Missing user, lesson, or course data');
                return;
            }

            $wpUserId = (int) $wpUser->ID;

            // Check consent before processing
            if (!ConsentTracker::hasConsent($wpUserId, 'analytics_processing')) {
                error_log(sprintf('[ZERYON][consent] Skipping user %d — no analytics consent', $wpUserId));
                return;
            }
            $lessonPostId = (int) $lesson->ID;
            $coursePostId = (int) $course->ID;

            // Get or create ZERYON user
            $zeryonUserId = $this->userMapper->findOrCreateZeryonUser($wpUserId);
            $trainingId = $this->courseEventMapper->mapCourseToTrainingId($coursePostId);

            // Get completion timestamp
            $completedAt = $this->courseEventMapper->getCompletionTimestamp($wpUserId, $lessonPostId);

            // Compute time spent
            $timeSpentSeconds = $this->trainingEventRepository->getTotalTimeSpent($zeryonUserId, $trainingId);

            // Generate idempotency key
            $idempotencyKey = hash('sha256', implode('|', [
                $wpUserId,
                $lessonPostId,
                'completed',
                $completedAt,
            ]));

            // Create and append event
            $event = TrainingCompletedEvent::create(
                $zeryonUserId,
                $trainingId,
                'lesson',
                $completedAt,
                $timeSpentSeconds,
                $idempotencyKey
            );

            $this->eventStore->append($event);

            // Write training event
            $this->trainingEventRepository->insert([
                'user_id'              => $zeryonUserId,
                'training_id'          => $trainingId,
                'event_type'           => 'completed',
                'event_at'             => $completedAt,
                'time_spent_seconds'   => $timeSpentSeconds,
                'idempotency_key'      => $idempotencyKey,
            ]);
        } catch (Throwable $e) {
            error_log('[ZERYON][BridgeLearnDash][LessonCompletion] ' . $e->getMessage());
        }
    }
}
