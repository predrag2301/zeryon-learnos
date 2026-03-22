<?php

declare(strict_types=1);

namespace Zeryon\CohortEngine;

use Zeryon\DataStore\Repositories\CohortRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\AuditLogRepository;

/**
 * Service for building and matching cohorts
 */
class CohortMatcher
{
    private CohortRepository $cohortRepository;
    private TrainingEventRepository $eventRepository;
    private UserRepository $userRepository;
    private AuditLogRepository $auditRepository;
    private const ENROLLMENT_TOLERANCE = 1209600; // 14 days in seconds

    public function __construct()
    {
        $this->cohortRepository = new CohortRepository();
        $this->eventRepository = new TrainingEventRepository();
        $this->userRepository = new UserRepository();
        $this->auditRepository = new AuditLogRepository();
    }

    /**
     * Build a trained cohort from completion events in a time window
     *
     * @param string $trainingId
     * @param int $windowStart Start timestamp
     * @param int $windowEnd End timestamp
     * @return string The cohort ID
     */
    public function buildTrainedCohort(string $trainingId, int $windowStart, int $windowEnd): string
    {
        // Get all completion events in window
        $events = $this->eventRepository->findByTrainingAndEventType(
            $trainingId,
            'completed',
            $windowStart,
            $windowEnd
        );

        // Create or update trained cohort
        $cohort = $this->cohortRepository->findOrCreate($trainingId, 'trained', [
            'enrollment_window_start' => $windowStart,
            'enrollment_window_end'   => $windowEnd,
        ]);

        // Extract unique user IDs and add as members
        $userIds = array_unique(array_map(fn($e) => $e['user_id'], $events));

        foreach ($userIds as $userId) {
            $this->cohortRepository->addMember($cohort, $userId);
        }

        // Update member count
        $this->cohortRepository->updateMemberCount($cohort);

        return $cohort;
    }

    /**
     * Build a control cohort matching trained cohort characteristics
     *
     * @param string $trainingId
     * @param string $trainedCohortId
     * @param int $enrollmentWindowTolerance Tolerance in seconds (default: 14 days)
     * @return string The control cohort ID
     */
    public function buildControlCohort(
        string $trainingId,
        string $trainedCohortId,
        int $enrollmentWindowTolerance = self::ENROLLMENT_TOLERANCE
    ): string {
        // Get trained cohort info
        $trainedCohort = $this->cohortRepository->findById($trainedCohortId);
        if (!$trainedCohort) {
            throw new \RuntimeException('Trained cohort not found: ' . $trainedCohortId);
        }

        // Get trained cohort members
        $trainedMembers = $this->cohortRepository->getMembers($trainedCohortId);
        $trainedUserIds = array_flip($trainedMembers);

        // Get characteristics of trained users
        $trainedUsers = [];
        $departments = [];
        $salaryBands = [];

        foreach ($trainedMembers as $userId) {
            $user = $this->userRepository->findById($userId);
            if ($user) {
                $trainedUsers[$userId] = $user;
                if (!empty($user['department_id'])) {
                    $departments[$user['department_id']] = true;
                }
                if (!empty($user['salary_band'])) {
                    $salaryBands[$user['salary_band']] = true;
                }
            }
        }

        // Find users who enrolled in same training within tolerance window (should not include)
        $enrollmentMin = $trainedCohort['enrollment_window_start'] - $enrollmentWindowTolerance;
        $enrollmentMax = $trainedCohort['enrollment_window_end'] + $enrollmentWindowTolerance;
        $enrollmentEvents = $this->eventRepository->findByTrainingAndEventType(
            $trainingId,
            'enrolled',
            $enrollmentMin,
            $enrollmentMax
        );
        $enrolledUserIds = array_flip(array_unique(array_map(fn($e) => $e['user_id'], $enrollmentEvents)));

        // Build control candidate pool
        $controlCandidates = $this->userRepository->findByCriteria([
            'departments'  => array_keys($departments),
            'salary_bands' => array_keys($salaryBands),
        ]);

        // Filter: exclude trained members and those who enrolled in same training
        $candidates = [];
        foreach ($controlCandidates as $user) {
            if (isset($trainedUserIds[$user['id']])) {
                continue; // Skip trained members
            }
            if (isset($enrolledUserIds[$user['id']])) {
                continue; // Skip users enrolled in same training
            }
            $candidates[] = $user;
        }

        // Check minimum pool size
        if (count($candidates) < 5) {
            $this->auditRepository->log(
                'control_cohort_too_small',
                'cohort',
                $trainingId,
                hash('sha256', $trainingId . 'control'),
                ['candidate_count' => count($candidates)]
            );

            // Create empty control cohort
            return $this->cohortRepository->findOrCreate($trainingId, 'control', [
                'enrollment_window_start' => $trainedCohort['enrollment_window_start'],
                'enrollment_window_end'   => $trainedCohort['enrollment_window_end'],
            ]);
        }

        // Create control cohort and add candidates
        $controlCohort = $this->cohortRepository->findOrCreate($trainingId, 'control', [
            'enrollment_window_start' => $trainedCohort['enrollment_window_start'],
            'enrollment_window_end'   => $trainedCohort['enrollment_window_end'],
        ]);

        foreach ($candidates as $user) {
            $this->cohortRepository->addMember($controlCohort, $user['id']);
        }

        $this->cohortRepository->updateMemberCount($controlCohort);

        return $controlCohort;
    }

    /**
     * Match trained and control cohorts for a training in a period
     *
     * @param string $trainingId
     * @param int $periodStart Start timestamp
     * @param int $periodEnd End timestamp
     * @return CohortPair
     */
    public function matchCohorts(string $trainingId, int $periodStart, int $periodEnd): CohortPair
    {
        $trainedCohortId = $this->buildTrainedCohort($trainingId, $periodStart, $periodEnd);
        $controlCohortId = $this->buildControlCohort($trainingId, $trainedCohortId);

        $pair = new CohortPair();
        $pair->trainingId = $trainingId;
        $pair->trainedCohortId = $trainedCohortId;
        $pair->controlCohortId = $controlCohortId;

        return $pair;
    }
}

/**
 * Data transfer object for cohort pair
 */
class CohortPair
{
    public string $trainingId;
    public string $trainedCohortId;
    public ?string $controlCohortId = null;
}
