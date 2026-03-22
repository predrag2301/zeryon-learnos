<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Middleware;

use WP_REST_Request;
use WP_Error;

class AuthMiddleware
{
    public static function checkCapability(string $capability): callable
    {
        return static function (WP_REST_Request $request) use ($capability): bool|WP_Error {
            if (!is_user_logged_in()) {
                return new WP_Error(
                    'zeryon_rest_unauthorized',
                    'You must be logged in to access this resource.',
                    ['status' => 401]
                );
            }

            if (!current_user_can($capability)) {
                return new WP_Error(
                    'zeryon_rest_forbidden',
                    'You do not have sufficient permissions to access this resource.',
                    ['status' => 403]
                );
            }

            return true;
        };
    }

    /**
     * Get the team_id scope for the current user.
     * Returns null if user has no team scope (admin, management, analyst).
     * Returns team_id string if user is team lead (scoped to own team only).
     *
     * @return string|null The team_id if user is a team lead, null otherwise
     */
    public static function getCurrentTeamScope(): ?string
    {
        $user = wp_get_current_user();
        if (in_array('zeryon_teamlead', (array) $user->roles, true)) {
            $team_id = get_user_meta($user->ID, 'zeryon_team_id', true);
            return !empty($team_id) ? $team_id : null;
        }
        return null; // No scope restriction
    }
}
