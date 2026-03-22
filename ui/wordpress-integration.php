<?php
/**
 * ZERYON Dashboard — WordPress Integration
 *
 * Replaces the existing stub in zeryon-dashboard/zeryon-dashboard.php
 * Drop this content into the plugin's main file after building the React app.
 *
 * Build command (from /ui/):
 *   npm install
 *   npm run build
 *   → outputs to /plugins/zeryon-dashboard/dist/dashboard.bundle.js
 *                             /plugins/zeryon-dashboard/dist/dashboard.css
 */

declare(strict_types=1);

namespace Zeryon\Dashboard;

if ( ! defined( 'ABSPATH' ) ) exit;

class ZeryonDashboardPlugin {

    private const MENU_SLUG    = 'zeryon-dashboard';
    private const SCRIPT_HANDLE = 'zeryon-dashboard-bundle';
    private const STYLE_HANDLE  = 'zeryon-dashboard-tokens';
    private const DIST_PATH     = __DIR__ . '/dist/';
    private const DIST_URL      = ''; // set in __construct via plugin_dir_url()

    private string $dist_url;

    public function __construct() {
        $this->dist_url = plugin_dir_url( __FILE__ ) . 'dist/';
        add_action( 'admin_menu',    [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    // ─── Admin menu ────────────────────────────────────────────────────────────

    public function register_menu(): void {

        // Top-level ZERYON menu
        add_menu_page(
            __( 'ZERYON Analytics', 'zeryon' ),
            __( 'ZERYON', 'zeryon' ),
            'zeryon_view_dashboard',
            self::MENU_SLUG,
            [ $this, 'render_page' ],
            'data:image/svg+xml;base64,' . base64_encode( $this->get_menu_icon_svg() ),
            30
        );

        // Sub-pages (navigation handled by React Router)
        $sub_pages = [
            'overview'  => __( 'Overview', 'zeryon' ),
            'roi'       => __( 'ROI Analysis', 'zeryon' ),
            'training'  => __( 'Training', 'zeryon' ),
            'cohorts'   => __( 'Cohorts', 'zeryon' ),
            'teams'     => __( 'Teams', 'zeryon' ),
            'reports'   => __( 'Reports', 'zeryon' ),
            'settings'  => __( 'Settings', 'zeryon' ),
            'gdpr'      => __( 'GDPR', 'zeryon' ),
        ];

        foreach ( $sub_pages as $screen => $label ) {
            add_submenu_page(
                self::MENU_SLUG,
                sprintf( __( 'ZERYON — %s', 'zeryon' ), $label ),
                $label,
                'zeryon_view_dashboard',
                self::MENU_SLUG . '-' . $screen,
                [ $this, 'render_page' ]
            );
        }
    }

    // ─── Asset enqueue ─────────────────────────────────────────────────────────

    public function enqueue_assets( string $hook ): void {

        // Only load on ZERYON admin pages
        if ( strpos( $hook, self::MENU_SLUG ) === false ) {
            return;
        }

        // React + ReactDOM (WordPress 6.2+ ships these natively)
        wp_enqueue_script( 'react',     includes_url( 'js/dist/react/react.min.js' ),     [], '18.3.0', true );
        wp_enqueue_script( 'react-dom', includes_url( 'js/dist/react/react-dom.min.js' ), [ 'react' ], '18.3.0', true );

        // Token CSS
        $css_file = self::DIST_PATH . 'dashboard.css';
        if ( file_exists( $css_file ) ) {
            wp_enqueue_style(
                self::STYLE_HANDLE,
                $this->dist_url . 'dashboard.css',
                [],
                filemtime( $css_file )
            );
        }

        // Dashboard bundle
        $js_file = self::DIST_PATH . 'dashboard.bundle.js';
        if ( ! file_exists( $js_file ) ) {
            // Bundle not built yet — show helpful notice
            add_action( 'admin_notices', [ $this, 'render_build_notice' ] );
            return;
        }

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $this->dist_url . 'dashboard.bundle.js',
            [ 'react', 'react-dom' ],
            filemtime( $js_file ),
            true  // load in footer
        );

        // ── Inject WordPress config into window.ZERYON_CONFIG ──────────────────
        wp_localize_script(
            self::SCRIPT_HANDLE,
            'ZERYON_CONFIG',
            $this->build_config()
        );
    }

    // ─── Config object (passed to React via window.ZERYON_CONFIG) ─────────────

    private function build_config(): array {
        $current_user = wp_get_current_user();
        $role         = $this->resolve_zeryon_role( $current_user );
        $initials     = $this->get_initials( $current_user->display_name );
        $team_id      = get_user_meta( $current_user->ID, 'zeryon_team_id', true ) ?: null;
        $team_name    = $team_id ? get_option( 'zeryon_team_name_' . $team_id, null ) : null;

        // Determine initial screen from URL slug
        $current_page = $_GET['page'] ?? self::MENU_SLUG;
        $init_screen  = str_replace( self::MENU_SLUG . '-', '', $current_page );
        if ( $init_screen === self::MENU_SLUG ) $init_screen = 'overview';

        return [
            'apiBase'    => rest_url( 'zeryon/v1' ),
            'nonce'      => wp_create_nonce( 'wp_rest' ),
            'initScreen' => $init_screen,
            'user'       => [
                'name'     => $current_user->display_name,
                'role'     => $role,
                'initials' => $initials,
                'teamName' => $team_name,
            ],
        ];
    }

    // ─── Page template ─────────────────────────────────────────────────────────

    public function render_page(): void {
        ?>
        <div id="zeryon-dashboard-root" style="
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 9999;
            background: #0f172a;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        ">
            <!-- React mounts here -->
            <div id="zeryon-loading" style="
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100%;
                color: #94a3b8;
                font-size: 14px;
                gap: 12px;
            ">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                Loading ZERYON…
            </div>
        </div>
        <?php
    }

    // ─── Build notice ──────────────────────────────────────────────────────────

    public function render_build_notice(): void {
        ?>
        <div class="notice notice-warning">
            <p>
                <strong>ZERYON Dashboard:</strong>
                <?php esc_html_e( 'React bundle not found. Run the build command:', 'zeryon' ); ?>
                <code>cd wp-content/plugins/zeryon-dashboard/ui &amp;&amp; npm install &amp;&amp; npm run build</code>
            </p>
        </div>
        <?php
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function resolve_zeryon_role( \WP_User $user ): string {
        $roles = (array) $user->roles;
        if ( in_array( 'administrator',    $roles, true ) ) return 'management';
        if ( in_array( 'zeryon_management',$roles, true ) ) return 'management';
        if ( in_array( 'zeryon_teamlead',  $roles, true ) ) return 'team_lead';
        if ( in_array( 'zeryon_hrl',       $roles, true ) ) return 'hr_ld';
        if ( in_array( 'zeryon_analyst',   $roles, true ) ) return 'analyst';
        return 'analyst';
    }

    private function get_initials( string $name ): string {
        $parts = array_filter( explode( ' ', trim( $name ) ) );
        if ( count( $parts ) >= 2 ) {
            return strtoupper( substr( $parts[0], 0, 1 ) . substr( end( $parts ), 0, 1 ) );
        }
        return strtoupper( substr( $name, 0, 2 ) );
    }

    private function get_menu_icon_svg(): string {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a0a5ae" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
    }
}

// ─── Bootstrap ────────────────────────────────────────────────────────────────

new ZeryonDashboardPlugin();
