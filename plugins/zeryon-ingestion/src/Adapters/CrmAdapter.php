<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Adapters;

/**
 * Abstract base for CRM adapters
 */
abstract class CrmAdapter implements AdapterInterface
{
    /**
     * @var array<string, mixed> Configuration for the CRM adapter
     */
    protected array $config;

    /**
     * Constructor
     *
     * @param array<string, mixed> $config Configuration array
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Get a configuration value
     *
     * @param string $key Configuration key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed Configuration value
     */
    protected function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }
}
