<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;
use Zeryon\RestApi\Middleware\AuthMiddleware;

class CohortController
{
    public function show(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $training_id = $request->get_param('id');
        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        $table = $wpdb->prefix . 'zeryon_rm_cohort_comparison';

        // Verify team lead can access this training
        $teamScope = AuthMiddleware::getCurrentTeamScope();
        if ($teamScope !== null) {
            // Check if training belongs to team lead's team
            $trainingTeamId = $wpdb->get_var($wpdb->prepare(
                "SELECT team_id FROM {$table} WHERE training_id = %s AND deleted_at IS NULL LIMIT 1",
                $training_id
            ));
            if ($trainingTeamId && $trainingTeamId !== $teamScope) {
                return ResponseSchema::error('zeryon_forbidden', 'Access denied', 403);
            }
        }

        $cohorts = $wpdb->get_results($wpdb->prepare(
            "SELECT kpi_id, kpi_name, trained_count, control_count,
                    trained_mean_delta, control_mean_delta, delta_difference
             FROM {$table}
             WHERE training_id = %s AND deleted_at IS NULL",
            $training_id
        ), ARRAY_A);

        return ResponseSchema::success($cohorts ?? []);
    }
}
