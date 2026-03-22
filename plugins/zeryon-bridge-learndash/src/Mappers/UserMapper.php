<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Mappers;

use Zeryon\DataStore\Repositories\UserRepository;

/**
 * Maps WordPress users to ZERYON user IDs
 */
class UserMapper
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Find or create a ZERYON user from WP user ID
     *
     * @param int $wpUserId WordPress user ID
     * @return string ZERYON user UUID
     */
    public function findOrCreateZeryonUser(int $wpUserId): string
    {
        $existing = $this->userRepository->findByWpUserId($wpUserId);
        if ($existing) {
            return $existing['id'];
        }

        $meta = $this->getWpUserMeta($wpUserId);

        return $this->userRepository->create(
            $wpUserId,
            $meta['department'] ?? '',
            $meta['team'] ?? '',
            $meta['salary_band'] ?? ''
        );
    }

    /**
     * Get user metadata from WordPress user
     *
     * @param int $wpUserId WordPress user ID
     * @return array{department: string, team: string, salary_band: string}
     */
    public function getWpUserMeta(int $wpUserId): array
    {
        return [
            'department'  => (string) get_user_meta($wpUserId, 'zeryon_department', true),
            'team'        => (string) get_user_meta($wpUserId, 'zeryon_team', true),
            'salary_band' => (string) get_user_meta($wpUserId, 'zeryon_salary_band', true),
        ];
    }
}
