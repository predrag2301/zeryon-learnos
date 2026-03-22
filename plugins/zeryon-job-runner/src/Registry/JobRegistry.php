<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Registry;

/**
 * Registry for job handlers
 */
class JobRegistry
{
    /**
     * @var array<string, string> Mapping of job type to handler class
     */
    private array $handlers = [];

    /**
     * Register a job handler
     *
     * @param string $jobType Job type identifier
     * @param string $handlerClass Fully qualified class name implementing JobInterface
     */
    public function register(string $jobType, string $handlerClass): void
    {
        $this->handlers[$jobType] = $handlerClass;
    }

    /**
     * Resolve a job type to its handler class
     *
     * @param string $jobType Job type identifier
     * @return string Handler class name
     * @throws \RuntimeException If job type not registered
     */
    public function resolve(string $jobType): string
    {
        if (!isset($this->handlers[$jobType])) {
            throw new \RuntimeException("No handler registered for job type: {$jobType}");
        }

        return $this->handlers[$jobType];
    }

    /**
     * Get all registered handlers
     *
     * @return array<string, string> Type => Handler mapping
     */
    public function getAll(): array
    {
        return $this->handlers;
    }

    /**
     * Check if a job type is registered
     *
     * @param string $jobType Job type identifier
     * @return bool
     */
    public function isRegistered(string $jobType): bool
    {
        return isset($this->handlers[$jobType]);
    }
}
