<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * User repository for pseudonymized user management
 */
class UserRepository extends AbstractRepository
{
    /**
     * Find user by WP user ID
     *
     * @param int $wpUserId
     * @return array|null
     */
    public function findByWpUserId(int $wpUserId): ?array
    {
        $table = $this->getTableName('zeryon_users');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE wp_user_id = %d",
            $wpUserId
        );

        return $row ? (array) $row : null;
    }

    /**
     * Find user by ZERYON ID
     *
     * @param string $id UUID
     * @return array|null
     */
    public function findById(string $id): ?array
    {
        $table = $this->getTableName('zeryon_users');
        $row = $this->queryRow(
            "SELECT * FROM $table WHERE id = %s",
            $id
        );

        return $row ? (array) $row : null;
    }

    /**
     * Create a new user record
     *
     * @param int $wpUserId WordPress user ID
     * @param string $department Department ID
     * @param string $team Team ID
     * @param string $salaryBand Salary band
     * @return string The created ZERYON user ID
     */
    public function create(int $wpUserId, string $department = '', string $team = '', string $salaryBand = ''): string
    {
        $id = $this->generateUuid();
        $now = $this->now();

        $this->insert('zeryon_users', [
            'id'           => $id,
            'wp_user_id'   => $wpUserId,
            'department_id' => $department ?: null,
            'team_id'      => $team ?: null,
            'salary_band'  => $salaryBand ?: null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        return $id;
    }

    /**
     * Update user information
     *
     * @param string $id ZERYON user ID
     * @param array<string, mixed> $data Fields to update
     */
    public function update(string $id, array $data): void
    {
        $data['updated_at'] = $this->now();

        $this->update('zeryon_users', $data, ['id' => $id]);
    }

    /**
     * Mark a user as anonymized (GDPR)
     *
     * @param string $id ZERYON user ID
     */
    public function markAnonymized(string $id): void
    {
        $anonymizationToken = 'anon_' . $this->hash($id . '_' . $this->now());

        $this->update('zeryon_users', [
            'anonymized_at' => $this->now(),
            'wp_user_id'    => 0, // Clear with hash
            'department_id' => null,
            'team_id'       => null,
            'salary_band'   => null,
        ], ['id' => $id]);
    }
}
