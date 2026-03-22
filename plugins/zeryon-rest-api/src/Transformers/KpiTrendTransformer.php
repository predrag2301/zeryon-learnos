<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Transformers;

class KpiTrendTransformer
{
    public static function transform(array $trends): array
    {
        $grouped = [];

        foreach ($trends as $trend) {
            $kpi_id = $trend['kpi_id'] ?? 'unknown';

            if (!isset($grouped[$kpi_id])) {
                $grouped[$kpi_id] = [
                    'kpi_id' => $kpi_id,
                    'kpi_name' => $trend['kpi_name'] ?? 'Unknown KPI',
                    'data_points' => [],
                ];
            }

            $grouped[$kpi_id]['data_points'][] = [
                'period_start' => $trend['period_start'] ?? 0,
                'avg_baseline' => round(floatval($trend['avg_baseline'] ?? 0), 4),
                'avg_post_lag' => round(floatval($trend['avg_post_lag'] ?? 0), 4),
                'avg_delta' => round(floatval($trend['avg_delta'] ?? 0), 4),
            ];
        }

        return array_values($grouped);
    }
}
