<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Cohort repository for cohort management
 */
class CohortRepository extends AbstractRepository
{
    /**
     * Find or create a cohort
     *
     * @param string $trainingId
     * @param string $type 'trained' or 'control'
     * @param array<string, mixed> $criteria Cohort criteria (department_id, team_id, etc.)
     * @return string The cohort ID
     */
    public function findOrCreate(string $trainingId, string $type, array $criteria): string
    {
        // Try to find existing
        $existing = $this->findByTrainingAndType($trainingId, $type);

        if ($existing) {
            return $existing['id'];
        }

        // Create new
        $id = $this->generateUuid();
        $now = $this->now();

        parent::insert('zeryon_cohorts', [
            'id'                       => $id,
            'training_id'              => $trainingId,
            'cohort_type'              => $type,
            'department_id'            => $criteria['department_id'] ?? null,
            'team_id'                  => $criteria['team_id'] ?? null,
            'salary_band'              => $criteria['salary_band'] ?? null,
            'enrollment_window_start'  => $criteria['enrollment_window_start'] ?? $now,
            'enrollment_window_end'    => $criteria['enrollment_window_end'] ?? $now,
            'member_count'             => 0,
            'created_at'               => $now,
        ]);

        return $id;
    }

    /**
     * Find cohort by ID
     *
     * @param string $id
     * @return array|null
     */
    public function findById(string $id): ?array
    {
        $table = $this->getTableName('zeryon_cohorts');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE id = %s",
            $id
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find cohort by training and type
     *
     * @param string $trainingId
     * @param string $type
     * @return array|null
     */
    public function findByTrainingAndType(string $trainingId, string $type): ?array
    {
        $table = $this->getTableName('zeryon_cohorts');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE training_id = %s AND cohort_type = %s LIMIT 1",
            $trainingId,
            $type
        );

        return $row ? (array) $row : null;
    }

    /**
     * Add a member to a cohort
     *
     * @param string $cohortId
     * @param string $userId
     */
    public function addMember(string $cohortId, string $userId): void
    {
        $table = $this->getTableName('zeryon_cohort_members');

        // Check if already member (idempotent)
        $existing = $this->queryRow(
            "SELECT id FROM $table WHERE cohort_id = %s AND user_id = %s",
            $cohortId,
            $userId
        );

        if ($existing) {
            return;
        }

        $id = $this->generateUuid();
        parent::insert('zeryon_cohort_members', [
            'id'       => $id,
            'cohort_id' => $cohortId,
            'user_id'  => $userId,
            'added_at' => $this->now(),
        ]);
    }

    /**
     * Remove a member from a cohort
     *
     * @param string $cohortId
     * @param string $userId
     */
    public function removeMember(string $cohortId, string $userId): void
    {
        $table = $this->getTableName('zeryon_cohort_members');
        parent::update('zeryon_cohort_members', ['deleted_at' => $this->now()], [
            'cohort_id' => $cohortId,
            'user_id'   => $userId,
        ]);
    }

    /**
     * Get all member IDs for a cohort
     *
     * @param string $cohortId
     * @return array<string>
     */
    public function getMembers(string $cohortId): array
    {
        $table = $this->getTableName('zeryon_cohort_members');
        $rows = $this->query(
            "SELECT user_id FROM $table WHERE cohort_id = %s",
            $cohortId
        );

        return $rows ? array_map(fn($r) => $r->user_id, $rows) : [];
    }

    /**
     * Get member count for a cohort
     *
     * @param string $cohortId
     * @return int
     */
    public function getMemberCount(string $cohortId): int
    {
        $table = $this->getTableName('zeryon_cohort_members');
        $result = $this->queryVar(
            "SELECT COUNT(*) FROM $table WHERE cohort_id = %s",
            $cohortId
        );

        return (int) ($result ?? 0);
    }

    /**
     * Update member count for a cohort
     *
     * @param string $cohortId
     */
    public function updateMemberCount(string $cohortId): void
    {
        $count = $this->getMemberCount($cohortId);
        $this->update('zeryon_cohorts', ['member_count' => $count], ['id' => $cohortId]);
    }
}
