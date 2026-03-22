<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\Core\Contracts\JobInterface;

/**
 * Base class for all job handlers
 */
abstract class AbstractJob implements JobInterface
{
    /**
     * Get the job type
     *
     * @return string
     */
    abstract public function getType(): string;

    /**
     * Handle the job
     *
     * @param array<string, mixed> $payload
     * @throws \Exception
     */
    abstract public function handle(array $payload): void;

    /**
     * Get a repository from the container
     *
     * @param string $class Fully qualified class name
     * @return object
     * @throws \RuntimeException
     */
    protected function getRepository(string $class): object
    {
        $container = $GLOBALS['zeryon_container'] ?? null;
        if (!$container) {
            throw new \RuntimeException('ZERYON container not available');
        }

        return $container->get($class);
    }

    /**
     * Log an info message
     *
     * @param string $msg Message
     */
    protected function logInfo(string $msg): void
    {
        error_log('[ZERYON][' . $this->getType() . '] ' . $msg);
    }

    /**
     * Log an error message
     *
     * @param string $msg Message
     * @param Throwable|null $e Exception (optional)
     */
    protected function logError(string $msg, Throwable $e = null): void
    {
        $message = '[ZERYON][' . $this->getType() . '] ' . $msg;
        if ($e) {
            $message .= ': ' . $e->getMessage();
        }
        error_log($message);
    }
}
