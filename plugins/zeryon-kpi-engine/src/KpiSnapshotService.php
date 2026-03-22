<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\DataStore\Repositories\KpiSnapshotRepository;
use Zeryon\DataStore\Repositories\ExternalKpiDataRepository;
use Zeryon\DataStore\Repositories\AuditLogRepository;

/**
 * Service for creating KPI snapshots with normalization
 */
class KpiSnapshotService
{
    private KpiSnapshotRepository $snapshotRepository;
    private KpiDefinitionRepository $kpiRepository;
    private ExternalKpiDataRepository $externalDataRepository;
    private AuditLogRepository $auditRepository;
    private KpiFormulaEvaluator $evaluator;
    private KpiNormalizer $normalizer;

    public function __construct()
    {
        $this->snapshotRepository = new KpiSnapshotRepository();
        $this->kpiRepository = new KpiDefinitionRepository();
        $this->externalDataRepository = new ExternalKpiDataRepository();
        $this->auditRepository = new AuditLogRepository();
        $this->evaluator = new KpiFormulaEvaluator();
        $this->normalizer = new KpiNormalizer();
    }

    /**
     * Take a snapshot of a KPI value for a user
     *
     * @param string $userId
     * @param string $kpiId
     * @param string $trainingId
     * @param string $type 'baseline' or 'post_lag'
     * @param int $periodStart Start of measurement window (UNIX timestamp)
     * @param int $periodEnd End of measurement window (UNIX timestamp)
     * @return array<string, mixed> Snapshot data
     * @throws \RuntimeException
     */
    public function takeSnapshot(
        string $userId,
        string $kpiId,
        string $trainingId,
        string $type,
        int $periodStart,
        int $periodEnd
    ): array {
        // Build idempotency key
        $idempotencyKey = hash('sha256', implode('|', [$userId, $kpiId, $trainingId, $type, $periodStart]));

        // Check if snapshot already exists
        $existing = $this->snapshotRepository->findByIdempotencyKey($idempotencyKey);
        if ($existing) {
            return $existing;
        }

        // Load KPI definition
        $kpiDef = $this->kpiRepository->findById($kpiId);
        if (!$kpiDef) {
            throw new \RuntimeException('KPI definition not found: ' . $kpiId);
        }

        // Query external KPI data
        $records = $this->externalDataRepository->findByUserKpiPeriod($userId, $kpiId, $periodStart, $periodEnd);

        if (empty($records)) {
            // Missing data case
            $snapshot = $this->snapshotRepository->insert([
                'user_id'         => $userId,
                'kpi_id'          => $kpiId,
                'training_id'     => $trainingId,
                'snapshot_type'   => $type,
                'is_missing'      => 1,
                'raw_value'       => null,
                'normalized_value' => null,
                'period_start'    => $periodStart,
                'period_end'      => $periodEnd,
                'idempotency_key' => $idempotencyKey,
            ]);

            // Log missing snapshot
            $this->auditRepository->log(
                'kpi_snapshot_missing',
                'kpi_snapshot',
                $idempotencyKey,
                hash('sha256', $idempotencyKey),
                ['user_id' => $userId, 'kpi_id' => $kpiId, 'training_id' => $trainingId]
            );

            return [
                'id'               => $snapshot,
                'user_id'         => $userId,
                'kpi_id'          => $kpiId,
                'training_id'     => $trainingId,
                'snapshot_type'   => $type,
                'is_missing'      => 1,
                'raw_value'       => null,
                'normalized_value' => null,
                'period_start'    => $periodStart,
                'period_end'      => $periodEnd,
                'idempotency_key' => $idempotencyKey,
            ];
        }

        // Compute raw value using formula
        $formula = wp_json_decode($kpiDef['formula'], true) ?? [];
        $rawValue = $this->evaluator->evaluate($records, $formula);

        // Normalize using min/max from KPI definition
        $minValue = (float) ($kpiDef['min_value'] ?? 0.0);
        $maxValue = (float) ($kpiDef['max_value'] ?? 100.0);
        $normalizedValue = $this->normalizer->normalize($rawValue, $minValue, $maxValue);

        // Store snapshot
        $snapshot = $this->snapshotRepository->insert([
            'user_id'         => $userId,
            'kpi_id'          => $kpiId,
            'training_id'     => $trainingId,
            'snapshot_type'   => $type,
            'is_missing'      => 0,
            'raw_value'       => $rawValue,
            'normalized_value' => $normalizedValue,
            'period_start'    => $periodStart,
            'period_end'      => $periodEnd,
            'idempotency_key' => $idempotencyKey,
        ]);

        // Log snapshot creation
        $this->auditRepository->log(
            'kpi_snapshot_created',
            'kpi_snapshot',
            $snapshot,
            hash('sha256', $idempotencyKey),
            [
                'user_id' => $userId,
                'kpi_id'  => $kpiId,
                'raw_value' => $rawValue,
                'normalized_value' => $normalizedValue,
            ]
        );

        return [
            'id'               => $snapshot,
            'user_id'         => $userId,
            'kpi_id'          => $kpiId,
            'training_id'     => $trainingId,
            'snapshot_type'   => $type,
            'is_missing'      => 0,
            'raw_value'       => $rawValue,
            'normalized_value' => $normalizedValue,
            'period_start'    => $periodStart,
            'period_end'      => $periodEnd,
            'idempotency_key' => $idempotencyKey,
        ];
    }

    /**
     * Schedule post-lag snapshot to be taken after lag period
     *
     * @param string $userId
     * @param string $kpiId
     * @param string $trainingId
     * @param int $completedAt Training completion timestamp
     * @param int $lagDays Number of days to wait
     * @return void
     */
    public function schedulePostLagSnapshot(
        string $userId,
        string $kpiId,
        string $trainingId,
        int $completedAt,
        int $lagDays = 30
    ): void {
        $lagSeconds = $lagDays * 86400;
        $fireAt = $completedAt + $lagSeconds;

        // Schedule job to run at fire time
        $payload = [
            'user_id'       => $userId,
            'kpi_id'        => $kpiId,
            'training_id'   => $trainingId,
            'snapshot_type' => 'post_lag',
            'period_start'  => $fireAt - (7 * 86400), // 7 day window before
            'period_end'    => $fireAt + (7 * 86400), // 7 day window after
        ];

        wp_schedule_single_event($fireAt, 'zeryon_kpi_snapshot_job', [$payload]);
    }
}
