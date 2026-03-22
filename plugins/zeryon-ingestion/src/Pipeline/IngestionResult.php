<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

/**
 * Result of an ingestion pipeline run
 */
class IngestionResult
{
    /**
     * @var int Number of records fetched from external system
     */
    public int $fetched = 0;

    /**
     * @var int Number of records that passed validation
     */
    public int $valid = 0;

    /**
     * @var int Number of records skipped (duplicate or unresolved reference)
     */
    public int $skipped = 0;

    /**
     * @var int Number of records that failed processing
     */
    public int $failed = 0;

    /**
     * @var string Status: SUCCESS, PARTIAL, or FAILED
     */
    public string $status = 'PENDING';

    /**
     * @var array<string> Error messages
     */
    public array $errors = [];

    /**
     * Determine overall status based on results
     *
     * @return string
     */
    public function determineStatus(): string
    {
        if ($this->failed > 0) {
            return 'PARTIAL';
        }

        if ($this->valid > 0 && $this->skipped === 0) {
            return 'SUCCESS';
        }

        if ($this->valid > 0) {
            return 'PARTIAL';
        }

        return 'FAILED';
    }
}
