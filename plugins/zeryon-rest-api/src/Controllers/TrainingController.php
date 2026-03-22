<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;
use Zeryon\RestApi\Middleware\AuthMiddleware;

class TrainingController
{
    public function index(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $period_start = $request->get_param('period_start');
        $period_end = $request->get_param('period_end');
        $department_id = $request->get_param('department_id');
        $page = max(1, intval($request->get_param('page') ?? 1));
        $per_page = min(100, max(1, intval($request->get_param('per_page') ?? 20)));

        if (!$period_start || !$period_end) {
            $period_end = time();
            $period_start = $period_end - (90 * 86400);
        } else {
            $period_start = intval($period_start);
            $period_end = intval($period_end);
        }

        $table = $wpdb->prefix . 'zeryon_rm_roi_summary';

        $where = "WHERE deleted_at IS NULL AND period_start >= %d AND period_end <= %d";
        $params = [$period_start, $period_end];

        // Apply team scope filtering for team leads
        $teamScope = AuthMiddleware::getCurrentTeamScope();
        if ($teamScope !== null) {
            $where .= " AND team_id = %s";
            $params[] = $teamScope;
        }

        if ($department_id) {
            $where .= " AND department_id = %s";
            $params[] = $department_id;
        }

        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where}",
            ...$params
        ));

        $offset = ($page - 1) * $per_page;

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT training_id, training_title, roi_percentage, period_start, period_end, department_id
             FROM {$table}
             {$where}
             ORDER BY roi_percentage DESC
             LIMIT %d OFFSET %d",
            ...[...$params, $per_page, $offset]
        ), ARRAY_A);

        return ResponseSchema::paginated($items ?? [], intval($total ?? 0), $page, $per_page);
    }

    public function ranking(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $period_label = $request->get_param('period_label') ?? 'current_month';
        $limit = min(100, max(1, intval($request->get_param('limit') ?? 20)));
        $page = max(1, intval($request->get_param('page') ?? 1));

        $table = $wpdb->prefix . 'zeryon_rm_training_ranking';

        $offset = ($page - 1) * $limit;

        $where = "WHERE period_label = %s AND deleted_at IS NULL";
        $params = [$period_label];

        // Apply team scope filtering for team leads
        $teamScope = AuthMiddleware::getCurrentTeamScope();
        if ($teamScope !== null) {
            $where .= " AND team_id = %s";
            $params[] = $teamScope;
        }

        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where}",
            ...$params
        ));

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT training_id, training_title, roi_percentage, rank_position, period_label
             FROM {$table}
             {$where}
             ORDER BY rank_position ASC
             LIMIT %d OFFSET %d",
            ...[...$params, $limit, $offset]
        ), ARRAY_A);

        return ResponseSchema::paginated($items ?? [], intval($total ?? 0), $page, $limit);
    }
}
