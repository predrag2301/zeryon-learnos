<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

/**
 * Result of data validation
 */
class ValidationResult
{
    /**
     * @var bool Whether validation passed
     */
    private bool $valid;

    /**
     * @var array<string> Validation error messages
     */
    private array $errors;

    private function __construct(bool $valid, array $errors = [])
    {
        $this->valid = $valid;
        $this->errors = $errors;
    }

    /**
     * Check if validation passed
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->valid;
    }

    /**
     * Get validation error messages
     *
     * @return array<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Create a valid result
     *
     * @return self
     */
    public static function valid(): self
    {
        return new self(true, []);
    }

    /**
     * Create an invalid result with errors
     *
     * @param array<string> $errors Error messages
     * @return self
     */
    public static function invalid(array $errors): self
    {
        return new self(false, $errors);
    }
}
