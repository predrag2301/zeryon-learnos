<?php
/**
 * Plugin Name: ZERYON Dashboard
 * Plugin URI: https://zeryon.local
 * Description: React-based management dashboard for ZERYON analytics
 * Version: 1.0.0
 * Author: ZERYON
 * Author URI: https://zeryon.local
 * License: GPL v2 or later
 * Requires PHP: 8.0
 * Requires Plugins: zeryon-core, zeryon-rest-api
 * Text Domain: zeryon-dashboard
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('ZERYON_DASHBOARD_FILE', __FILE__);
define('ZERYON_DASHBOARD_DIR', dirname(__FILE__));
define('ZERYON_DASHBOARD_VERSION', '1.0.0');
define('ZERYON_DASHBOARD_URL', plugin_dir_url(__FILE__));

add_action('admin_menu', static function (): void {
    add_menu_page(
        'ZERYON Analytics',
        'ZERYON',
        'zeryon_view_dashboard',
        'zeryon-dashboard',
        'zeryon_dashboard_render_page',
        'dashicons-chart-area',
        30
    );

    add_submenu_page(
        'zeryon-dashboard',
        'Overview',
        'Overview',
        'zeryon_view_dashboard',
        'zeryon-dashboard',
        'zeryon_dashboard_render_page'
    );

    add_submenu_page(
        'zeryon-dashboard',
        'Trainings',
        'Trainings',
        'zeryon_view_dashboard',
        'zeryon-dashboard-trainings',
        'zeryon_dashboard_render_page'
    );

    add_submenu_page(
        'zeryon-dashboard',
        'KPI Management',
        'KPI Management',
        'zeryon_manage_kpi',
        'zeryon-dashboard-kpi',
        'zeryon_dashboard_render_page'
    );

    add_submenu_page(
        'zeryon-dashboard',
        'Configuration',
        'Configuration',
        'zeryon_manage_config',
        'zeryon-dashboard-config',
        'zeryon_dashboard_render_page'
    );
});

function zeryon_dashboard_render_page(): void
{
    echo '<div id="zeryon-dashboard-root" class="zeryon-dashboard-wrap"></div>';
}

add_action('admin_enqueue_scripts', static function (string $hook): void {
    if (!str_contains($hook, 'zeryon')) {
        return;
    }

    $plugin_url = ZERYON_DASHBOARD_URL;

    wp_enqueue_script(
        'zeryon-dashboard',
        $plugin_url . 'dist/dashboard.bundle.iife.js',
        [],
        ZERYON_DASHBOARD_VERSION,
        true
    );

    wp_enqueue_style(
        'zeryon-dashboard',
        $plugin_url . 'dist/dashboard.css',
        [],
        ZERYON_DASHBOARD_VERSION
    );

    $current_user = wp_get_current_user();
    $role = 'analyst';
    if (current_user_can('zeryon_manage_config')) {
        $role = 'management';
    } elseif (current_user_can('zeryon_manage_kpi')) {
        $role = 'hr_ld';
    } elseif (current_user_can('zeryon_view_audit')) {
        $role = 'team_lead';
    }
    $display_name = $current_user->display_name ?: 'User';
    $initials = strtoupper(substr($display_name, 0, 1));
    if (strpos($display_name, ' ') !== false) {
        $parts    = explode(' ', $display_name, 2);
        $initials = strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }

    wp_localize_script('zeryon-dashboard', 'ZERYON_CONFIG', [
        'nonce'   => wp_create_nonce('wp_rest'),
        'apiBase' => rest_url('zeryon/v1'),
        'user'    => [
            'name'     => $display_name,
            'role'     => $role,
            'initials' => $initials,
        ],
    ]);
});

add_action('admin_head', static function (): void {
    if (!function_exists('get_current_screen')) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || !str_contains($screen->id, 'zeryon')) {
        return;
    }
    ?>
    <style>
        #adminmenuback, #adminmenuwrap, #wpcontent > #wpfooter {
            display: none;
        }
        #wpcontent {
            margin-left: 0;
            padding-left: 0;
        }
        .zeryon-dashboard-wrap {
            margin: 0;
            padding: 0;
        }
    </style>
    <?php
});
