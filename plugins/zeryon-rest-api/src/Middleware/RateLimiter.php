<?php

declare(strict_types=1);

namespace Zeryon\RestApi\Middleware;

use WP_REST_Request;

class RateLimiter
{
    public static function check(WP_REST_Request $request, int $limit = 60, int $window = 60): bool
    {
        $user_id = get_current_user_id();
        if ($user_id === 0) {
            return true;
        }

        $endpoint = $request->get_route();
        $endpoint_hash = substr(md5($endpoint), 0, 8);
        $transient_key = "zeryon_rate_{$user_id}_{$endpoint_hash}";

        $count = intval(get_transient($transient_key));

        if ($count >= $limit) {
            error_log("ZERYON Rate Limit: User {$user_id} exceeded {$limit} requests in {$window}s for {$endpoint}");
            return false;
        }

        set_transient($transient_key, $count + 1, $window);

        return true;
    }
}
