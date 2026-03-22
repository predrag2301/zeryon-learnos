<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\CohortRepository;
use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\KpiEngine\KpiDeltaCalculator;

/**
 * Calculates training benefits from KPI changes
 */
class BenefitCalculator
{
    private CohortRepository $cohortRepository;
    private KpiDefinitionRepository $kpiRepository;
    private KpiDeltaCalculator $deltaCalculator;
    private AttributionEngine $attributionEngine;

    public function __construct()
    {
        $this->cohortRepository = new CohortRepository();
        $this->kpiRepository = new KpiDefinitionRepository();
        $this->deltaCalculator = new KpiDeltaCalculator();
        $this->attributionEngine = new AttributionEngine();
    }

    /**
     * Compute total benefit for a training cohort
     *
     * @param string $trainingId
     * @param string $cohortId
     * @param array<array<string, mixed>> $kpiMappings KPI mappings for training
     * @return array<string, mixed> Benefit result with total_benefit and components
     */
    public function compute(string $trainingId, string $cohortId, array $kpiMappings): array
    {
        $result = [
            'total_benefit' => 0.0,
            'components' => [],
            'included_users' => 0,
            'excluded_users' => 0,
            'exclusion_log' => [],
        ];

        $members = $this->cohortRepository->getMembers($cohortId);

        foreach ($members as $userId) {
            $userBenefit = $this->computeUserBenefit($userId, $trainingId, $kpiMappings);

            if ($userBenefit >= 0.0 || $userBenefit < 0.0) { // Valid number
                $result['total_benefit'] += $userBenefit;
                $result['included_users']++;

                // Log components for this user
                foreach ($kpiMappings as $mapping) {
                    $kpiId = $mapping['kpi_id'];
                    $delta = $this->deltaCalculator->compute($userId, $kpiId, $trainingId);

                    if ($delta) {
                        $kpiDef = $this->kpiRepository->findById($kpiId);
                        $benefit = $this->attributionEngine->computeBenefit(
                            $delta->deltaRaw,
                            $mapping,
                            $kpiDef
                        );

                        $result['components'][] = [
                            'user_id'             => $userId,
                            'kpi_id'              => $kpiId,
                            'kpi_delta_raw'      => $delta->deltaRaw,
                            'attribution_weight' => $mapping['weight'],
                            'monetization_factor' => $kpiDef['monetization_factor'] ?? 0.0,
                            'benefit_eur'        => $benefit,
                        ];
                    } else {
                        $result['excluded_users']++;
                        $result['exclusion_log'][] = [
                            'user_id' => $userId,
                            'kpi_id'  => $kpiId,
                            'reason'  => 'missing_snapshot',
                        ];
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Compute total benefit for a user across all KPI mappings
     *
     * @param string $userId
     * @param string $trainingId
     * @param array<array<string, mixed>> $kpiMappings
     * @return float User's total benefit in EUR
     */
    public function computeUserBenefit(string $userId, string $trainingId, array $kpiMappings): float
    {
        $userBenefit = 0.0;

        foreach ($kpiMappings as $mapping) {
            $kpiId = $mapping['kpi_id'];
            $delta = $this->deltaCalculator->compute($userId, $kpiId, $trainingId);

            if ($delta) {
                $kpiDef = $this->kpiRepository->findById($kpiId);
                $benefit = $this->attributionEngine->computeBenefit($delta->deltaRaw, $mapping, $kpiDef);
                $userBenefit += $benefit;
            }
        }

        return $userBenefit;
    }
}
