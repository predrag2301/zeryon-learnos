<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Schemas;

use WP_REST_Response;
use WP_Error;

class ResponseSchema
{
    public static function success(mixed $data, array $meta = []): WP_REST_Response
    {
        $default_meta = [
            'version' => '1.0.0',
            'timestamp' => time(),
        ];

        $response_data = [
            'success' => true,
            'data' => $data,
            'meta' => array_merge($default_meta, $meta),
        ];

        return new WP_REST_Response($response_data, 200);
    }

    public static function error(string $code, string $message, int $status = 400): WP_Error
    {
        return new WP_Error(
            'zeryon_' . $code,
            $message,
            ['status' => $status]
        );
    }

    public static function paginated(
        array $items,
        int $total,
        int $page,
        int $perPage
    ): WP_REST_Response {
        $totalPages = ceil($total / $perPage);

        $data = [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];

        return self::success($data, ['pagination' => true]);
    }
}
