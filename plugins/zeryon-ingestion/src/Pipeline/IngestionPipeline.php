<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

use Zeryon\Ingestion\Adapters\AdapterInterface;
use Zeryon\DataStore\Repositories\UserRepository;
use Zeryon\DataStore\Repositories\KpiDefinitionRepository;
use Zeryon\DataStore\Repositories\IngestionLogRepository;
use Zeryon\EventStore\Events\KpiExternalDataIngestedEvent;
use Zeryon\EventStore\EventStore;

/**
 * Orchestrates KPI data ingestion from external systems
 */
class IngestionPipeline
{
    private AdapterInterface $adapter;
    private UserRepository $userRepository;
    private KpiDefinitionRepository $kpiRepository;
    private IngestionLogRepository $ingestionLogRepository;
    private EventStore $eventStore;
    private DataValidator $validator;
    private DataNormalizer $normalizer;
    private IdempotencyChecker $idempotencyChecker;

    public function __construct(
        UserRepository $userRepository,
        KpiDefinitionRepository $kpiRepository,
        IngestionLogRepository $ingestionLogRepository,
        EventStore $eventStore
    ) {
        $this->userRepository = $userRepository;
        $this->kpiRepository = $kpiRepository;
        $this->ingestionLogRepository = $ingestionLogRepository;
        $this->eventStore = $eventStore;
        $this->validator = new DataValidator();
        $this->normalizer = new DataNormalizer();
        $this->idempotencyChecker = new IdempotencyChecker($userRepository);
    }

    /**
     * Run the ingestion pipeline
     *
     * @param AdapterInterface $adapter The adapter to fetch data from
     * @param string $batchId Unique batch ID for this ingestion run
     * @return IngestionResult
     */
    public function run(AdapterInterface $adapter, string $batchId): IngestionResult
    {
        $this->adapter = $adapter;
        $sourceSystem = $adapter->getSourceSystem();
        $result = new IngestionResult();

        try {
            // Determine fetch window
            $lastIngestionKey = 'zeryon_last_ingestion_' . $sourceSystem;
            $lastIngestion = (int) get_option($lastIngestionKey, 0);
            $fromTimestamp = $lastIngestion ?: (time() - 86400); // Default to last 24 hours
            $toTimestamp = time();

            // Get all WP user emails
            $wpUsers = get_users(['fields' => ['ID', 'user_email']]);
            $userEmails = [];
            $wpUserMap = []; // email => wp_user_id

            foreach ($wpUsers as $user) {
                $userEmails[] = $user->user_email;
                $wpUserMap[$user->user_email] = (int) $user->ID;
            }

            if (empty($userEmails)) {
                $result->status = 'SUCCESS';
                return $result;
            }

            // Fetch data from adapter
            $fetchedRecords = $adapter->fetchKpiData($userEmails, $fromTimestamp, $toTimestamp);
            $result->fetched = count($fetchedRecords);

            // Process each record
            foreach ($fetchedRecords as $record) {
                try {
                    // Validate
                    $validationResult = $this->validator->validate($record);
                    if (!$validationResult->isValid()) {
                        $result->failed++;
                        $result->errors[] = 'Record ' . json_encode($record) . ': ' . implode(', ', $validationResult->getErrors());
                        continue;
                    }

                    $result->valid++;

                    // Resolve user email to ZERYON user ID
                    $email = $record['user_email'];
                    $wpUserId = $wpUserMap[$email] ?? null;
                    if (!$wpUserId) {
                        $result->skipped++;
                        continue;
                    }

                    $zeryonUser = $this->userRepository->findByWpUserId($wpUserId);
                    if (!$zeryonUser) {
                        // Create new user
                        $zeryonUserId = $this->userRepository->create($wpUserId);
                    } else {
                        $zeryonUserId = $zeryonUser['id'];
                    }

                    // Resolve KPI code to KPI ID
                    $kpiCode = $record['kpi_code'];
                    $kpiDef = $this->resolveKpiCode($kpiCode);
                    if (!$kpiDef) {
                        $result->skipped++;
                        continue;
                    }

                    $kpiId = $kpiDef['id'];

                    // Check idempotency
                    $testKey = hash('sha256', implode('|', [
                        $zeryonUserId,
                        $kpiId,
                        $record['measured_at'],
                        $sourceSystem,
                    ]));

                    if ($this->idempotencyChecker->exists($testKey)) {
                        $result->skipped++;
                        continue;
                    }

                    // Normalize
                    $normalizedRecord = $this->normalizer->normalize(
                        $record,
                        $zeryonUserId,
                        $kpiId,
                        $batchId,
                        $sourceSystem
                    );

                    // Insert to database
                    $this->insertExternalKpiData($normalizedRecord);

                    // Emit event
                    $event = KpiExternalDataIngestedEvent::create(
                        $zeryonUserId,
                        $kpiId,
                        (float) $record['raw_value'],
                        (int) $record['measured_at'],
                        $sourceSystem,
                        $batchId,
                        $testKey
                    );

                    $this->eventStore->append($event);
                } catch (Throwable $e) {
                    $result->failed++;
                    $result->errors[] = 'Record processing error: ' . $e->getMessage();
                    error_log('[ZERYON][Ingestion] ' . $e->getMessage());
                }
            }

            // Write ingestion log
            $this->ingestionLogRepository->insert([
                'source_system'     => $sourceSystem,
                'batch_id'          => $batchId,
                'fetched_count'     => $result->fetched,
                'valid_count'       => $result->valid,
                'skipped_count'     => $result->skipped,
                'failed_count'      => $result->failed,
                'status'            => $result->determineStatus(),
                'started_at'        => $fromTimestamp,
                'completed_at'      => time(),
            ]);

            // Update last ingestion time
            update_option($lastIngestionKey, time());

            $result->status = $result->determineStatus();
        } catch (Throwable $e) {
            $result->status = 'FAILED';
            $result->errors[] = $e->getMessage();
            error_log('[ZERYON][Ingestion] Pipeline error: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Resolve KPI code to KPI definition
     *
     * @param string $kpiCode KPI code
     * @return array|null KPI definition or null if not found
     */
    private function resolveKpiCode(string $kpiCode): ?array
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_kpi_definitions';

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE kpi_code = %s AND is_active = 1 LIMIT 1",
                $kpiCode
            ),
            ARRAY_A
        );
    }

    /**
     * Insert external KPI data record
     *
     * @param array<string, mixed> $record Normalized record
     */
    private function insertExternalKpiData(array $record): void
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_external_kpi_data';

        $wpdb->insert($table, $record, [
            '%s', // id
            '%s', // idempotency_key
            '%s', // user_id
            '%s', // kpi_id
            '%f', // raw_value
            '%d', // measured_at
            '%s', // source_system
            '%s', // ingestion_batch
            '%s', // created_at
        ]);
    }
}
