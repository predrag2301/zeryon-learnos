<?php

declare(strict_types=1);

namespace Zeryon\KpiEngine;

use Zeryon\KpiEngine\Exceptions\KpiFormulaException;

/**
 * Evaluates KPI formulas on data records
 */
class KpiFormulaEvaluator
{
    /**
     * Evaluate a formula against data records
     *
     * @param array<array<string, mixed>> $records Records sorted DESC by measured_at
     * @param array<string, mixed> $formula Formula definition with 'type' and optional parameters
     * @return float The computed value
     * @throws KpiFormulaException
     */
    public function evaluate(array $records, array $formula): float
    {
        if (empty($records)) {
            throw new KpiFormulaException('No records to evaluate');
        }

        $type = $formula['type'] ?? '';

        switch ($type) {
            case 'latest':
                return $this->evaluateLatest($records);
            case 'average':
                return $this->evaluateAverage($records);
            case 'sum':
                return $this->evaluateSum($records);
            case 'ratio':
                return $this->evaluateRatio($records, $formula);
            default:
                throw new KpiFormulaException("Unknown formula type: {$type}");
        }
    }

    /**
     * Latest: return most recent value
     *
     * @param array<array<string, mixed>> $records
     * @return float
     */
    private function evaluateLatest(array $records): float
    {
        return (float) ($records[0]['raw_value'] ?? 0.0);
    }

    /**
     * Average: return mean of all values
     *
     * @param array<array<string, mixed>> $records
     * @return float
     */
    private function evaluateAverage(array $records): float
    {
        if (empty($records)) {
            return 0.0;
        }

        $values = array_map(fn($r) => (float) ($r['raw_value'] ?? 0.0), $records);
        return array_sum($values) / count($values);
    }

    /**
     * Sum: return sum of all values
     *
     * @param array<array<string, mixed>> $records
     * @return float
     */
    private function evaluateSum(array $records): float
    {
        $values = array_map(fn($r) => (float) ($r['raw_value'] ?? 0.0), $records);
        return array_sum($values);
    }

    /**
     * Ratio: sum numerator / sum denominator
     *
     * @param array<array<string, mixed>> $records
     * @param array<string, mixed> $formula
     * @return float
     * @throws KpiFormulaException
     */
    private function evaluateRatio(array $records, array $formula): float
    {
        $numeratorField = $formula['numerator_field'] ?? '';
        $denominatorField = $formula['denominator_field'] ?? '';

        if (!$numeratorField || !$denominatorField) {
            throw new KpiFormulaException('Ratio formula requires numerator_field and denominator_field');
        }

        $numeratorSum = 0.0;
        $denominatorSum = 0.0;

        foreach ($records as $record) {
            $numeratorSum += (float) ($record[$numeratorField] ?? 0.0);
            $denominatorSum += (float) ($record[$denominatorField] ?? 0.0);
        }

        if ($denominatorSum == 0.0) {
            throw new KpiFormulaException('Division by zero in ratio formula');
        }

        return $numeratorSum / $denominatorSum;
    }

    /**
     * Validate a formula definition
     *
     * @param array<string, mixed> $formula
     * @return bool
     */
    public function validateFormula(array $formula): bool
    {
        if (empty($formula['type'])) {
            return false;
        }

        $type = $formula['type'];
        $supported = ['latest', 'average', 'sum', 'ratio'];

        if (!in_array($type, $supported, true)) {
            return false;
        }

        if ($type === 'ratio') {
            if (empty($formula['numerator_field']) || empty($formula['denominator_field'])) {
                return false;
            }
        }

        return true;
    }
}
