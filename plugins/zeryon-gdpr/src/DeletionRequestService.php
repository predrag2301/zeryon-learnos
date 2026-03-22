<?php

declare(strict_types=1);

namespace Zeryon\Gdpr;

class DeletionRequestService
{
    public function createRequest(int $wpUserId): string
    {
        global $wpdb;

        $user = get_user_by('id', $wpUserId);
        if (!$user) {
            throw new \Exception("User {$wpUserId} not found");
        }

        $table = $wpdb->prefix . 'zeryon_deletion_requests';
        $request_id = wp_generate_uuid4();

        $result = $wpdb->insert(
            $table,
            [
                'id' => $request_id,
                'wp_user_id' => $wpUserId,
                'status' => 'pending',
                'created_at' => time(),
            ],
            ['%s', '%d', '%s', '%d']
        );

        if ($result === false) {
            throw new \Exception('Failed to create deletion request');
        }

        GdprAuditLog::log('deletion_request_created', $request_id, "User {$wpUserId}");

        return $request_id;
    }

    public function processRequest(string $requestId): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'zeryon_deletion_requests';

        $request = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %s",
            $requestId
        ), ARRAY_A);

        if (!$request) {
            throw new \Exception("Deletion request {$requestId} not found");
        }

        if ($request['status'] !== 'pending') {
            throw new \Exception("Deletion request {$requestId} is not pending");
        }

        $wp_user_id = intval($request['wp_user_id']);

        $table_users = $wpdb->prefix . 'zeryon_users';
        $zeryon_user = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$table_users} WHERE wp_user_id = %d",
            $wp_user_id
        ), ARRAY_A);

        if (!$zeryon_user) {
            $wpdb->update($table, ['status' => 'completed'], ['id' => $requestId], ['%s'], ['%s']);
            GdprAuditLog::log('erasure_completed', $requestId, "No ZERYON user found for WP user {$wp_user_id}");
            return;
        }

        $wpdb->update($table, ['status' => 'processing'], ['id' => $requestId], ['%s'], ['%s']);

        try {
            AnonymizationEngine::anonymize($zeryon_user['id']);

            $wpdb->update(
                $table,
                ['status' => 'completed', 'completed_at' => time()],
                ['id' => $requestId],
                ['%s', '%d'],
                ['%s']
            );

            GdprAuditLog::log('erasure_completed', $requestId, "Anonymized user {$zeryon_user['id']}");
        } catch (\Exception $e) {
            $wpdb->update(
                $table,
                ['status' => 'failed', 'error_message' => $e->getMessage()],
                ['id' => $requestId],
                ['%s', '%s'],
                ['%s']
            );

            GdprAuditLog::log('erasure_failed', $requestId, $e->getMessage());

            throw $e;
        }
    }
}
