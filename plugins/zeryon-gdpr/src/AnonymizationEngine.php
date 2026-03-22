<?php

declare(strict_types=1);

namespace Zeryon\Gdpr;

class AnonymizationEngine
{
    public static function anonymize(string $zeryonUserId): void
    {
        global $wpdb;

        $anonymized_token = self::generateAnonymizedToken($zeryonUserId);

        $wpdb->query('START TRANSACTION');

        try {
            $table_users = $wpdb->prefix . 'zeryon_users';
            $hashed_id = hash('sha256', 'anonymized_' . $zeryonUserId);

            $wpdb->update(
                $table_users,
                [
                    'wp_user_id' => $hashed_id,
                    'department_id' => null,
                    'team_id' => null,
                    'salary_band' => null,
                    'anonymized_at' => time(),
                ],
                ['id' => $zeryonUserId],
                ['%s', '%s', '%s', '%s', '%d'],
                ['%s']
            );

            $table_events = $wpdb->prefix . 'zeryon_training_events';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_events} SET user_id = %s WHERE user_id = %s",
                $anonymized_token,
                $zeryonUserId
            ));

            $table_snapshots = $wpdb->prefix . 'zeryon_kpi_snapshots';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_snapshots} SET user_id = %s WHERE user_id = %s",
                $anonymized_token,
                $zeryonUserId
            ));

            $table_benefit = $wpdb->prefix . 'zeryon_roi_benefit_components';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_benefit} SET user_id = %s WHERE user_id = %s",
                $anonymized_token,
                $zeryonUserId
            ));

            $table_cost = $wpdb->prefix . 'zeryon_roi_cost_components';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_cost} SET user_id = %s WHERE user_id = %s AND user_id IS NOT NULL",
                $anonymized_token,
                $zeryonUserId
            ));

            $table_cohort = $wpdb->prefix . 'zeryon_cohort_members';
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$table_cohort} WHERE user_id = %s",
                $zeryonUserId
            ));

            $table_external = $wpdb->prefix . 'zeryon_external_kpi_data';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_external} SET user_id = %s WHERE user_id = %s",
                $anonymized_token,
                $zeryonUserId
            ));

            $wpdb->query('COMMIT');
        } catch (\Exception $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
    }

    public static function generateAnonymizedToken(string $zeryonUserId): string
    {
        return 'anon_' . substr(
            hash('sha256', 'zeryon_anon_' . $zeryonUserId),
            0,
            16
        );
    }
}
