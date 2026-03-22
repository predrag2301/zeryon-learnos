<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;
use Zeryon\RestApi\Transformers\RoiTransformer;
use Zeryon\RestApi\Middleware\AuthMiddleware;

class RoiController
{
    public function show(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $training_id = $request->get_param('id');
        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        $table_roi = $wpdb->prefix . 'zeryon_roi_results';
        $table_cost = $wpdb->prefix . 'zeryon_roi_cost_components';
        $table_benefit = $wpdb->prefix . 'zeryon_roi_benefit_components';

        $roi_result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_roi}
             WHERE training_id = %s AND deleted_at IS NULL
             ORDER BY computed_at DESC
             LIMIT 1",
            $training_id
        ), ARRAY_A);

        if (!$roi_result) {
            return ResponseSchema::error('not_found', 'No ROI data found for this training', 404);
        }

        // Verify team lead can access this training
        $teamScope = AuthMiddleware::getCurrentTeamScope();
        if ($teamScope !== null) {
            $trainingTeamId = $roi_result['team_id'] ?? null;
            if ($trainingTeamId !== $teamScope) {
                return ResponseSchema::error('zeryon_forbidden', 'Access denied', 403);
            }
        }

        $cost_components = $wpdb->get_results($wpdb->prepare(
            "SELECT cost_type, amount_eur
             FROM {$table_cost}
             WHERE roi_result_id = %s AND deleted_at IS NULL",
            $roi_result['id']
        ), ARRAY_A);

        $benefit_components = $wpdb->get_results($wpdb->prepare(
            "SELECT kpi_id, amount_eur, delta_raw
             FROM {$table_benefit}
             WHERE roi_result_id = %s AND deleted_at IS NULL",
            $roi_result['id']
        ), ARRAY_A);

        $transformed = RoiTransformer::transform(
            ['roi_result' => $roi_result],
            $cost_components ?? [],
            $benefit_components ?? []
        );

        return ResponseSchema::success($transformed);
    }

    public function correlation(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $training_id = $request->get_param('id');
        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        $table = $wpdb->prefix . 'zeryon_rm_correlation_summary';

        $correlations = $wpdb->get_results($wpdb->prepare(
            "SELECT metric, r_value, sample_size, computed_at
             FROM {$table}
             WHERE training_id = %s AND deleted_at IS NULL
             ORDER BY computed_at DESC
             LIMIT 12",
            $training_id
        ), ARRAY_A);

        return ResponseSchema::success($correlations ?? []);
    }

    public function recommendations(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $training_id = $request->get_param('id');
        $dismissed = $request->get_param('dismissed') === 'true';

        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        $table = $wpdb->prefix . 'zeryon_recommendations';

        $where = "training_id = %s AND deleted_at IS NULL";
        $params = [$training_id];

        if (!$dismissed) {
            $where .= " AND dismissed_at IS NULL";
        }

        $recommendations = $wpdb->get_results($wpdb->prepare(
            "SELECT id, title, message, severity, flag_type, created_at
             FROM {$table}
             WHERE {$where}
             ORDER BY severity DESC, created_at DESC",
            ...$params
        ), ARRAY_A);

        return ResponseSchema::success($recommendations ?? []);
    }
}
