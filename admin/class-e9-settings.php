<?php
/**
 * Elite 9 Settings & Utilities Page
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_Settings {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
        add_action( 'admin_init', array( $this, 'process_reset_action' ) );
    }

    public function register_settings_page() {
        add_submenu_page(
            'edit.php?post_type=e9_form',
            __( 'Elite 9 Settings', 'elite9' ),
            __( 'Settings', 'elite9' ),
            'manage_options',
            'elite9-settings',
            array( $this, 'render_settings' )
        );

        add_submenu_page(
            'edit.php?post_type=e9_form',
            __( 'How to', 'elite9' ),
            __( 'How to', 'elite9' ),
            'edit_e9_forms',
            'elite9-how-to',
            array( $this, 'render_how_to' )
        );
    }

    public function render_how_to() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'How to - Instructions & Shortcodes', 'elite9' ); ?></h1>
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 800px; margin-top: 20px;">
                <h2>Available Shortcodes</h2>
                <p>Use the following shortcodes to display the assessment components on your site:</p>
                <ul style="list-style-type: disc; margin-left: 20px; color: #444; font-size: 14px; line-height: 1.6;">
                    <li style="margin-bottom:12px;"><strong><code>[elite9_form]</code></strong><br>Displays the assessment portal. Users must log in, and are either directed to their assigned assessment form, or prompted for a Company Access Code.</li>
                    <li style="margin-bottom:12px;"><strong><code>[elite9_register]</code></strong><br>Displays the registration form for new participants.</li>
                    <li style="margin-bottom:12px;"><strong><code>[elite9_login]</code></strong><br>Displays the login form for returning participants.</li>
                    <li style="margin-bottom:12px;"><strong><code>[elite9_forgot_password]</code></strong><br>Displays the forgot password form.</li>
                    <li style="margin-bottom:12px;"><strong><code>[elite9_reset_password]</code></strong><br>Displays the reset password form (linked from forgot password email).</li>
                    <li style="margin-bottom:12px;"><strong><code>[elite9_user_results]</code></strong><br>Displays past assessment results for the currently logged-in participant.</li>
                </ul>

                <hr style="margin: 25px 0; border: 0; border-top: 1px solid #e2e8f0;">

                <h2>How to use Company Codes</h2>
                <p style="color: #444; font-size: 14px; line-height: 1.6;">
                    Enter a unique code in the <em>Company Access Code</em> field in the Assessment Builder settings. You can share this code with employees via a URL (e.g. <code>/assessment-page/?code=YOURCODE</code>) or they can manually enter it in the portal after logging in.
                </p>
            </div>
        </div>
        <?php
    }

    public function process_reset_action() {
        if ( isset( $_POST['e9_reset_stats'] ) && current_user_can( 'manage_options' ) ) {
            check_admin_referer( 'e9_reset_stats_nonce' );

            // Fetch all submissions
            $submissions = get_posts( array(
                'post_type'      => 'e9_submission',
                'posts_per_page' => -1,
                'post_status'    => 'any'
            ) );

            $count = 0;
            foreach ( $submissions as $sub ) {
                wp_delete_post( $sub->ID, true ); // Force delete
                $count++;
            }

            add_settings_error( 'e9_settings', 'e9_reset_success', sprintf( __( 'Successfully deleted %d assessment submissions. Statistics have been reset.', 'elite9' ), $count ), 'updated' );
        }
    }

    public function render_settings() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Elite 9 Settings & Utilities', 'elite9' ); ?></h1>
            
            <?php settings_errors( 'e9_settings' ); ?>

            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 600px; margin-top: 20px;">
                <h2>Reset Statistics</h2>
                <p>This action will permanently delete <strong>all</strong> assessment submissions across all targets. This is typically used when moving from testing to production, or at the start of a new review cycle.</p>
                <p style="color: #d9534f; font-weight: bold;">Warning: This action cannot be undone. All collected data will be erased.</p>
                
                <form method="post" action="" onsubmit="return confirm('Are you strictly sure you want to delete all submission data? This cannot be undone.');">
                    <?php wp_nonce_field( 'e9_reset_stats_nonce' ); ?>
                    <input type="submit" name="e9_reset_stats" class="button button-primary" style="background: #d9534f; border-color: #d43f3a; text-shadow: none;" value="Danger: Reset All Statistics">
                </form>
            </div>

            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 600px; margin-top: 20px;">
                <h2>Export Dashboard to PDF</h2>
                <p>To generate a PDF report of the Executive Dashboard (either as a whole organization or for an individual target):</p>
                <ol>
                    <li>Go to the <strong><a href="<?php echo admin_url('edit.php?post_type=e9_form&page=elite9-dashboard'); ?>">Executive Dashboard</a></strong>.</li>
                    <li>Use the "View Report For:" dropdown to filter data.</li>
                    <li>Click the <strong>Export to PDF</strong> button at the top right of the dashboard.</li>
                </ol>
            </div>
        </div>
        <?php
    }
}

new E9_Settings();
