<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;

class DashboardController
{
    public function overview(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $table_roi = $wpdb->prefix . 'zeryon_roi_results';
        $table_summary = $wpdb->prefix . 'zeryon_rm_roi_summary';
        $table_rec = $wpdb->prefix . 'zeryon_rm_recommendations';

        $top_trainings = $wpdb->get_results(
            "SELECT training_id, training_title, roi_percentage, flag_type as flag
             FROM {$table_summary}
             WHERE deleted_at IS NULL
             ORDER BY roi_percentage DESC
             LIMIT 5",
            ARRAY_A
        );

        $total_programs = $wpdb->get_var(
            "SELECT COUNT(DISTINCT training_id)
             FROM {$table_roi}
             WHERE deleted_at IS NULL"
        );

        $active_recommendations = $wpdb->get_var(
            "SELECT COUNT(*)
             FROM {$table_rec}
             WHERE is_dismissed = 0"
        );

        $last_computed = $wpdb->get_var(
            "SELECT MAX(computed_at)
             FROM {$table_roi}
             WHERE deleted_at IS NULL"
        );

        $recent_flags = $wpdb->get_results(
            "SELECT training_id, title, message, severity, flag_type
             FROM {$table_rec}
             WHERE is_dismissed = 0
             AND severity = 'CRITICAL'
             ORDER BY generated_at DESC
             LIMIT 3",
            ARRAY_A
        );

        $data = [
            'top_trainings' => $top_trainings ?? [],
            'total_programs' => intval($total_programs ?? 0),
            'active_recommendations' => intval($active_recommendations ?? 0),
            'last_computed_at' => $last_computed ? intval($last_computed) : null,
            'recent_flags' => $recent_flags ?? [],
        ];

        return ResponseSchema::success($data);
    }
}
