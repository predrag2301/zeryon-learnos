<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

/**
 * Validates ingested KPI records
 */
class DataValidator
{
    private const MAX_AGE_SECONDS = 63072000; // 2 years

    /**
     * Validate a single KPI data record
     *
     * @param array<string, mixed> $record Record to validate
     * @return ValidationResult
     */
    public function validate(array $record): ValidationResult
    {
        $errors = [];

        // Validate user_email
        $email = $record['user_email'] ?? '';
        if (empty($email) || !is_email($email)) {
            $errors[] = 'Invalid or missing user_email';
        }

        // Validate kpi_code
        $kpiCode = $record['kpi_code'] ?? '';
        if (empty($kpiCode) || !is_string($kpiCode)) {
            $errors[] = 'Invalid or missing kpi_code';
        }

        // Validate raw_value
        $rawValue = $record['raw_value'] ?? null;
        if (!is_numeric($rawValue)) {
            $errors[] = 'raw_value must be numeric';
        }

        // Validate measured_at
        $measuredAt = $record['measured_at'] ?? null;
        if (!is_int($measuredAt) || $measuredAt <= 0) {
            $errors[] = 'measured_at must be a positive integer (UNIX timestamp)';
        } elseif ($measuredAt > time()) {
            $errors[] = 'measured_at cannot be in the future';
        } elseif ((time() - $measuredAt) > self::MAX_AGE_SECONDS) {
            $errors[] = 'measured_at is older than 2 years';
        }

        if (!empty($errors)) {
            return ValidationResult::invalid($errors);
        }

        return ValidationResult::valid();
    }
}
