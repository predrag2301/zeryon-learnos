<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Pipeline;

use Zeryon\DataStore\Repositories\AbstractRepository;

/**
 * Checks for duplicate records using idempotency keys
 */
class IdempotencyChecker
{
    private AbstractRepository $repository;

    public function __construct(AbstractRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Check if an external KPI data record with this key already exists
     *
     * @param string $idempotencyKey Idempotency key
     * @return bool
     */
    public function exists(string $idempotencyKey): bool
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_external_kpi_data';

        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE idempotency_key = %s LIMIT 1",
            $idempotencyKey
        ));

        return !empty($result);
    }

    /**
     * Check if a training event with this key already exists
     *
     * @param string $idempotencyKey Idempotency key
     * @return bool
     */
    public function existsInTrainingEvents(string $idempotencyKey): bool
    {
        global $wpdb;
        $table = $wpdb->prefix . 'zeryon_training_events';

        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE idempotency_key = %s LIMIT 1",
            $idempotencyKey
        ));

        return !empty($result);
    }
}
