<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Cost model repository for ROI calculation configuration
 */
class CostModelRepository extends AbstractRepository
{
    /**
     * Find active cost model for an organization
     *
     * @param string $orgId Organization ID (default: 'default')
     * @return array|null
     */
    public function findActive(string $orgId = 'default'): ?array
    {
        $table = $this->getTableName('zeryon_cost_models');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE org_id = %s AND is_active = 1 ORDER BY updated_at DESC LIMIT 1",
            $orgId
        );

        return $row ? (array) $row : null;
    }

    /**
     * Create a cost model
     *
     * @param array<string, mixed> $data Cost model data
     * @return string The cost model ID
     */
    public function create(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['org_id'] = $data['org_id'] ?? 'default';
        $data['created_at'] = $this->now();
        $data['updated_at'] = $this->now();

        parent::insert('zeryon_cost_models', $data);

        return $id;
    }

    /**
     * Update a cost model
     *
     * @param string $id
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): void
    {
        $data['updated_at'] = $this->now();
        parent::update('zeryon_cost_models', $data, ['id' => $id]);
    }
}
