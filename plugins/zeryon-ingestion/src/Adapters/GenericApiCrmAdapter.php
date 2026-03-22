<?php

declare(strict_types=1);

namespace Zeryon\Ingestion\Adapters;

/**
 * Generic HTTP API-based CRM adapter
 */
class GenericApiCrmAdapter extends CrmAdapter
{
    /**
     * Fetch KPI data from API endpoint
     *
     * @param array<string> $userEmailList List of user emails
     * @param int $fromTimestamp Start timestamp
     * @param int $toTimestamp End timestamp
     * @return array<array{user_email: string, kpi_code: string, raw_value: float, measured_at: int}>
     */
    public function fetchKpiData(array $userEmailList, int $fromTimestamp, int $toTimestamp): array
    {
        $endpoint = $this->getConfig('endpoint_url');
        $apiKey = $this->getConfig('api_key');
        $kpiFieldMap = $this->getConfig('kpi_field_map', []);

        if (!$endpoint || !$apiKey) {
            return [];
        }

        // Parse field map if it's a JSON string
        if (is_string($kpiFieldMap)) {
            $kpiFieldMap = json_decode($kpiFieldMap, true) ?: [];
        }

        $results = [];

        foreach ($userEmailList as $email) {
            $url = add_query_arg([
                'email'     => $email,
                'from'      => date('Y-m-d', $fromTimestamp),
                'to'        => date('Y-m-d', $toTimestamp),
                'api_key'   => $apiKey,
            ], $endpoint);

            $response = wp_remote_get($url, [
                'timeout' => 30,
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            if (is_wp_error($response)) {
                error_log('[ZERYON][Ingestion][GenericApiCrm] Request error for ' . $email . ': ' . $response->get_error_message());
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!is_array($data)) {
                continue;
            }

            // Map fields according to kpi_field_map
            foreach ($data as $record) {
                foreach ($kpiFieldMap as $apiField => $kpiCode) {
                    if (isset($record[$apiField])) {
                        $results[] = [
                            'user_email'  => $email,
                            'kpi_code'    => $kpiCode,
                            'raw_value'   => (float) $record[$apiField],
                            'measured_at' => time(),
                        ];
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Test connection to API endpoint
     *
     * @return bool
     */
    public function testConnection(): bool
    {
        $endpoint = $this->getConfig('endpoint_url');
        $apiKey = $this->getConfig('api_key');

        if (!$endpoint || !$apiKey) {
            return false;
        }

        $response = wp_remote_head($endpoint, [
            'timeout' => 10,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        return $code === 200;
    }

    /**
     * Get the source system identifier
     *
     * @return string
     */
    public function getSourceSystem(): string
    {
        return 'generic_api_crm';
    }
}
