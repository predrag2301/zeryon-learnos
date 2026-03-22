<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\CohortRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;
use Zeryon\DataStore\Repositories\UserRepository;

/**
 * Calculates training costs (time + content)
 */
class CostCalculator
{
    private CohortRepository $cohortRepository;
    private TrainingEventRepository $eventRepository;
    private UserRepository $userRepository;

    public function __construct()
    {
        $this->cohortRepository = new CohortRepository();
        $this->eventRepository = new TrainingEventRepository();
        $this->userRepository = new UserRepository();
    }

    /**
     * Compute total cost for a training cohort
     *
     * @param string $trainingId
     * @param string $cohortId
     * @param array<string, mixed> $costModel Cost model configuration
     * @return array<string, mixed> Cost result with total_cost and components
     */
    public function compute(string $trainingId, string $cohortId, array $costModel): array
    {
        $result = [
            'total_cost' => 0.0,
            'components' => [],
            'training_time_cost' => 0.0,
            'content_production_cost' => 0.0,
        ];

        // Get cohort members
        $members = $this->cohortRepository->getMembers($cohortId);

        // Calculate per-user time cost
        $timeComponents = [];
        foreach ($members as $userId) {
            $totalSeconds = $this->eventRepository->getTotalTimeSpent($userId, $trainingId);
            $hours = $totalSeconds / 3600.0;

            $user = $this->userRepository->findById($userId);
            $hourlyRate = $this->getHourlyRate($user, $costModel);
            $userCost = $hours * $hourlyRate;

            $timeComponents[] = [
                'user_id'        => $userId,
                'component_type' => 'training_time',
                'amount_eur'     => $userCost,
                'description'    => sprintf('%.2f hours × €%.2f/hr', $hours, $hourlyRate),
            ];

            $result['training_time_cost'] += $userCost;
        }

        $result['components'] = array_merge($result['components'], $timeComponents);

        // Get content production cost
        $contentCost = $this->getContentProductionCost($trainingId, $costModel);
        $result['content_production_cost'] = $contentCost;

        if ($contentCost > 0.0) {
            $result['components'][] = [
                'user_id'        => null,
                'component_type' => 'content_production',
                'amount_eur'     => $contentCost,
                'description'    => 'Content production cost',
            ];
        }

        $result['total_cost'] = $result['training_time_cost'] + $result['content_production_cost'];

        return $result;
    }

    /**
     * Get hourly rate for a user based on salary band
     *
     * @param array<string, mixed>|null $user User data
     * @param array<string, mixed> $costModel Cost model
     * @return float Hourly rate in EUR
     */
    private function getHourlyRate(?array $user, array $costModel): float
    {
        if ($user && !empty($user['salary_band'])) {
            $rateByBand = $costModel['hourly_rate_by_salary_band'] ?? [];
            if (isset($rateByBand[$user['salary_band']])) {
                return (float) $rateByBand[$user['salary_band']];
            }
        }

        return (float) ($costModel['hourly_rate_default'] ?? 50.0);
    }

    /**
     * Get content production cost for a training
     *
     * @param string $trainingId
     * @param array<string, mixed> $costModel Cost model
     * @return float Content cost in EUR
     */
    public function getContentProductionCost(string $trainingId, array $costModel): float
    {
        // Check for training-specific override
        $override = get_option('zeryon_content_cost_' . $trainingId);
        if ($override !== false) {
            return (float) $override;
        }

        // Use default from cost model
        return (float) ($costModel['content_production_cost'] ?? 0.0);
    }
}
