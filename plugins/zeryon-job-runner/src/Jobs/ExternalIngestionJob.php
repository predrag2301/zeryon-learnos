<?php

declare(strict_types=1);

namespace Zeryon\JobRunner\Jobs;

use Zeryon\Ingestion\Config\IntegrationConfigSchema;
use Zeryon\Ingestion\Pipeline\IngestionPipeline;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\DataStore\Repositories\IngestionLogRepository;
use Zeryon\EventStore\EventStore;

/**
 * Executes external data ingestion from CRM/HR systems
 */
class ExternalIngestionJob extends AbstractJob
{
    public function getType(): string
    {
        return 'external_ingestion';
    }

    /**
     * Handle external data ingestion
     *
     * Payload structure:
     * {
     *   "source_system": "csv_hr|generic_api_crm",
     *   "config": {
     *     "endpoint_url": "...",
     *     "api_key": "...",
     *     OR
     *     "file_path": "..."
     *   }
     * }
     *
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload): void
    {
        try {
            $sourceSystem = $payload['source_system'] ?? null;
            $config = $payload['config'] ?? [];

            if (!$sourceSystem || !is_array($config)) {
                throw new \InvalidArgumentException('Missing or invalid source_system or config');
            }

            // Validate and instantiate adapter
            $configSchema = new IntegrationConfigSchema();
            $adapter = $configSchema->getAdapterInstance($sourceSystem, $config);

            // Test connection
            if (!$adapter->testConnection()) {
                throw new \RuntimeException("Failed to connect to {$sourceSystem}");
            }

            // Get repositories from container
            $userRepository = $this->getRepository(UserRepository::class);
            $kpiRepository = $this->getRepository(KpiDefinitionRepository::class);
            $ingestionLogRepository = $this->getRepository(IngestionLogRepository::class);
            $eventStore = $this->getRepository(EventStore::class);

            // Create pipeline
            $pipeline = new IngestionPipeline(
                $userRepository,
                $kpiRepository,
                $ingestionLogRepository,
                $eventStore
            );

            // Generate batch ID
            $batchId = wp_generate_uuid4() ?: bin2hex(random_bytes(16));

            // Run pipeline
            $result = $pipeline->run($adapter, $batchId);

            // Log result
            $this->logInfo(
                "Ingestion from {$sourceSystem} completed. "
                . "Fetched: {$result->fetched}, Valid: {$result->valid}, "
                . "Skipped: {$result->skipped}, Failed: {$result->failed}. "
                . "Status: {$result->status}"
            );

            if (!empty($result->errors)) {
                foreach ($result->errors as $error) {
                    $this->logError($error);
                }
            }
        } catch (Throwable $e) {
            $this->logError('Error in external ingestion', $e);
            throw $e;
        }
    }
}
