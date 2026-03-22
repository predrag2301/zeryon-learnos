<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Hooks;

use Zeryon\BridgeLearnDash\Events\LearningTimeRecordedEvent;
use Zeryon\EventStore\EventStore;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\BridgeLearnDash\Mappers\UserMapper;
use Zeryon\BridgeLearnDash\Mappers\CourseEventMapper;
use Zeryon\Gdpr\ConsentTracker;

/**
 * Captures LearnDash learning time tracking
 */
class TimeTrackingHook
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
        add_action('learndash_update_lesson_progress', [$this, 'handle'], 10, 4);
    }

    /**
     * Handle lesson progress update with time tracking
     *
     * @param int $wpUserId WordPress user ID
     * @param int $lessonId LearnDash lesson post ID
     * @param int $courseId LearnDash course post ID
     * @param array $progressArray Progress data array containing time
     */
    public function handle(int $wpUserId, int $lessonId, int $courseId, array $progressArray): void
    {
        try {
            // Only process if time_spent is recorded and greater than 0
            $timeSpent = (int) ($progressArray['time'] ?? 0);
            if ($timeSpent <= 0) {
                return;
            }

            // Check consent before processing
            if (!ConsentTracker::hasConsent($wpUserId, 'analytics_processing')) {
                error_log(sprintf('[ZERYON][consent] Skipping user %d — no analytics consent', $wpUserId));
                return;
            }

            // Get or create ZERYON user
            $zeryonUserId = $this->userMapper->findOrCreateZeryonUser($wpUserId);
            $trainingId = $this->courseEventMapper->mapCourseToTrainingId($courseId);

            $recordedAt = time();

            // Generate idempotency key
            $idempotencyKey = hash('sha256', implode('|', [
                $wpUserId,
                $lessonId,
                'time_recorded',
                $recordedAt,
            ]));

            // Create and append event
            $event = LearningTimeRecordedEvent::create(
                $zeryonUserId,
                $trainingId,
                (string) $lessonId,
                $timeSpent,
                $recordedAt,
                $idempotencyKey
            );

            $this->eventStore->append($event);

            // Write training event
            $this->trainingEventRepository->insert([
                'user_id'              => $zeryonUserId,
                'training_id'          => $trainingId,
                'event_type'           => 'time_recorded',
                'event_at'             => $recordedAt,
                'time_spent_seconds'   => $timeSpent,
                'idempotency_key'      => $idempotencyKey,
            ]);
        } catch (Throwable $e) {
            error_log('[ZERYON][BridgeLearnDash][TimeTracking] ' . $e->getMessage());
        }
    }
}
