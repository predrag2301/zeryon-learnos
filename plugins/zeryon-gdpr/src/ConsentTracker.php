<?php

declare(strict_types=1);

namespace Zeryon\Gdpr;

class ConsentTracker
{
    public static function recordConsent(int $wpUserId, string $purpose, bool $granted): void
    {
        $key = 'zeryon_consent_' . $purpose;
        $value = json_encode([
            'granted' => $granted,
            'recorded_at' => time(),
        ]);

        update_user_meta($wpUserId, $key, $value);
    }

    public static function hasConsent(int $wpUserId, string $purpose): bool
    {
        $key = 'zeryon_consent_' . $purpose;
        $value = get_user_meta($wpUserId, $key, true);

        if (!$value) {
            return false;
        }

        $decoded = json_decode($value, true);
        return $decoded['granted'] ?? false;
    }

    public static function revokeConsent(int $wpUserId, string $purpose): void
    {
        $key = 'zeryon_consent_' . $purpose;
        $value = json_encode([
            'granted' => false,
            'recorded_at' => time(),
        ]);

        update_user_meta($wpUserId, $key, $value);
    }

    /**
     * Check if consent has been recorded for a purpose
     *
     * @param int $wpUserId
     * @param string $purpose
     * @return bool True if consent has been recorded (either granted or denied), false if never set
     */
    public static function isConsentRecorded(int $wpUserId, string $purpose): bool
    {
        $key = 'zeryon_consent_' . $purpose;
        $value = get_user_meta($wpUserId, $key, true);
        return !empty($value);
    }
}
