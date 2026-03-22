<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\DataStore\Repositories\KpiSnapshotRepository;
use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\DataStore\Repositories\AuditLogRepository;

/**
 * Computes KPI snapshots for users at specific periods
 */
class KpiSnapshotJob extends AbstractJob
{
    public function getType(): string
    {
        return 'kpi_snapshot';
    }

    /**
     * Handle KPI snapshot computation
     *
     * Payload structure:
     * {
     *   "user_id": "uuid",
     *   "kpi_id": "uuid",
     *   "training_id": "uuid",
     *   "snapshot_type": "baseline|post_lag",
     *   "period_start": 1234567890,
     *   "period_end": 1234567890
     * }
     *
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload): void
    {
        try {
            $userId = $payload['user_id'] ?? null;
            $kpiId = $payload['kpi_id'] ?? null;
            $trainingId = $payload['training_id'] ?? null;
            $snapshotType = $payload['snapshot_type'] ?? 'baseline';
            $periodStart = (int) ($payload['period_start'] ?? 0);
            $periodEnd = (int) ($payload['period_end'] ?? 0);

            if (!$userId || !$kpiId || !trainingId || $periodStart <= 0 || $periodEnd <= 0) {
                throw new \InvalidArgumentException('Missing or invalid payload parameters');
            }

            // Get repositories
            $kpiSnapshotRepo = $this->getRepository(KpiSnapshotRepository::class);
            $kpiDefRepo = $this->getRepository(KpiDefinitionRepository::class);
            $auditLogRepo = $this->getRepository(AuditLogRepository::class);

            // Check idempotency
            $idempotencyKey = hash('sha256', implode('|', [
                $userId,
                $kpiId,
                $trainingId,
                $snapshotType,
                $periodStart,
                $periodEnd,
            ]));

            $existing = $kpiSnapshotRepo->findByIdempotencyKey($idempotencyKey);
            if ($existing) {
                $this->logInfo("Snapshot already exists for key: {$idempotencyKey}");
                return;
            }

            // Get KPI definition to determine formula type
            $kpiDef = $kpiDefRepo->findById($kpiId);
            if (!$kpiDef) {
                throw new \RuntimeException("KPI definition not found: {$kpiId}");
            }

            // Query external KPI data within period window
            global $wpdb;
            $table = $wpdb->prefix . 'zeryon_external_kpi_data';

            $records = $wpdb->get_results($wpdb->prepare(
                "SELECT raw_value FROM $table WHERE user_id = %s AND kpi_id = %s AND measured_at BETWEEN %d AND %d",
                $userId,
                $kpiId,
                $periodStart,
                $periodEnd
            ), ARRAY_A);

            if (empty($records)) {
                // Log missing snapshot
                $auditLogRepo->insert([
                    'user_id'           => $userId,
                    'entity_type'       => 'kpi_snapshot',
                    'entity_id'         => $idempotencyKey,
                    'action'            => 'missing_data',
                    'details'           => 'No KPI data in period',
                    'input_hash'        => $idempotencyKey,
                    'output_hash'       => null,
                ]);

                return;
            }

            // Compute raw value based on formula type
            $formulaType = $kpiDef['formula_type'] ?? 'latest';
            $rawValue = $this->computeValue($records, $formulaType);

            // Get normalization bounds from KPI definition
            $minValue = (float) ($kpiDef['min_value'] ?? 0);
            $maxValue = (float) ($kpiDef['max_value'] ?? 100);

            // Compute normalized value (0-100 scale)
            $normalizedValue = $this->normalizeValue($rawValue, $minValue, $maxValue);

            // Write snapshot
            $snapshotId = $kpiSnapshotRepo->insert([
                'user_id'           => $userId,
                'kpi_id'            => $kpiId,
                'training_id'       => $trainingId,
                'snapshot_type'     => $snapshotType,
                'raw_value'         => $rawValue,
                'normalized_value'  => $normalizedValue,
                'period_start'      => $periodStart,
                'period_end'        => $periodEnd,
                'idempotency_key'   => $idempotencyKey,
            ]);

            // Log to audit log
            $auditLogRepo->insert([
                'user_id'           => $userId,
                'entity_type'       => 'kpi_snapshot',
                'entity_id'         => $snapshotId,
                'action'            => 'created',
                'details'           => json_encode([
                    'raw_value'         => $rawValue,
                    'normalized_value'  => $normalizedValue,
                    'formula_type'      => $formulaType,
                ]),
                'input_hash'        => $idempotencyKey,
                'output_hash'       => hash('sha256', $normalizedValue),
            ]);

            $this->logInfo("Snapshot created: {$snapshotId}");
        } catch (Throwable $e) {
            $this->logError('Error computing KPI snapshot', $e);
            throw $e;
        }
    }

    /**
     * Compute aggregated value from records
     *
     * @param array<array> $records KPI records with raw_value field
     * @param string $formulaType Formula type: latest, average, or sum
     * @return float
     */
    private function computeValue(array $records, string $formulaType): float
    {
        $values = array_column($records, 'raw_value');
        $values = array_map('floatval', $values);

        return match ($formulaType) {
            'latest'  => end($values),
            'average' => count($values) > 0 ? array_sum($values) / count($values) : 0,
            'sum'     => array_sum($values),
            default   => end($values),
        };
    }

    /**
     * Normalize a value to 0-100 scale
     *
     * @param float $value Raw value
     * @param float $min Minimum bound
     * @param float $max Maximum bound
     * @return float Normalized value (0-100)
     */
    private function normalizeValue(float $value, float $min, float $max): float
    {
        if ($max === $min) {
            return 0;
        }

        $normalized = (($value - $min) / ($max - $min)) * 100;

        // Clamp to [0, 100]
        return max(0, min(100, $normalized));
    }
}
