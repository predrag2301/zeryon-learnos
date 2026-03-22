<?php
/**
 * ZERYON Plugin Activator
 * Registers all ZERYON capabilities on administrator and custom roles
 * Include this from your main zeryon plugin or call via WP-CLI
 *
 * @package ZERYON
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

function zeryon_register_capabilities(): void
{
    $capabilities = [
        'zeryon_view_dashboard',
        'zeryon_manage_kpi',
        'zeryon_manage_config',
        'zeryon_view_audit',
        'zeryon_manage_gdpr',
    ];

    $role_caps = [
        'administrator' => $capabilities,
        'zeryon_management' => ['zeryon_view_dashboard'],
        'zeryon_teamlead' => ['zeryon_view_dashboard'],
        'zeryon_hr_ld' => ['zeryon_view_dashboard', 'zeryon_manage_kpi'],
        'zeryon_analyst' => ['zeryon_view_dashboard', 'zeryon_view_audit'],
    ];

    foreach ($role_caps as $role_name => $caps) {
        if ($role_name === 'administrator') {
            $role = get_role('administrator');
        } else {
            $role = get_role($role_name);
            if (!$role) {
                add_role(
                    $role_name,
                    ucfirst(str_replace('_', ' ', str_replace('zeryon_', '', $role_name))),
                    []
                );
                $role = get_role($role_name);
            }
        }

        if ($role) {
            foreach ($caps as $cap) {
                $role->add_cap($cap);
            }
        }
    }
}

add_action('init', 'zeryon_register_capabilities');
