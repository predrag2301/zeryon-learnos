<?php

declare(strict_types=1);

namespace Zeryon\Core\Contracts;

/**
 * Job handler interface
 */
interface JobInterface
{
    /**
     * Get the job type identifier
     *
     * @return string
     */
    public function getType(): string;

    /**
     * Handle the job
     *
     * @param array<string, mixed> $payload The job payload
     * @throws \Exception If job execution fails
     */
    public function handle(array $payload): void;
}
