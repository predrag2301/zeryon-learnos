<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use Zeryon\RestApi\Schemas\ResponseSchema;
use Zeryon\RestApi\Transformers\KpiTrendTransformer;

class KpiController
{
    public function index(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_kpi_definitions';

        $kpis = $wpdb->get_results(
            "SELECT id, name, formula, unit, normalization_min, normalization_max
             FROM {$table}
             WHERE status = 'active' AND deleted_at IS NULL
             ORDER BY name ASC",
            ARRAY_A
        );

        return ResponseSchema::success($kpis ?? []);
    }

    public function create(WP_REST_Request $request): WP_REST_Response|array
    {
        $name = $request->get_param('name');
        $formula = $request->get_param('formula');
        $unit = $request->get_param('unit');

        if (!$name || !$formula || !$unit) {
            return ResponseSchema::error('invalid_params', 'Missing required fields: name, formula, unit', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_definitions';

        $result = $wpdb->insert(
            $table,
            [
                'id' => wp_generate_uuid4(),
                'name' => $name,
                'formula' => $formula,
                'unit' => $unit,
                'status' => 'active',
                'created_at' => time(),
            ],
            ['%s', '%s', '%s', '%s', '%s', '%d']
        );

        if ($result === false) {
            return ResponseSchema::error('creation_failed', 'Failed to create KPI', 500);
        }

        return ResponseSchema::success(['id' => $wpdb->insert_id], ['status_code' => 201]);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|array
    {
        $kpi_id = $request->get_param('id');
        $name = $request->get_param('name');
        $formula = $request->get_param('formula');
        $unit = $request->get_param('unit');

        if (!$kpi_id) {
            return ResponseSchema::error('invalid_params', 'KPI ID is required', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_definitions';

        $updates = [];
        if ($name) $updates['name'] = $name;
        if ($formula) $updates['formula'] = $formula;
        if ($unit) $updates['unit'] = $unit;

        if (empty($updates)) {
            return ResponseSchema::error('invalid_params', 'No fields to update', 400);
        }

        $result = $wpdb->update(
            $table,
            $updates,
            ['id' => $kpi_id],
            array_fill(0, count($updates), '%s'),
            ['%s']
        );

        if ($result === false) {
            return ResponseSchema::error('update_failed', 'Failed to update KPI', 500);
        }

        return ResponseSchema::success(['updated' => true]);
    }

    public function trends(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $training_id = $request->get_param('id');
        if (!$training_id) {
            return ResponseSchema::error('invalid_training_id', 'Training ID is required', 400);
        }

        $table = $wpdb->prefix . 'zeryon_rm_kpi_trends';

        $trends = $wpdb->get_results($wpdb->prepare(
            "SELECT kpi_id, kpi_name, period_start, avg_baseline, avg_post_lag, avg_delta
             FROM {$table}
             WHERE training_id = %s AND deleted_at IS NULL
             ORDER BY kpi_id ASC, period_start ASC",
            $training_id
        ), ARRAY_A);

        $transformed = KpiTrendTransformer::transform($trends ?? []);

        return ResponseSchema::success($transformed);
    }

    public function mappings(WP_REST_Request $request): WP_REST_Response|array
    {
        global $wpdb;

        $kpi_id = $request->get_param('id');
        if (!$kpi_id) {
            return ResponseSchema::error('invalid_kpi_id', 'KPI ID is required', 400);
        }

        $table = $wpdb->prefix . 'zeryon_kpi_mappings';

        $mappings = $wpdb->get_results($wpdb->prepare(
            "SELECT id, training_id, weight, lag_days, version
             FROM {$table}
             WHERE kpi_id = %s AND status = 'active' AND deleted_at IS NULL",
            $kpi_id
        ), ARRAY_A);

        return ResponseSchema::success($mappings ?? []);
    }

    public function createMapping(WP_REST_Request $request): WP_REST_Response|array
    {
        $kpi_id = $request->get_param('kpi_id');
        $training_id = $request->get_param('training_id');
        $weight = floatval($request->get_param('weight') ?? 0);
        $lag_days = intval($request->get_param('lag_days') ?? 30);

        if (!$kpi_id || !$training_id || $weight <= 0 || $weight > 1) {
            return ResponseSchema::error('invalid_params', 'Invalid params: kpi_id, training_id required, weight 0-1', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_mappings';

        $result = $wpdb->insert(
            $table,
            [
                'id' => wp_generate_uuid4(),
                'kpi_id' => $kpi_id,
                'training_id' => $training_id,
                'weight' => $weight,
                'lag_days' => $lag_days,
                'version' => 1,
                'status' => 'active',
                'created_at' => time(),
            ],
            ['%s', '%s', '%s', '%f', '%d', '%d', '%s', '%d']
        );

        if ($result === false) {
            return ResponseSchema::error('creation_failed', 'Failed to create mapping', 500);
        }

        return ResponseSchema::success(['id' => $wpdb->insert_id], ['status_code' => 201]);
    }

    public function updateMapping(WP_REST_Request $request): WP_REST_Response|array
    {
        $mapping_id = $request->get_param('id');
        $weight = $request->get_param('weight');
        $lag_days = $request->get_param('lag_days');

        if (!$mapping_id) {
            return ResponseSchema::error('invalid_params', 'Mapping ID is required', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_mappings';

        $updates = [];
        if ($weight !== null) $updates['weight'] = floatval($weight);
        if ($lag_days !== null) $updates['lag_days'] = intval($lag_days);

        if (empty($updates)) {
            return ResponseSchema::error('invalid_params', 'No fields to update', 400);
        }

        $result = $wpdb->update(
            $table,
            $updates,
            ['id' => $mapping_id],
            array_fill(0, count($updates), '%s'),
            ['%s']
        );

        return ResponseSchema::success(['updated' => true]);
    }

    public function deleteMapping(WP_REST_Request $request): WP_REST_Response|array
    {
        $mapping_id = $request->get_param('id');

        if (!$mapping_id) {
            return ResponseSchema::error('invalid_params', 'Mapping ID is required', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_mappings';

        $result = $wpdb->update(
            $table,
            ['status' => 'inactive', 'deleted_at' => time()],
            ['id' => $mapping_id],
            ['%s', '%d'],
            ['%s']
        );

        return ResponseSchema::success(['deleted' => true]);
    }
}
