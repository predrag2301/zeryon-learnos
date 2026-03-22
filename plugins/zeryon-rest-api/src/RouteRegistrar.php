<?php

declare(strict_types=1);

namespace Zeryon\RestApi;

use Zeryon\RestApi\Controllers\{DashboardController, TrainingController, RoiController, KpiController, CohortController, ConfigController};
use Zeryon\RestApi\Middleware\AuthMiddleware;
use WP_REST_Request;

class RouteRegistrar
{
    private const NAMESPACE = 'zeryon/v1';

    public static function register(): void
    {
        $instance = new self();
        $instance->registerDashboardRoutes();
        $instance->registerTrainingRoutes();
        $instance->registerKpiRoutes();
        $instance->registerConfigRoutes();
    }

    private function registerDashboardRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/dashboard/overview', [
            'methods' => 'GET',
            'callback' => [DashboardController::class, 'overview'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);
    }

    private function registerTrainingRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/training', [
            'methods' => 'GET',
            'callback' => [TrainingController::class, 'index'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/training/(?P<id>[^/]+)/roi', [
            'methods' => 'GET',
            'callback' => [RoiController::class, 'show'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/training/(?P<id>[^/]+)/kpi-trends', [
            'methods' => 'GET',
            'callback' => [KpiController::class, 'trends'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/training/(?P<id>[^/]+)/cohort', [
            'methods' => 'GET',
            'callback' => [CohortController::class, 'show'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/training/(?P<id>[^/]+)/correlation', [
            'methods' => 'GET',
            'callback' => [RoiController::class, 'correlation'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/training/(?P<id>[^/]+)/recommendations', [
            'methods' => 'GET',
            'callback' => [RoiController::class, 'recommendations'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/ranking', [
            'methods' => 'GET',
            'callback' => [TrainingController::class, 'ranking'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);
    }

    private function registerKpiRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/kpi', [
            [
                'methods' => 'GET',
                'callback' => [KpiController::class, 'index'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
            ],
            [
                'methods' => 'POST',
                'callback' => [KpiController::class, 'create'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_kpi'),
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/kpi/(?P<id>[^/]+)', [
            'methods' => 'PUT',
            'callback' => [KpiController::class, 'update'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_kpi'),
        ]);

        register_rest_route(self::NAMESPACE, '/kpi/(?P<id>[^/]+)/mappings', [
            'methods' => 'GET',
            'callback' => [KpiController::class, 'mappings'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
        ]);

        register_rest_route(self::NAMESPACE, '/mapping', [
            'methods' => 'POST',
            'callback' => [KpiController::class, 'createMapping'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_kpi'),
        ]);

        register_rest_route(self::NAMESPACE, '/mapping/(?P<id>[^/]+)', [
            [
                'methods' => 'PUT',
                'callback' => [KpiController::class, 'updateMapping'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_kpi'),
            ],
            [
                'methods' => 'DELETE',
                'callback' => [KpiController::class, 'deleteMapping'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_kpi'),
            ],
        ]);
    }

    private function registerConfigRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/config/cost-model', [
            [
                'methods' => 'GET',
                'callback' => [ConfigController::class, 'getCostModel'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_dashboard'),
            ],
            [
                'methods' => 'PUT',
                'callback' => [ConfigController::class, 'updateCostModel'],
                'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_config'),
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/jobs/trigger-roi/(?P<training_id>[^/]+)', [
            'methods' => 'POST',
            'callback' => [ConfigController::class, 'triggerRoi'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_config'),
        ]);

        register_rest_route(self::NAMESPACE, '/audit-log', [
            'methods' => 'GET',
            'callback' => [ConfigController::class, 'auditLog'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_view_audit'),
        ]);

        register_rest_route(self::NAMESPACE, '/gdpr/erasure', [
            'methods' => 'POST',
            'callback' => [ConfigController::class, 'gdprErasure'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_gdpr'),
        ]);

        register_rest_route(self::NAMESPACE, '/ingestion/status', [
            'methods' => 'GET',
            'callback' => [ConfigController::class, 'ingestionStatus'],
            'permission_callback' => AuthMiddleware::checkCapability('zeryon_manage_config'),
        ]);
    }
}
