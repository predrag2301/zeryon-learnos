<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Config;

use Zeryon\Ingestion\Adapters\AdapterInterface;
use Zeryon\Ingestion\Adapters\GenericApiCrmAdapter;
use Zeryon\Ingestion\Adapters\CsvHrAdapter;

/**
 * Validates and instantiates external integration adapters
 */
class IntegrationConfigSchema
{
    private const ADAPTER_TYPES = [
        'generic_api_crm' => GenericApiCrmAdapter::class,
        'csv_hr'          => CsvHrAdapter::class,
    ];

    /**
     * Validate configuration for a specific adapter type
     *
     * @param array<string, mixed> $config Configuration array
     * @param string $adapterType Adapter type identifier
     * @return bool True if valid
     */
    public function validate(array $config, string $adapterType): bool
    {
        return match ($adapterType) {
            'generic_api_crm' => $this->validateGenericApiCrm($config),
            'csv_hr'          => $this->validateCsvHr($config),
            default           => false,
        };
    }

    /**
     * Get adapter instance for the specified type and config
     *
     * @param string $adapterType Adapter type identifier
     * @param array<string, mixed> $config Configuration array
     * @return AdapterInterface The instantiated adapter
     * @throws InvalidArgumentException If type is unsupported or config is invalid
     */
    public function getAdapterInstance(string $adapterType, array $config): AdapterInterface
    {
        if (!isset(self::ADAPTER_TYPES[$adapterType])) {
            throw new \InvalidArgumentException("Unsupported adapter type: {$adapterType}");
        }

        if (!$this->validate($config, $adapterType)) {
            throw new \InvalidArgumentException("Invalid configuration for adapter type: {$adapterType}");
        }

        $className = self::ADAPTER_TYPES[$adapterType];
        return new $className($config);
    }

    /**
     * Validate generic API CRM configuration
     *
     * @param array<string, mixed> $config Configuration array
     * @return bool
     */
    private function validateGenericApiCrm(array $config): bool
    {
        if (empty($config['endpoint_url']) || !is_string($config['endpoint_url'])) {
            return false;
        }

        if (empty($config['api_key']) || !is_string($config['api_key'])) {
            return false;
        }

        return true;
    }

    /**
     * Validate CSV HR configuration
     *
     * @param array<string, mixed> $config Configuration array
     * @return bool
     */
    private function validateCsvHr(array $config): bool
    {
        if (empty($config['file_path']) || !is_string($config['file_path'])) {
            return false;
        }

        if (!file_exists($config['file_path']) || !is_readable($config['file_path'])) {
            return false;
        }

        return true;
    }
}
