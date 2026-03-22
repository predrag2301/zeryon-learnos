<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

use Zeryon\DataStore\Repositories\KpiMappingRepository;

/**
 * Service for managing training-to-KPI mappings with weight validation
 */
class KpiMappingService
{
    private KpiMappingRepository $repository;
    private const WEIGHT_TOLERANCE = 0.0001;

    public function __construct()
    {
        $this->repository = new KpiMappingRepository();
    }

    /**
     * Create a new KPI mapping for a training
     *
     * @param string $trainingId
     * @param string $kpiId
     * @param float $weight Must be > 0.0 and <= 1.0
     * @param int $lagDays Days to wait after training completion before post-lag snapshot
     * @return string The mapping ID
     * @throws \RuntimeException
     */
    public function createMapping(string $trainingId, string $kpiId, float $weight, int $lagDays = 30): string
    {
        if ($weight <= 0.0 || $weight > 1.0) {
            throw new \RuntimeException('Weight must be > 0.0 and <= 1.0');
        }

        // Validate weight constraint
        if (!$this->validateWeightConstraint($trainingId, $weight)) {
            throw new \RuntimeException('Adding this weight would exceed 1.0 total for training');
        }

        return $this->repository->create([
            'training_id' => $trainingId,
            'kpi_id'      => $kpiId,
            'weight'      => $weight,
            'lag_days'    => $lagDays,
            'is_active'   => 1,
        ]);
    }

    /**
     * Update an existing mapping
     *
     * @param string $id Mapping ID
     * @param float $weight New weight
     * @param int $lagDays New lag days
     * @return void
     * @throws \RuntimeException
     */
    public function updateMapping(string $id, float $weight, int $lagDays): void
    {
        $mapping = $this->repository->findById($id);
        if (!$mapping) {
            throw new \RuntimeException('Mapping not found: ' . $id);
        }

        if ($weight <= 0.0 || $weight > 1.0) {
            throw new \RuntimeException('Weight must be > 0.0 and <= 1.0');
        }

        // Validate constraint, excluding this mapping
        if (!$this->validateWeightConstraint($mapping['training_id'], $weight, $id)) {
            throw new \RuntimeException('Updated weight would exceed 1.0 total for training');
        }

        $this->repository->update($id, [
            'weight'   => $weight,
            'lag_days' => $lagDays,
        ]);
    }

    /**
     * Deactivate a mapping
     *
     * @param string $id
     * @return void
     */
    public function deactivateMapping(string $id): void
    {
        $this->repository->update($id, ['is_active' => 0]);
    }

    /**
     * Get all active mappings for a training with KPI definition data
     *
     * @param string $trainingId
     * @return array<array<string, mixed>>
     */
    public function getMappingsForTraining(string $trainingId): array
    {
        return $this->repository->findByTrainingId($trainingId);
    }

    /**
     * Validate that adding/updating a weight doesn't exceed 1.0
     *
     * @param string $trainingId
     * @param float $newWeight Weight to add/update
     * @param string|null $excludeMappingId Exclude this mapping from sum (for updates)
     * @return bool
     */
    public function validateWeightConstraint(
        string $trainingId,
        float $newWeight,
        ?string $excludeMappingId = null
    ): bool {
        $mappings = $this->repository->findByTrainingId($trainingId);

        $totalWeight = $newWeight;
        foreach ($mappings as $mapping) {
            if ($excludeMappingId && $mapping['id'] === $excludeMappingId) {
                continue;
            }
            $totalWeight += $mapping['weight'];
        }

        return $totalWeight <= (1.0 + self::WEIGHT_TOLERANCE);
    }
}
