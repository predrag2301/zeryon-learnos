<?php

declare(strict_types=1);

namespace Zeryon\CohortEngine;

use Zeryon\DataStore\Repositories\CohortRepository;

/**
 * Service for managing cohort definitions
 */
class CohortDefinitionService
{
    private CohortRepository $repository;

    public function __construct()
    {
        $this->repository = new CohortRepository();
    }

    /**
     * Create or update a cohort definition
     *
     * @param string $trainingId
     * @param string $type Cohort type (e.g., 'trained', 'control')
     * @param array<string, mixed> $criteria Cohort criteria (department_id, team_id, salary_band, etc.)
     * @return string The cohort ID
     */
    public function createOrUpdate(string $trainingId, string $type, array $criteria): string
    {
        $existing = $this->repository->findByTrainingAndType($trainingId, $type);

        if ($existing) {
            // Update existing cohort with new criteria
            $this->repository->update($existing['id'], [
                'department_id'    => $criteria['department_id'] ?? null,
                'team_id'          => $criteria['team_id'] ?? null,
                'salary_band'      => $criteria['salary_band'] ?? null,
                'enrollment_window_start' => $criteria['enrollment_window_start'] ?? $existing['enrollment_window_start'],
                'enrollment_window_end'   => $criteria['enrollment_window_end'] ?? $existing['enrollment_window_end'],
            ]);
            return $existing['id'];
        }

        // Create new
        return $this->repository->findOrCreate($trainingId, $type, $criteria);
    }

    /**
     * Get or create a cohort (alias for createOrUpdate)
     *
     * @param string $trainingId
     * @param string $type
     * @param array<string, mixed> $criteria
     * @return string The cohort ID
     */
    public function getOrCreate(string $trainingId, string $type, array $criteria): string
    {
        return $this->createOrUpdate($trainingId, $type, $criteria);
    }
}
