<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;

class ConfigController
{
    public function getCostModel(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_cost_models';

        $model = $wpdb->get_row(
            "SELECT id, name, hourly_rate, content_production_cost, status
             FROM {$table}
             WHERE status = 'active' AND deleted_at IS NULL
             ORDER BY created_at DESC
             LIMIT 1",
            ARRAY_A
        );

        if (!$model) {
            return ResponseSchema::error('not_found', 'No active cost model found', 404);
        }

        return ResponseSchema::success($model);
    }

    public function updateCostModel(WP_REST_Request $request): WP_REST_Response|array
    {
        $hourly_rate = $request->get_param('hourly_rate');
        $content_production_cost = $request->get_param('content_production_cost');

        if ($hourly_rate === null && $content_production_cost === null) {
            return ResponseSchema::error('invalid_params', 'At least one field to update required', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_cost_models';

        $updates = [];
        if ($hourly_rate !== null) $updates['hourly_rate'] = floatval($hourly_rate);
        if ($content_production_cost !== null) $updates['content_production_cost'] = floatval($content_production_cost);

        $result = $wpdb->update(
            $table,
            $updates,
            ['status' => 'active'],
            array_fill(0, count($updates), '%f'),
            ['%s']
        );

        return ResponseSchema::success(['updated' => true]);
    }

    public function triggerRoi(WP_REST_Request $request): WP_REST_Response|array
    {
        $training_id = $request->get_param('training_id');

        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        global $wpdb;
        $table_jobs = $wpdb->prefix . 'zeryon_jobs';

        $result = $wpdb->insert(
            $table_jobs,
            [
                'id' => wp_generate_uuid4(),
                'type' => 'roi_computation',
                'payload' => json_encode(['training_id' => $training_id]),
                'state' => 'pending',
                'attempts' => 0,
                'created_at' => time(),
            ],
            ['%s', '%s', '%s', '%s', '%d', '%d']
        );

        if ($result === false) {
            return ResponseSchema::error('job_creation_failed', 'Failed to create ROI computation job', 500);
        }

        return ResponseSchema::success(['job_created' => true, 'job_id' => $wpdb->insert_id]);
    }

    public function auditLog(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $page = max(1, intval($request->get_param('page') ?? 1));
        $per_page = min(100, max(1, intval($request->get_param('per_page') ?? 50)));

        $table = $wpdb->prefix . 'zeryon_audit_log';

        $total = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        $offset = ($page - 1) * $per_page;

        $logs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, operation, entity_type, entity_id, actor, input_hash, output_summary, created_at
                 FROM {$table}
                 ORDER BY created_at DESC
                 LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ),
            ARRAY_A
        );

        return ResponseSchema::paginated($logs ?? [], intval($total ?? 0), $page, $per_page);
    }

    public function gdprErasure(WP_REST_Request $request): WP_REST_Response|array
    {
        $wp_user_id = intval($request->get_param('wp_user_id') ?? 0);

        if ($wp_user_id === 0) {
            return ResponseSchema::error('invalid_params', 'wp_user_id is required', 400);
        }

        $user = get_user_by('id', $wp_user_id);
        if (!$user) {
            return ResponseSchema::error('user_not_found', 'User not found', 404);
        }

        global $wpdb;
        $table_del = $wpdb->prefix . 'zeryon_deletion_requests';

        $result = $wpdb->insert(
            $table_del,
            [
                'id' => wp_generate_uuid4(),
                'wp_user_id' => $wp_user_id,
                'status' => 'pending',
                'created_at' => time(),
            ],
            ['%s', '%d', '%s', '%d']
        );

        if ($result === false) {
            return ResponseSchema::error('request_creation_failed', 'Failed to create deletion request', 500);
        }

        return ResponseSchema::success(['request_created' => true, 'request_id' => $wpdb->insert_id]);
    }

    public function ingestionStatus(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_ingestion_log';

        $statuses = $wpdb->get_results(
            "SELECT source, status, COUNT(*) as count, MAX(created_at) as last_run
             FROM {$table}
             WHERE deleted_at IS NULL
             GROUP BY source, status
             ORDER BY source ASC",
            ARRAY_A
        );

        return ResponseSchema::success($statuses ?? []);
    }
}
