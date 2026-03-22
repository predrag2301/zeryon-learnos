<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\RoiResultRepository;
use Zeryon\DataStore\Repositories\CohortRepository;
use Zeryon\DataStore\Repositories\KpiMappingRepository;
use Zeryon\DataStore\Repositories\CostModelRepository;
use Zeryon\DataStore\Repositories\AuditLogRepository;
use Zeryon\RoiEngine\Exceptions\RoiComputationException;

/**
 * Main orchestrator for ROI calculation
 */
class RoiCalculationService
{
    private RoiResultRepository $resultRepository;
    private CohortRepository $cohortRepository;
    private KpiMappingRepository $mappingRepository;
    private CostModelRepository $costModelRepository;
    private AuditLogRepository $auditRepository;
    private CostCalculator $costCalculator;
    private BenefitCalculator $benefitCalculator;
    private RecommendationEvaluator $recommendationEvaluator;
    private ReadModelBuilder $readModelBuilder;

    public function __construct()
    {
        $this->resultRepository = new RoiResultRepository();
        $this->cohortRepository = new CohortRepository();
        $this->mappingRepository = new KpiMappingRepository();
        $this->costModelRepository = new CostModelRepository();
        $this->auditRepository = new AuditLogRepository();
        $this->costCalculator = new CostCalculator();
        $this->benefitCalculator = new BenefitCalculator();
        $this->recommendationEvaluator = new RecommendationEvaluator();
        $this->readModelBuilder = new ReadModelBuilder();
    }

    /**
     * Compute ROI for a training/cohort in a period
     *
     * @param string $trainingId
     * @param string $cohortId
     * @param int $periodStart Start timestamp
     * @param int $periodEnd End timestamp
     * @return array<string, mixed> ROI result
     * @throws RoiComputationException
     */
    public function compute(string $trainingId, string $cohortId, int $periodStart, int $periodEnd): array
    {
        // Build idempotency key
        $idempotencyKey = hash('sha256', implode('|', [$trainingId, $cohortId, $periodStart, $periodEnd]));

        // Check if already computed
        $existing = $this->resultRepository->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            return $existing;
        }

        try {
            // Load cohort
            $cohort = $this->cohortRepository->findById($cohortId);
            if (!$cohort) {
                throw new RoiComputationException('Cohort not found: ' . $cohortId);
            }

            $cohortMembers = $this->cohortRepository->getMembers($cohortId);

            // Load KPI mappings
            $kpiMappings = $this->mappingRepository->findByTraining($trainingId);

            // Load cost model
            $costModel = $this->costModelRepository->findByTraining($trainingId);
            if (!$costModel) {
                $costModel = $this->costModelRepository->getDefault();
            }

            // Compute costs
            $costResult = $this->costCalculator->compute($trainingId, $cohortId, $costModel);

            // Compute benefits
            $benefitResult = $this->benefitCalculator->compute($trainingId, $cohortId, $kpiMappings);

            // Calculate ROI percentage
            if ($costResult['total_cost'] == 0.0) {
                $roiPercentage = 0.0;
                $this->auditRepository->log(
                    'roi_zero_cost',
                    'roi_result',
                    $trainingId,
                    hash('sha256', $trainingId . 'zero_cost'),
                    ['warning' => 'total_cost is zero']
                );
            } else {
                $roiPercentage = (($benefitResult['total_benefit'] - $costResult['total_cost']) / $costResult['total_cost']) * 100.0;
            }

            // Store ROI result
            $roiResultId = $this->resultRepository->insert([
                'idempotency_key'  => $idempotencyKey,
                'training_id'      => $trainingId,
                'cohort_id'        => $cohortId,
                'period_start'     => $periodStart,
                'period_end'       => $periodEnd,
                'total_cost_eur'   => round($costResult['total_cost'], 2),
                'total_benefit_eur' => round($benefitResult['total_benefit'], 2),
                'roi_percentage'   => round($roiPercentage, 2),
                'included_users'   => count($cohortMembers),
            ]);

            // Store cost components
            foreach ($costResult['components'] ?? [] as $component) {
                $this->resultRepository->insertCostComponent([
                    'roi_result_id' => $roiResultId,
                    'user_id'       => $component['user_id'] ?? null,
                    'component_type' => $component['component_type'],
                    'amount_eur'    => round($component['amount_eur'], 2),
                    'description'   => $component['description'] ?? '',
                ]);
            }

            // Store benefit components
            foreach ($benefitResult['components'] ?? [] as $component) {
                $this->resultRepository->insertBenefitComponent([
                    'roi_result_id' => $roiResultId,
                    'user_id'       => $component['user_id'],
                    'kpi_id'        => $component['kpi_id'],
                    'kpi_delta_raw' => round($component['kpi_delta_raw'], 4),
                    'attribution_weight' => round($component['attribution_weight'], 4),
                    'monetization_factor' => round($component['monetization_factor'], 2),
                    'benefit_eur'   => round($component['benefit_eur'], 2),
                ]);
            }

            // Evaluate recommendations
            $roiData = [
                'id'              => $roiResultId,
                'training_id'     => $trainingId,
                'cohort_id'       => $cohortId,
                'roi_percentage'  => $roiPercentage,
                'total_cost_eur'  => $costResult['total_cost'],
                'total_benefit_eur' => $benefitResult['total_benefit'],
                'included_users'  => count($cohortMembers),
            ];

            $this->recommendationEvaluator->evaluate($roiData, $cohortMembers, $kpiMappings);

            // Trigger read model refresh
            $this->readModelBuilder->refreshRoiSummary($trainingId, $periodStart, $periodEnd);
            $this->readModelBuilder->refreshTrainingRanking($this->readModelBuilder->getPeriodLabel($periodStart, $periodEnd));

            // Log computation
            $this->auditRepository->log(
                'roi_computed',
                'roi_result',
                $roiResultId,
                $idempotencyKey,
                [
                    'training_id'     => $trainingId,
                    'roi_percentage'  => $roiPercentage,
                    'total_cost'      => $costResult['total_cost'],
                    'total_benefit'   => $benefitResult['total_benefit'],
                ]
            );

            return $roiData;
        } catch (\Throwable $e) {
            throw new RoiComputationException('ROI computation failed: ' . $e->getMessage(), 0, $e);
        }
    }
}
