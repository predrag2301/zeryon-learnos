<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Hooks;

use Zeryon\EventStore\Events\TrainingEnrolledEvent;
use Zeryon\EventStore\EventStore;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\BridgeLearnDash\Mappers\UserMapper;
use Zeryon\BridgeLearnDash\Mappers\CourseEventMapper;
use Zeryon\Gdpr\ConsentTracker;

/**
 * Captures LearnDash course enrollment events
 */
class CourseEnrollmentHook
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
        add_action('learndash_user_enrolled', [$this, 'handle'], 10, 2);
    }

    /**
     * Handle user enrollment in course
     *
     * @param int $wpUserId WordPress user ID
     * @param int $courseId LearnDash course post ID
     */
    public function handle(int $wpUserId, int $courseId): void
    {
        try {
            // ASSUMPTION: User self-enrolling in a course implies consent to learning analytics processing.
            // Organizations requiring explicit opt-in should implement a consent screen at enrollment.
            // Auto-record consent on first enrollment — only if consent has never been explicitly set.
            // This must run BEFORE the hasConsent() check below, so new users are not silently excluded.
            if (!ConsentTracker::isConsentRecorded($wpUserId, 'analytics_processing')) {
                ConsentTracker::recordConsent($wpUserId, 'analytics_processing', true);
            }

            // Guard: if consent was explicitly revoked (recorded but false), skip processing entirely.
            if (!ConsentTracker::hasConsent($wpUserId, 'analytics_processing')) {
                error_log(sprintf('[ZERYON][consent] Skipping user %d — analytics consent explicitly denied', $wpUserId));
                return;
            }

            // Get or create ZERYON user
            $zeryonUserId = $this->userMapper->findOrCreateZeryonUser($wpUserId);
            $trainingId = $this->courseEventMapper->mapCourseToTrainingId($courseId);

            $enrolledAt = time();

            // Generate idempotency key
            $idempotencyKey = hash('sha256', implode('|', [
                $wpUserId,
                $courseId,
                'enrolled',
                $enrolledAt,
            ]));

            // Create and append event
            $event = TrainingEnrolledEvent::create(
                $zeryonUserId,
                $trainingId,
                'course',
                $enrolledAt,
                $idempotencyKey
            );

            $this->eventStore->append($event);

            // Write training event
            $this->trainingEventRepository->insert([
                'user_id'         => $zeryonUserId,
                'training_id'     => $trainingId,
                'event_type'      => 'enrolled',
                'event_at'        => $enrolledAt,
                'idempotency_key' => $idempotencyKey,
            ]);
        } catch (Throwable $e) {
            error_log('[ZERYON][BridgeLearnDash][CourseEnrollment] ' . $e->getMessage());
        }
    }
}
