<?php

declare(strict_types=1);

namespace Zeryon\Gdpr;

class RetentionPolicyService
{
    public static function enforce(): void
    {
        global $wpdb;

        $table_policies = $wpdb->prefix . 'zeryon_retention_policies';

        $policies = $wpdb->get_results(
            "SELECT id, table_name, retention_days FROM {$table_policies} WHERE active = 1",
            ARRAY_A
        );

        if (empty($policies)) {
            $policies = self::getDefaultPolicies();
        }

        foreach ($policies as $policy) {
            $table_name = $policy['table_name'];
            $retention_days = intval($policy['retention_days']);
            $cutoff = time() - ($retention_days * 86400);

            $table = $wpdb->prefix . $table_name;

            $deleted_count = $wpdb->query($wpdb->prepare(
                "DELETE FROM {$table} WHERE created_at < %d",
                $cutoff
            ));

            if ($deleted_count > 0) {
                GdprAuditLog::log(
                    'retention_cleanup',
                    $table_name,
                    "Deleted {$deleted_count} records older than {$retention_days} days"
                );
            }
        }
    }

    public static function getDefaultPolicies(): array
    {
        return [
            [
                'table_name' => 'zeryon_training_events',
                'retention_days' => 1825,
            ],
            [
                'table_name' => 'zeryon_kpi_snapshots',
                'retention_days' => 1825,
            ],
            [
                'table_name' => 'zeryon_roi_results',
                'retention_days' => 2555,
            ],
            [
                'table_name' => 'zeryon_audit_log',
                'retention_days' => 2555,
            ],
            [
                'table_name' => 'zeryon_ingestion_log',
                'retention_days' => 365,
            ],
        ];
    }

    public static function seedDefaultPolicies(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_retention_policies';

        $existing = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        if ($existing > 0) {
            return;
        }

        $policies = self::getDefaultPolicies();

        foreach ($policies as $policy) {
            $wpdb->insert(
                $table,
                [
                    'id' => wp_generate_uuid4(),
                    'table_name' => $policy['table_name'],
                    'retention_days' => $policy['retention_days'],
                    'active' => 1,
                    'created_at' => time(),
                ],
                ['%s', '%s', '%d', '%d', '%d']
            );
        }
    }
}
