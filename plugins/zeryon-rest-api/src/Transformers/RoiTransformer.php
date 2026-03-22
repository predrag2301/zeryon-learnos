<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Transformers;

class RoiTransformer
{
    public static function transform(
        array $roiResult,
        array $costComponents,
        array $benefitComponents
    ): array {
        $roi_percentage = isset($roiResult['roi_result']['roi_percentage'])
            ? round($roiResult['roi_result']['roi_percentage'], 2)
            : 0;

        $total_cost_eur = floatval($roiResult['roi_result']['total_cost_eur'] ?? 0);
        $total_benefit_eur = floatval($roiResult['roi_result']['total_benefit_eur'] ?? 0);
        $included_users = intval($roiResult['roi_result']['included_users'] ?? 0);
        $excluded_users = intval($roiResult['roi_result']['excluded_users'] ?? 0);
        $computed_at = intval($roiResult['roi_result']['computed_at'] ?? time());

        $cost_breakdown = [];
        foreach ($costComponents as $component) {
            $cost_breakdown[] = [
                'type' => $component['cost_type'] ?? 'unknown',
                'amount_eur' => floatval($component['amount_eur'] ?? 0),
            ];
        }

        $benefit_breakdown_map = [];
        foreach ($benefitComponents as $component) {
            $kpi_id = $component['kpi_id'] ?? 'unknown';
            if (!isset($benefit_breakdown_map[$kpi_id])) {
                $benefit_breakdown_map[$kpi_id] = [
                    'kpi_id' => $kpi_id,
                    'total_benefit_eur' => 0,
                    'avg_delta_raw' => 0,
                    'user_count' => 0,
                ];
            }
            $benefit_breakdown_map[$kpi_id]['total_benefit_eur'] += floatval($component['amount_eur'] ?? 0);
            $benefit_breakdown_map[$kpi_id]['avg_delta_raw'] += floatval($component['delta_raw'] ?? 0);
            $benefit_breakdown_map[$kpi_id]['user_count'] += 1;
        }

        $benefit_breakdown = array_values($benefit_breakdown_map);
        foreach ($benefit_breakdown as &$item) {
            if ($item['user_count'] > 0) {
                $item['avg_delta_raw'] = round($item['avg_delta_raw'] / $item['user_count'], 4);
            }
        }

        return [
            'roi_percentage' => $roi_percentage,
            'total_cost_eur' => round($total_cost_eur, 2),
            'total_benefit_eur' => round($total_benefit_eur, 2),
            'included_users' => $included_users,
            'excluded_users' => $excluded_users,
            'computed_at_human' => gmdate('Y-m-d H:i:s', $computed_at),
            'cost_breakdown' => $cost_breakdown,
            'benefit_breakdown' => $benefit_breakdown,
        ];
    }
}
