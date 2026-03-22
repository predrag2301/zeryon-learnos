<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

use Zeryon\DataStore\Repositories\KpiDefinitionRepository;

/**
 * Service for managing KPI definitions with versioning
 */
class KpiDefinitionService
{
    private KpiDefinitionRepository $repository;

    public function __construct()
    {
        $this->repository = new KpiDefinitionRepository();
    }

    /**
     * Create a new KPI definition
     *
     * @param array<string, mixed> $data KPI data containing:
     *   - kpi_code: string
     *   - kpi_name: string
     *   - formula: array with 'type' and optional formula parameters
     *   - unit: string
     *   - min_value: float
     *   - max_value: float
     *   - monetization_factor: float
     *   - source_system: string
     *   - source_field_map: array
     * @return string The new KPI definition ID
     * @throws \RuntimeException
     */
    public function create(array $data): string
    {
        $kpiCode = $data['kpi_code'] ?? '';
        if (!$kpiCode) {
            throw new \RuntimeException('kpi_code is required');
        }

        // Validate formula
        $formula = $data['formula'] ?? [];
        if (!$this->validateFormula($formula)) {
            throw new \RuntimeException('Invalid formula structure');
        }

        // Validate monetization and values
        if (isset($data['min_value']) && isset($data['max_value'])) {
            if ($data['min_value'] > $data['max_value']) {
                throw new \RuntimeException('min_value must be <= max_value');
            }
        }

        $data['is_active'] = 1;
        $data['formula'] = wp_json_encode($formula);

        return $this->repository->create($data);
    }

    /**
     * Update an existing KPI definition (creates a new version)
     *
     * @param string $id Current KPI definition ID
     * @param array<string, mixed> $changes Changes to apply
     * @return string The new version ID
     * @throws \RuntimeException
     */
    public function update(string $id, array $changes): string
    {
        // Load existing definition
        $existing = $this->repository->findById($id);
        if (!$existing) {
            throw new \RuntimeException('KPI definition not found: ' . $id);
        }

        // Deactivate old version
        $this->repository->deactivate($id);

        // Merge with existing
        $newData = array_merge($existing, $changes);
        unset($newData['id'], $newData['version'], $newData['created_at']);

        return $this->create($newData);
    }

    /**
     * Find active KPI by code
     *
     * @param string $kpiCode
     * @return array<string, mixed>|null
     */
    public function findActive(string $kpiCode): ?array
    {
        return $this->repository->findByCode($kpiCode);
    }

    /**
     * Find all KPI definitions
     *
     * @param bool $activeOnly Only return active definitions
     * @return array<array<string, mixed>>
     */
    public function findAll(bool $activeOnly = true): array
    {
        return $this->repository->findAll($activeOnly);
    }

    /**
     * Deactivate a KPI definition
     *
     * @param string $id
     * @return void
     */
    public function deactivate(string $id): void
    {
        $this->repository->deactivate($id);
    }

    /**
     * Validate a KPI formula definition
     *
     * @param array<string, mixed> $formula
     * @return bool
     */
    public function validateFormula(array $formula): bool
    {
        if (empty($formula['type'])) {
            return false;
        }

        $type = $formula['type'];
        $supported = ['latest', 'average', 'sum', 'ratio'];

        if (!in_array($type, $supported, true)) {
            return false;
        }

        if ($type === 'ratio') {
            if (empty($formula['numerator_field']) || empty($formula['denominator_field'])) {
                return false;
            }
        }

        return true;
    }
}
