<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Hooks;

use Zeryon\BridgeLearnDash\Events\TrainingQuizCompletedEvent;
use Zeryon\EventStore\EventStore;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\BridgeLearnDash\Mappers\UserMapper;
use Zeryon\BridgeLearnDash\Mappers\CourseEventMapper;
use Zeryon\Gdpr\ConsentTracker;

/**
 * Captures LearnDash quiz completion events
 */
class QuizCompletionHook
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
        add_action('learndash_quiz_completed', [$this, 'handle'], 10, 1);
    }

    /**
     * Handle quiz completion event
     *
     * @param array $data LearnDash quiz completion data containing user, quiz, lesson, course, pass, percentage
     */
    public function handle(array $data): void
    {
        try {
            // Extract data
            $wpUser = $data['user'] ?? null;
            $quiz = $data['quiz'] ?? null;
            $lesson = $data['lesson'] ?? null;
            $course = $data['course'] ?? null;
            $passed = (bool) ($data['pass'] ?? false);
            $percentage = (float) ($data['percentage'] ?? 0.0);

            if (!$wpUser || !$quiz || !$course) {
                error_log('[ZERYON][BridgeLearnDash][QuizCompletion] Missing required data');
                return;
            }

            $wpUserId = (int) $wpUser->ID;

            // Check consent before processing
            if (!ConsentTracker::hasConsent($wpUserId, 'analytics_processing')) {
                error_log(sprintf('[ZERYON][consent] Skipping user %d — no analytics consent', $wpUserId));
                return;
            }
            $quizPostId = (int) $quiz->ID;
            $lessonPostId = $lesson ? (int) $lesson->ID : 0;
            $coursePostId = (int) $course->ID;

            // Get or create ZERYON user
            $zeryonUserId = $this->userMapper->findOrCreateZeryonUser($wpUserId);
            $trainingId = $this->courseEventMapper->mapCourseToTrainingId($coursePostId);

            // Get completion timestamp
            $completedAt = $this->courseEventMapper->getCompletionTimestamp($wpUserId, $quizPostId);

            // Generate idempotency key
            $idempotencyKey = hash('sha256', implode('|', [
                $wpUserId,
                $quizPostId,
                'quiz_completed',
                $completedAt,
            ]));

            // Create and append event
            $event = TrainingQuizCompletedEvent::create(
                $zeryonUserId,
                $trainingId,
                (string) $quizPostId,
                (string) $lessonPostId,
                $percentage,
                $passed,
                $completedAt,
                $idempotencyKey
            );

            $this->eventStore->append($event);

            // Write training event
            $this->trainingEventRepository->insert([
                'user_id'              => $zeryonUserId,
                'training_id'          => $trainingId,
                'event_type'           => 'quiz_completed',
                'event_at'             => $completedAt,
                'idempotency_key'      => $idempotencyKey,
            ]);
        } catch (Throwable $e) {
            error_log('[ZERYON][BridgeLearnDash][QuizCompletion] ' . $e->getMessage());
        }
    }
}
