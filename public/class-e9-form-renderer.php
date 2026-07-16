<?php
/**
 * Elite 9 Form Renderer & Submission Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_Form_Renderer {

    public function __construct() {
        add_shortcode( 'elite9_form', array( $this, 'render_shortcode' ) );
        add_shortcode( 'elite9_user_results', array( $this, 'render_user_results_shortcode' ) );
        add_shortcode( 'elite9_register', array( $this, 'render_registration_shortcode' ) );
        add_shortcode( 'elite9_forgot_password', array( $this, 'render_forgot_password_shortcode' ) );
        add_shortcode( 'elite9_reset_password', array( $this, 'render_reset_password_shortcode' ) );
        add_shortcode( 'elite9_login', array( $this, 'render_login_shortcode' ) );
        add_action( 'wp_ajax_nopriv_e9_submit_form', array( $this, 'process_submission' ) );
        add_action( 'wp_ajax_e9_submit_form', array( $this, 'process_submission' ) );
        add_action( 'wp_ajax_nopriv_e9_register_user', array( $this, 'process_registration' ) );
        add_action( 'wp_ajax_e9_register_user', array( $this, 'process_registration' ) );
        add_action( 'wp_ajax_nopriv_e9_forgot_password', array( $this, 'process_forgot_password' ) );
        add_action( 'wp_ajax_e9_forgot_password', array( $this, 'process_forgot_password' ) );
        add_action( 'wp_ajax_nopriv_e9_reset_password', array( $this, 'process_reset_password' ) );
        add_action( 'wp_ajax_e9_reset_password', array( $this, 'process_reset_password' ) );
        add_action( 'wp_ajax_nopriv_e9_login_user', array( $this, 'process_login' ) );
        add_action( 'wp_ajax_e9_login_user', array( $this, 'process_login' ) );
        add_action( 'init', array( $this, 'claim_guest_submissions' ) );
        add_action( 'init', array( $this, 'create_pages_if_missing' ) );
        add_action( 'template_redirect', array( $this, 'process_form_password' ) );
        add_action( 'template_redirect', array( $this, 'render_public_report' ) );

        // Front-end routing filters
        add_filter( 'login_url', array( $this, 'filter_login_url' ), 10, 3 );
        add_filter( 'lostpassword_url', array( $this, 'filter_lostpassword_url' ), 10, 2 );
        add_filter( 'retrieve_password_message', array( $this, 'filter_retrieve_password_message' ), 10, 4 );
    }

    public function render_public_report() {
        if ( ! isset( $_GET['e9_result'] ) || ! isset( $_GET['report_part'] ) ) {
            return;
        }

        $sub_id = intval( $_GET['e9_result'] );
        if ( $sub_id <= 0 ) {
            return;
        }

        // Allowlist report parts to prevent open enumeration
        $allowed_parts = array( 'climate', '360' );
        $report_part   = sanitize_key( $_GET['report_part'] );
        if ( ! in_array( $report_part, $allowed_parts, true ) ) {
            wp_die( 'Invalid report type.' );
        }

        $token        = isset( $_GET['token'] ) ? sanitize_text_field( $_GET['token'] ) : '';
        $sub          = E9_DB::get_by_id( $sub_id );

        // Ensure the submission exists
        if ( ! $sub ) {
            wp_die( 'Submission not found.' );
        }

        $stored_token = $sub->access_token;

        // Validate token for non-admins
        if ( ! current_user_can( 'manage_options' ) ) {
            if ( empty( $stored_token ) || ! hash_equals( $stored_token, $token ) ) {
                wp_die( 'Unauthorized access to this report.' );
            }
        }

        // Hide results if survey has not ended yet
        $form_id = $sub->form_id;
        if ( $form_id ) {
            $end_date = get_post_meta( $form_id, '_e9_end_date', true );
            if ( ! empty( $end_date ) ) {
                $today = date('Y-m-d');
                if ( $today <= $end_date ) {
                    wp_die( 'Results for this assessment are not yet public. They will become available once the assessment has ended.' );
                }
            }
        }

            require_once E9_PLUGIN_PATH . 'admin/class-e9-dashboard.php';
            
            wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );
            wp_enqueue_style(  'e9-dashboard-style',  E9_PLUGIN_URL . 'admin/css/e9-dashboard.css', array(), '1.2' );
            wp_enqueue_script( 'e9-dashboard-script', E9_PLUGIN_URL . 'admin/js/e9-dashboard.js',  array( 'jquery', 'chart-js' ), '1.2', true );
            
            get_header();
            echo '<div class="e9-public-report-container" style="max-width: 1200px; margin: 40px auto; padding: 20px; background: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-radius: 8px;">';
            
            $current_part = $report_part;
            $other_part   = ( $current_part === 'climate' ) ? '360' : 'climate';
            $other_label = ($current_part === 'climate') ? 'View 360 Report' : 'View Climate Report';
            
            // Build toggle URL by replacing the report_part query arg
            $toggle_url = remove_query_arg('report_part');
            $toggle_url = add_query_arg('report_part', $other_part, $toggle_url);
            
            echo '<div class="e9-no-print" style="display: flex; justify-content: flex-end; gap: 15px; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;">';
            echo '<a href="#" onclick="window.print(); return false;" style="display:inline-flex; align-items:center; justify-content:center; padding: 10px 24px; background: #0f172a; color: #ffffff; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"><svg style="width:16px; height:16px; margin-right:8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg> Export PDF</a>';
            echo '<a href="' . esc_url($toggle_url) . '" style="display:inline-flex; align-items:center; justify-content:center; padding: 10px 24px; background: #1a365d; color: #ffffff; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">' . esc_html($other_label) . ' &rarr;</a>';
            echo '</div>';
            
            $target_role = $sub->target_role;
            $target_department = $sub->target_department;
            $participant_role = $sub->participant_role;
            $target_name = $sub->target_name;
            $sub_author_id = (int) $sub->user_id;
            $can_see_person = current_user_can( 'manage_options' ) || ( is_user_logged_in() && get_current_user_id() === $sub_author_id );
            
            echo '<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 30px;">';
            echo '<h3 style="margin-top: 0; margin-bottom: 15px; color: #1e293b; font-size: 18px;">Assessment Details</h3>';
            echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">';
            
            if ( $can_see_person && ! empty( $target_name ) ) {
                echo '<div><strong style="display:block; font-size: 12px; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Person to Evaluate</strong><span style="font-size: 15px; color: #0f172a; font-weight: 500;">' . esc_html($target_name) . '</span></div>';
            }
            
            if (!empty($target_department)) {
                echo '<div><strong style="display:block; font-size: 12px; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Department</strong><span style="font-size: 15px; color: #0f172a; font-weight: 500;">' . esc_html($target_department) . '</span></div>';
            }
            
            if (!empty($target_role)) {
                echo '<div><strong style="display:block; font-size: 12px; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Target Role</strong><span style="font-size: 15px; color: #0f172a; font-weight: 500;">' . esc_html($target_role) . '</span></div>';
            }
            
            if (!empty($participant_role)) {
                echo '<div><strong style="display:block; font-size: 12px; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Participant Perspective</strong><span style="font-size: 15px; color: #0f172a; font-weight: 500;">' . esc_html($participant_role) . '</span></div>';
            }
            
            echo '</div></div>';
            
            // Mock the GET variable that E9_Dashboard expects
            if ( $report_part === 'climate' ) {
                $_GET['sub_id_filter'] = intval($_GET['e9_result']);
            } else {
                $_GET['target_filter'] = $sub->target_role;
                $_GET['form_filter']   = $sub->form_id;
                $_GET['report_part']   = '360';
                unset($_GET['sub_id_filter']);
            }
            
            $dashboard = new E9_Dashboard();
            $dashboard->render_dashboard();
            
            echo '</div>';
            get_footer();
            exit;
    }

    public function render_registration_shortcode( $atts ) {
        if ( is_user_logged_in() ) {
            wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
            return '<div class="e9-notice e9-notice-finished">
                <h3>Already Logged In</h3>
                <p>You are already logged into your account.</p>
                <a href="' . esc_url( home_url( '/' ) ) . '" class="e9-results-btn">Go to Homepage</a>
            </div>';
        }

        wp_enqueue_script( 'jquery' );

        ob_start();
        ?>
        <div class="e9-form-wrapper" style="max-width: 400px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -2px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0; margin-bottom: 24px; color: #1e293b; font-size: 20px; font-weight: 700; text-align: center;">Register an Account</h3>
            <form id="e9-registration-form">
                <?php wp_nonce_field( 'e9_register_nonce', 'e9_nonce' ); ?>
                <input type="hidden" name="action" value="e9_register_user">
                
                <div class="e9-form-group">
                    <label for="e9_reg_first_name" class="e9-form-label">First Name</label>
                    <input type="text" id="e9_reg_first_name" name="first_name" required class="e9-form-input">
                </div>
                
                <div class="e9-form-group">
                    <label for="e9_reg_last_name" class="e9-form-label">Last Name</label>
                    <input type="text" id="e9_reg_last_name" name="last_name" required class="e9-form-input">
                </div>

                <div class="e9-form-group">
                    <label for="e9_reg_username" class="e9-form-label">Username</label>
                    <input type="text" id="e9_reg_username" name="username" required class="e9-form-input">
                </div>
                
                <div class="e9-form-group">
                    <label for="e9_reg_email" class="e9-form-label">Email Address</label>
                    <input type="email" id="e9_reg_email" name="email" required class="e9-form-input">
                </div>

                <div class="e9-form-group-large">
                    <label for="e9_reg_password" class="e9-form-label">Password</label>
                    <input type="password" id="e9_reg_password" name="password" required class="e9-form-input">
                </div>

                <button type="submit" id="e9-reg-submit" class="e9-form-submit-btn">Create Account</button>
                
                <div id="e9-reg-msg" class="e9-form-msg"></div>
            </form>
            <script>
            jQuery(document).ready(function($) {
                $('#e9-registration-form').on('submit', function(e) {
                    e.preventDefault();
                    var $form = $(this);
                    var $btn = $('#e9-reg-submit');
                    var $msg = $('#e9-reg-msg');
                    
                    $btn.prop('disabled', true).text('Registering...');
                    $msg.html('');
                    
                    $.ajax({
                        url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                        type: 'POST',
                        data: $form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                $msg.html('<div class="e9-msg-success">' + response.data + '</div>');
                                setTimeout(function() {
                                    window.location.reload();
                                }, 2000);
                            } else {
                                $msg.html('<div class="e9-msg-error">' + response.data + '</div>');
                                $btn.prop('disabled', false).text('Create Account');
                            }
                        },
                        error: function() {
                            $msg.html('<div class="e9-msg-error">An error occurred. Please try again.</div>');
                            $btn.prop('disabled', false).text('Create Account');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_forgot_password_shortcode( $atts ) {
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        if ( is_user_logged_in() ) {
            return '<div class="e9-notice e9-notice-finished">
                <h3>Already Logged In</h3>
                <p>You are already logged into your account.</p>
                <a href="' . esc_url( home_url( '/' ) ) . '" class="e9-results-btn">Go to Homepage</a>
            </div>';
        }

        wp_enqueue_script( 'jquery' );

        ob_start();
        ?>
        <div class="e9-form-wrapper e9-auth-form-container">
            <h3 class="e9-auth-form-title" style="margin-bottom: 12px;">Forgot Password</h3>
            <p class="e9-auth-form-subtitle">Enter your username or email address and we will send you a link to reset your password.</p>
            <form id="e9-forgot-password-form">
                <?php wp_nonce_field( 'e9_forgot_nonce', 'e9_nonce' ); ?>
                <input type="hidden" name="action" value="e9_forgot_password">
                
                <div class="e9-form-group">
                    <label for="e9_forgot_user_login" class="e9-form-label">Username or Email Address</label>
                    <input type="text" id="e9_forgot_user_login" name="user_login" required class="e9-form-input">
                </div>

                <button type="submit" id="e9-forgot-submit" class="e9-form-submit-btn">Send Reset Link</button>
                
                <div id="e9-forgot-msg" class="e9-form-msg"></div>
                
                <div style="margin-top: 24px; text-align: center; border-top: 1px solid #f1f5f9; padding-top: 16px;">
                    <a href="<?php echo esc_url( home_url( '/login' ) ); ?>" style="color: #0f172a; font-weight: 600; text-decoration: underline; font-size: 14px;">Back to Log In</a>
                </div>
            </form>
            <script>
            jQuery(document).ready(function($) {
                $('#e9-forgot-password-form').on('submit', function(e) {
                    e.preventDefault();
                    var $form = $(this);
                    var $btn = $('#e9-forgot-submit');
                    var $msg = $('#e9-forgot-msg');
                    
                    $btn.prop('disabled', true).text('Sending...');
                    $msg.html('');
                    
                    $.ajax({
                        url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                        type: 'POST',
                        data: $form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                $msg.html('<div style="color: #16a34a; padding: 10px; background: #dcfce7; border-radius: 6px; line-height: 1.4;">' + response.data + '</div>');
                                $btn.prop('disabled', false).text('Send Reset Link');
                                $form[0].reset();
                            } else {
                                $msg.html('<div style="color: #dc2626; padding: 10px; background: #fee2e2; border-radius: 6px; line-height: 1.4;">' + response.data + '</div>');
                                $btn.prop('disabled', false).text('Send Reset Link');
                            }
                        },
                        error: function() {
                            $msg.html('<div class="e9-msg-error">An error occurred. Please try again.</div>');
                            $btn.prop('disabled', false).text('Send Reset Link');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_reset_password_shortcode( $atts ) {
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        if ( is_user_logged_in() ) {
            return '<div class="e9-notice e9-notice-finished">
                <h3>Already Logged In</h3>
                <p>You are already logged into your account.</p>
                <a href="' . esc_url( home_url( '/' ) ) . '" class="e9-results-btn">Go to Homepage</a>
            </div>';
        }

        $key   = sanitize_text_field( $_GET['key'] ?? '' );
        $login = sanitize_text_field( $_GET['login'] ?? '' );

        if ( empty( $key ) || empty( $login ) ) {
            return '<div class="e9-notice e9-notice-error">
                <p class="e9-error-title">Invalid Request</p>
                <p class="e9-error-desc">This password reset link is invalid. Please request a new one.</p>
                <div style="margin-top: 15px;"><a href="' . esc_url( home_url( '/forgot-password' ) ) . '" class="e9-login-btn" style="display:inline-block; padding: 8px 16px; background:#0f172a; color:#fff; text-decoration:none; border-radius:4px; font-size:13px; font-weight:500;">Request New Link</a></div>
            </div>';
        }

        $user = check_password_reset_key( $key, $login );
        if ( is_wp_error( $user ) ) {
            return '<div class="e9-notice e9-notice-error">
                <p class="e9-error-title">Expired or Invalid Link</p>
                <p class="e9-error-desc">This password reset link has expired or is invalid. Please request a new one.</p>
                <div style="margin-top: 15px;"><a href="' . esc_url( home_url( '/forgot-password' ) ) . '" class="e9-login-btn" style="display:inline-block; padding: 8px 16px; background:#0f172a; color:#fff; text-decoration:none; border-radius:4px; font-size:13px; font-weight:500;">Request New Link</a></div>
            </div>';
        }

        wp_enqueue_script( 'jquery' );

        ob_start();
        ?>
        <div class="e9-form-wrapper e9-auth-form-container">
            <h3 style="margin-top: 0; margin-bottom: 12px; color: #1e293b; font-size: 20px; font-weight: 700; text-align: center;">Reset Password</h3>
            <p class="e9-auth-form-subtitle">Enter your new password below.</p>
            <form id="e9-reset-password-form">
                <?php wp_nonce_field( 'e9_reset_nonce', 'e9_nonce' ); ?>
                <input type="hidden" name="action" value="e9_reset_password">
                <input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
                <input type="hidden" name="login" value="<?php echo esc_attr( $login ); ?>">
                
                <div class="e9-form-group">
                    <label for="e9_reset_pass1" class="e9-form-label">New Password</label>
                    <input type="password" id="e9_reset_pass1" name="pass1" required class="e9-form-input">
                </div>

                <div class="e9-form-group-large">
                    <label for="e9_reset_pass2" class="e9-form-label">Confirm New Password</label>
                    <input type="password" id="e9_reset_pass2" name="pass2" required class="e9-form-input">
                </div>

                <button type="submit" id="e9-reset-submit" class="e9-form-submit-btn">Reset Password</button>
                
                <div id="e9-reset-msg" class="e9-form-msg"></div>
            </form>
            <script>
            jQuery(document).ready(function($) {
                $('#e9-reset-password-form').on('submit', function(e) {
                    e.preventDefault();
                    var $form = $(this);
                    var $btn = $('#e9-reset-submit');
                    var $msg = $('#e9-reset-msg');
                    
                    if ($('#e9_reset_pass1').val() !== $('#e9_reset_pass2').val()) {
                        $msg.html('<div class="e9-msg-error">Passwords do not match.</div>');
                        return;
                    }

                    $btn.prop('disabled', true).text('Resetting...');
                    $msg.html('');
                    
                    $.ajax({
                        url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                        type: 'POST',
                        data: $form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                $msg.html('<div style="color: #16a34a; padding: 10px; background: #dcfce7; border-radius: 6px; line-height: 1.4;">' + response.data + '</div>');
                                setTimeout(function() {
                                    window.location.href = '<?php echo esc_js( add_query_arg( 'redirect_to', home_url( '/results' ), home_url( '/login' ) ) ); ?>';
                                }, 2000);
                            } else {
                                $msg.html('<div style="color: #dc2626; padding: 10px; background: #fee2e2; border-radius: 6px; line-height: 1.4;">' + response.data + '</div>');
                                $btn.prop('disabled', false).text('Reset Password');
                            }
                        },
                        error: function() {
                            $msg.html('<div class="e9-msg-error">An error occurred. Please try again.</div>');
                            $btn.prop('disabled', false).text('Reset Password');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
        return ob_get_clean();
    }

    public function process_registration() {
        // Verify nonce
        if ( ! isset( $_POST['e9_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_nonce'] ) ), 'e9_register_nonce' ) ) {
            wp_send_json_error( 'Security check failed. Please refresh the page and try again.' );
        }

        // Sanitize and validate inputs
        $username   = isset( $_POST['username'] )   ? sanitize_user( wp_unslash( $_POST['username'] ) )       : '';
        $first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
        $last_name  = isset( $_POST['last_name'] )  ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) )  : '';
        $email      = isset( $_POST['email'] )      ? sanitize_email( wp_unslash( $_POST['email'] ) )           : '';
        $password   = isset( $_POST['password'] )   ? $_POST['password'] : '';

        if ( empty( $username ) || empty( $first_name ) || empty( $last_name ) || empty( $email ) || empty( $password ) ) {
            wp_send_json_error( 'Please fill out all fields.' );
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( 'Please enter a valid email address.' );
        }

        if ( username_exists( $username ) ) {
            wp_send_json_error( 'That username is already taken.' );
        }

        if ( email_exists( $email ) ) {
            wp_send_json_error( 'That email address is already registered.' );
        }

        // Create the user
        $user_id = wp_create_user( $username, $password, $email );

        if ( is_wp_error( $user_id ) ) {
            wp_send_json_error( $user_id->get_error_message() );
        }

        wp_update_user( array(
            'ID'         => $user_id,
            'first_name' => $first_name,
            'last_name'  => $last_name,
        ) );

        // Send email notification
        $site_name = get_bloginfo( 'name' );
        $login_url = home_url( '/login' );
        
        $subject = sprintf( __( 'Welcome to %s - Account Created Successfully', 'elite9form' ), $site_name );
        
        $message = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Account Created Successfully</title>
        </head>
        <body style="font-family: \'Helvetica Neue\', Helvetica, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 20px; color: #1e293b;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 40px; border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                <h2 style="color: #1e3a8a; margin-top: 0; font-size: 24px; font-weight: 700; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px;">Welcome to ' . esc_html( $site_name ) . '!</h2>
                <p style="font-size: 16px; line-height: 1.6; margin-top: 20px;">Hi ' . esc_html( $first_name ) . ',</p>
                <p style="font-size: 16px; line-height: 1.6;">Your account has been successfully created. Here are your account details:</p>
                
                <table style="width: 100%; margin: 20px 0; border-collapse: collapse; background-color: #f1f5f9; border-radius: 6px; overflow: hidden;">
                    <tr>
                        <td style="padding: 12px 15px; font-weight: 600; color: #475569; width: 120px;">Username:</td>
                        <td style="padding: 12px 15px; color: #0f172a;">' . esc_html( $username ) . '</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 15px; font-weight: 600; color: #475569;">Email:</td>
                        <td style="padding: 12px 15px; color: #0f172a;">' . esc_html( $email ) . '</td>
                    </tr>
                </table>
                
                <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">You can now log in to access your dashboard and manage your assessments.</p>
                
                <div style="text-align: center;">
                    <a href="' . esc_url( $login_url ) . '" style="display: inline-block; background-color: #1e3a8a; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px -1px rgba(30, 58, 138, 0.2);">Go to Login Page</a>
                </div>
                
                <p style="font-size: 14px; color: #64748b; line-height: 1.6; margin-top: 40px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                    If you did not create this account, please ignore this email or contact support.
                </p>
            </div>
        </body>
        </html>';

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );

        wp_mail( $email, $subject, $message, $headers );

        // Log the new user in
        wp_clear_auth_cookie();
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id );

        wp_send_json_success( 'Registration successful! Logging you in...' );
    }

    public function process_forgot_password() {
        if ( ! isset( $_POST['e9_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_nonce'] ) ), 'e9_forgot_nonce' ) ) {
            wp_send_json_error( 'Security check failed. Please refresh the page and try again.' );
        }

        $user_login = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : '';
        if ( empty( $user_login ) ) {
            wp_send_json_error( 'Please enter your username or email address.' );
        }

        $errors = retrieve_password( $user_login );

        if ( is_wp_error( $errors ) ) {
            wp_send_json_error( $errors->get_error_message() );
        }

        wp_send_json_success( 'A password reset link has been sent to your email address.' );
    }

    public function process_reset_password() {
        if ( ! isset( $_POST['e9_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_nonce'] ) ), 'e9_reset_nonce' ) ) {
            wp_send_json_error( 'Security check failed. Please refresh the page and try again.' );
        }

        $key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
        $login = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';
        $pass1 = isset( $_POST['pass1'] ) ? $_POST['pass1'] : '';
        $pass2 = isset( $_POST['pass2'] ) ? $_POST['pass2'] : '';

        if ( empty( $key ) || empty( $login ) || empty( $pass1 ) || empty( $pass2 ) ) {
            wp_send_json_error( 'All fields are required.' );
        }

        if ( $pass1 !== $pass2 ) {
            wp_send_json_error( 'Passwords do not match.' );
        }

        $user = check_password_reset_key( $key, $login );
        if ( is_wp_error( $user ) ) {
            wp_send_json_error( 'This password reset link has expired or is invalid. Please request a new one.' );
        }

        reset_password( $user, $pass1 );

        wp_send_json_success( 'Password reset successful! Redirecting you to login...' );
    }

    public function render_login_shortcode( $atts ) {
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        if ( is_user_logged_in() ) {
            return '<div class="e9-notice e9-notice-finished">
                <h3>Already Logged In</h3>
                <p>You are already logged into your account.</p>
                <a href="' . esc_url( home_url( '/' ) ) . '" class="e9-results-btn">Go to Homepage</a>
            </div>';
        }

        wp_enqueue_script( 'jquery' );

        ob_start();
        ?>
        <div class="e9-form-wrapper e9-auth-form-container">
            <h3 class="e9-auth-form-title">Log In</h3>
            <form id="e9-login-form">
                <?php wp_nonce_field( 'e9_login_nonce', 'e9_nonce' ); ?>
                <input type="hidden" name="action" value="e9_login_user">
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $_GET['redirect_to'] ?? home_url( '/results' ) ); ?>">
                
                <div class="e9-form-group">
                    <label for="e9_log_username" class="e9-form-label">Username or Email Address</label>
                    <input type="text" id="e9_log_username" name="username" required class="e9-form-input">
                </div>

                <div class="e9-form-group-large">
                    <div class="e9-flex-between">
                        <label for="e9_log_password" style="font-weight: 600; color: #475569; font-size: 14px; margin: 0;">Password</label>
                        <a href="<?php echo esc_url( home_url( '/forgot-password' ) ); ?>" style="color: #64748b; font-size: 13px; text-decoration: underline;">Forgot?</a>
                    </div>
                    <input type="password" id="e9_log_password" name="password" required class="e9-form-input">
                </div>

                <button type="submit" id="e9-login-submit" class="e9-form-submit-btn">Log In</button>
                
                <div id="e9-login-msg" class="e9-form-msg"></div>
                
                <div class="e9-form-footer">
                    Don\'t have an account? <a href="<?php echo esc_url( home_url( '/register' ) ); ?>" >Sign Up</a>
                </div>
            </form>
            <script>
            jQuery(document).ready(function($) {
                $('#e9-login-form').on('submit', function(e) {
                    e.preventDefault();
                    var $form = $(this);
                    var $btn = $('#e9-login-submit');
                    var $msg = $('#e9-login-msg');
                    
                    $btn.prop('disabled', true).text('Logging in...');
                    $msg.html('');
                    
                    $.ajax({
                        url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                        type: 'POST',
                        data: $form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                $msg.html('<div class="e9-msg-success">' + response.data.message + '</div>');
                                setTimeout(function() {
                                    window.location.href = response.data.redirect;
                                }, 1500);
                            } else {
                                $msg.html('<div class="e9-msg-error">' + response.data + '</div>');
                                $btn.prop('disabled', false).text('Log In');
                            }
                        },
                        error: function() {
                            $msg.html('<div class="e9-msg-error">An error occurred. Please try again.</div>');
                            $btn.prop('disabled', false).text('Log In');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
        return ob_get_clean();
    }

    public function process_login() {
        if ( ! isset( $_POST['e9_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_nonce'] ) ), 'e9_login_nonce' ) ) {
            wp_send_json_error( 'Security check failed. Please refresh the page and try again.' );
        }

        $username = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
        $password = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : home_url( '/results' );

        if ( empty( $username ) || empty( $password ) ) {
            wp_send_json_error( 'Please fill out all fields.' );
        }

        $creds = array(
            'user_login'    => $username,
            'user_password' => $password,
            'remember'      => true,
        );

        $user = wp_signon( $creds, is_ssl() );

        if ( is_wp_error( $user ) ) {
            wp_send_json_error( $user->get_error_message() );
        }

        if ( user_can( $user, 'manage_options' ) ) {
            $redirect = admin_url();
        }

        wp_send_json_success( array(
            'message'  => 'Login successful! Redirecting...',
            'redirect' => $redirect,
        ) );
    }

    public function filter_login_url( $login_url, $redirect, $force_reauth ) {
        if ( is_admin() && ! wp_doing_ajax() ) {
            return $login_url;
        }
        $login_page = home_url( '/login' );
        if ( ! empty( $redirect ) ) {
            $login_page = add_query_arg( 'redirect_to', urlencode( $redirect ), $login_page );
        }
        return $login_page;
    }

    public function filter_lostpassword_url( $lostpassword_url, $redirect ) {
        $forgot_page = home_url( '/forgot-password' );
        if ( ! empty( $redirect ) ) {
            $forgot_page = add_query_arg( 'redirect_to', urlencode( $redirect ), $forgot_page );
        }
        return $forgot_page;
    }

    public function filter_retrieve_password_message( $message, $key, $user_login, $user_data ) {
        $reset_url = add_query_arg( array(
            'key'   => $key,
            'login' => $user_login
        ), home_url( '/reset-password' ) );

        $blogname = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
        
        $message  = "Hello,\r\n\r\n";
        $message .= sprintf( "A password reset request was made for your account on %s.\r\n\r\n", $blogname );
        $message .= "If you did not request this, please ignore this email. Your password will remain secure.\r\n\r\n";
        $message .= "To reset your password, click the link below:\r\n\r\n";
        $message .= $reset_url . "\r\n\r\n";
        $message .= "With honor,\r\n";
        $message .= $blogname . "\r\n";

        return $message;
    }

    public function create_pages_if_missing() {
        // Create results page
        $results_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'results',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $results_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Results',
                'post_name'      => 'results',
                'post_content'   => '[elite9_user_results]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }

        // Create register page
        $register_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'register',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $register_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Register',
                'post_name'      => 'register',
                'post_content'   => '[elite9_register]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }

        // Create forgot-password page
        $forgot_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'forgot-password',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $forgot_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Forgot Password',
                'post_name'      => 'forgot-password',
                'post_content'   => '[elite9_forgot_password]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }

        // Create reset-password page
        $reset_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'reset-password',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $reset_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Reset Password',
                'post_name'      => 'reset-password',
                'post_content'   => '[elite9_reset_password]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }

        // Create login page
        $login_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'login',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $login_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Log In',
                'post_name'      => 'login',
                'post_content'   => '[elite9_login]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }

        // Create take-assessment page (dynamic company form portal)
        $assessment_pages = get_posts( array(
            'post_type'   => 'page',
            'name'        => 'take-assessment',
            'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
            'numberposts' => 1,
        ) );
        if ( empty( $assessment_pages ) ) {
            wp_insert_post( array(
                'post_title'     => 'Take Assessment',
                'post_name'      => 'take-assessment',
                'post_content'   => '[elite9_form]',
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
        }
    }

    public function render_user_results_shortcode( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<div class="e9-notice e9-notice-auth">
                <h3>Authentication Required</h3>
                <p>You must be logged in to view your results.</p>
                <div class="e9-auth-actions">
                    <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '" class="e9-login-btn">Log In</a>
                    <span>Not registered?</span>
                    <a href="' . esc_url( home_url( '/register' ) ) . '" >Sign up</a>
                    <span class="e9-auth-separator">|</span>
                    <a href="' . esc_url( home_url( '/forgot-password' ) ) . '" class="e9-form-footer-link">Forgot Password?</a>
                </div>
            </div>';
        }

        $user_id = get_current_user_id();
        $submissions = E9_DB::get_submissions( array(
            'user_id' => $user_id,
            'orderby' => 'created_at',
            'order'   => 'DESC',
        ) );

        if ( empty( $submissions ) ) {
            return '<div style="padding:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; text-align:center;"><p style="margin:0; color:#64748b;">You have not submitted any assessments yet.</p></div>';
        }

        ob_start();
        ?>
        <div class="e9-user-results-container" style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <h3 style="margin-top:0; font-size:18px; color:#1e293b; border-bottom:1px solid #e2e8f0; padding-bottom:15px; margin-bottom:15px;">Your Assessment Results</h3>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width:600px;">
                    <thead>
                        <tr style="background:#f8fafc; text-align:left;">
                            <th style="padding:12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:600; font-size:14px;">Assessment Form</th>
                            <th style="padding:12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:600; font-size:14px;">Target Role</th>
                            <th style="padding:12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:600; font-size:14px;">Perspective</th>
                            <th style="padding:12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:600; font-size:14px;">Date Submitted</th>
                            <th style="padding:12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:600; font-size:14px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $submissions as $sub ) : 
                            $form_title = $sub->form_id ? get_the_title( $sub->form_id ) : 'Unknown Form';
                            $target_role     = $sub->target_role;
                            $participant_role = $sub->participant_role;
                            $token = $sub->access_token;
                            
                            $base_url = get_permalink();
                            $climate_url = add_query_arg( array( 'e9_result' => $sub->id, 'token' => $token, 'report_part' => 'climate' ), $base_url );

                            $results_visible = true;
                            $end_date = '';
                            if ( $sub->form_id ) {
                                $end_date = get_post_meta( $sub->form_id, '_e9_end_date', true );
                                if ( ! empty( $end_date ) ) {
                                    $today = date('Y-m-d');
                                    if ( $today <= $end_date ) {
                                        $results_visible = false;
                                    }
                                }
                            }
                        ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:12px; color:#0f172a; font-size:14px;"><?php echo esc_html( $form_title ); ?></td>
                            <td style="padding:12px; color:#475569; font-size:14px;"><?php echo esc_html( $target_role ?: '-' ); ?></td>
                            <td style="padding:12px; color:#475569; font-size:14px;"><?php echo esc_html( $participant_role ?: '-' ); ?></td>
                            <td style="padding:12px; color:#475569; font-size:14px;"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sub->created_at ) ) ); ?></td>
                            <td style="padding:12px; text-align:right;">
                                <?php if ( $results_visible ) : ?>
                                    <a href="<?php echo esc_url( $climate_url ); ?>" target="_blank" style="display:inline-block; padding:6px 16px; background:#0f172a; color:#fff; text-decoration:none; border-radius:4px; font-size:13px; font-weight:500;">View Results</a>
                                <?php else : ?>
                                    <span style="font-size:13px; color:#64748b; font-style:italic;">Results pending (Ends <?php echo date_i18n( get_option( 'date_format' ), strtotime( $end_date ) ); ?>)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function process_form_password() {
        if ( ! isset( $_POST['e9_form_auth_submit'] ) || ! isset( $_POST['e9_form_id'] ) ) {
            return;
        }

        $form_id  = intval( $_POST['e9_form_id'] );
        $password = get_post_meta( $form_id, '_e9_form_password', true );

        // Basic brute-force protection: block after 5 failures in 10 minutes
        $fail_key = 'e9_pw_fail_' . md5( $_SERVER['REMOTE_ADDR'] . $form_id );
        $failures = (int) get_transient( $fail_key );
        if ( $failures >= 5 ) {
            wp_safe_redirect( add_query_arg( 'e9_pw_error', 'locked' ) );
            exit;
        }

        if ( $password && hash_equals( $password, wp_unslash( $_POST['e9_password'] ) ) ) {
            delete_transient( $fail_key );
            $expiration = time() + 1800; // 30 minutes
            $token      = wp_hash( $form_id . '|' . $password . '|' . $expiration );
            setcookie( 'e9_auth_' . $form_id, $expiration . '|' . $token, $expiration, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
            wp_safe_redirect( remove_query_arg( 'e9_pw_error' ) );
            exit;
        } else {
            set_transient( $fail_key, $failures + 1, 10 * MINUTE_IN_SECONDS );
            wp_safe_redirect( add_query_arg( 'e9_pw_error', '1' ) );
            exit;
        }
    }

    public function claim_guest_submissions() {
        if ( is_user_logged_in() && isset( $_COOKIE['e9_guest_subs'] ) ) {
            $subs = json_decode( stripslashes( $_COOKIE['e9_guest_subs'] ), true );
            if ( is_array( $subs ) ) {
                $user_id = get_current_user_id();
                foreach ( $subs as $sub_id ) {
                    E9_DB::claim( intval( $sub_id ), $user_id );
                }
            }
            setcookie( 'e9_guest_subs', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN );
        }
    }

    private function enqueue_form_assets($total_steps) {
        // Google Fonts – Barlow (used by the welcome template)
        wp_enqueue_style(
            'e9-google-fonts-barlow',
            'https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap',
            array(),
            null
        );
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        wp_enqueue_script('jquery-ui-slider');
        wp_enqueue_script('e9-form-script', E9_PLUGIN_URL . 'public/js/e9-form.js', array('jquery', 'jquery-ui-slider'), '1.1', true);
        
        wp_localize_script( 'e9-form-script', 'e9FormConfig', array(
            'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
            'totalSteps' => $total_steps,
            'isAdmin'    => current_user_can('manage_options') ? '1' : '0',
            'adminUrl'   => admin_url('admin.php')
        ) );
    }

    /**
     * Rate-limit company code submissions by IP.
     * Returns true if the IP is blocked (too many attempts).
     */
    private function is_code_rate_limited() {
        $ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : 'unknown';
        $key     = 'e9_code_attempts_' . md5( $ip );
        $max     = 5;   // max attempts
        $window  = 15 * MINUTE_IN_SECONDS; // per 15 minutes

        $attempts = (int) get_transient( $key );
        if ( $attempts >= $max ) {
            return true;
        }

        // Increment counter
        if ( $attempts === 0 ) {
            set_transient( $key, 1, $window );
        } else {
            set_transient( $key, $attempts + 1, $window );
        }
        return false;
    }

    /**
     * Resolve a form ID from a company access code string.
     * Returns 0 if not found.
     */
    private function resolve_form_by_code( $code ) {
        global $wpdb;
        // Strict sanitisation: alphanumeric and hyphens only, max 32 chars
        $code = strtoupper( sanitize_text_field( $code ) );
        $code = preg_replace( '/[^A-Z0-9\-]/', '', $code );
        $code = substr( $code, 0, 32 );
        if ( empty( $code ) ) return 0;
        $post_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_e9_company_code'
               AND meta_value = %s
             LIMIT 1",
            $code
        ) );
        return $post_id ? intval( $post_id ) : 0;
    }

    /**
     * Enter access code portal.
     */
    private function render_code_portal( $error = '' ) {
        wp_enqueue_script( 'jquery' );
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        $current_url = get_permalink() ?: home_url( '/take-assessment' );
        ob_start();
        ?>
        <div class="e9-company-code-portal">
            <div class="e9-company-code-header">
                <h2>Enter Company Code</h2>
                <p>Your administrator will provide you with a unique access code to take this assessment.</p>
            </div>
            <?php if ( $error ) : ?>
            <div class="e9-company-code-error">
                <?php echo esc_html( $error ); ?>
            </div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( $current_url ); ?>">
                <?php wp_nonce_field( 'e9_company_code_submit', 'e9_code_nonce' ); ?>
                <!-- Honeypot: bots fill this, humans don't see it -->
                <div style="display:none;" aria-hidden="true">
                    <input type="text" name="e9_hp_field" value="" tabindex="-1" autocomplete="off">
                </div>
                <div class="e9-company-code-form-group">
                    <label for="e9_code_input">Company Access Code</label>
                    <input type="text" id="e9_code_input" name="e9_code"
                           placeholder="Enter Code"
                           maxlength="32"
                           pattern="[A-Za-z0-9\-]+"
                           title="Alphanumeric characters and hyphens only"
                           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9\-]/g,'')"
                           required autocomplete="off">
                </div>
                <button type="submit" class="e9-company-code-btn">
                    Access My Assessment
                </button>
            </form>
            <p class="e9-company-code-footer">
                Don't have a code? Contact your HR or team administrator.
            </p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_shortcode( $atts ) {
        wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
        $atts = shortcode_atts( array(
            'id' => 0
        ), $atts, 'elite9_form' );

        $form_id = intval( $atts['id'] );

        if ( ! is_user_logged_in() ) {
            $current_url = add_query_arg( isset( $_GET['code'] ) ? array( 'code' => sanitize_text_field( $_GET['code'] ) ) : array(), get_permalink() );
            return '<div class="e9-notice e9-notice-auth">
                <h3>Authentication Required</h3>
                <p>You must be logged in to access this assessment.</p>
                <div class="e9-auth-actions">
                    <a href="' . esc_url( wp_login_url( $current_url ) ) . '" class="e9-login-btn">Log In</a>
                    <span>Not registered?</span>
                    <a href="' . esc_url( home_url( '/register' ) ) . '" >Sign up</a>
                    <span class="e9-auth-separator">|</span>
                    <a href="' . esc_url( home_url( '/forgot-password' ) ) . '" class="e9-form-footer-link">Forgot Password?</a>
                </div>
            </div>';
        }

        // --- Handle POST submission from the code portal ---
        if ( isset( $_POST['e9_code_nonce'] ) ) {

            // 1. Nonce check
            if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_code_nonce'] ) ), 'e9_company_code_submit' ) ) {
                return $this->render_code_portal( 'Security check failed. Please try again.' );
            }

            // 2. Honeypot check
            if ( ! empty( $_POST['e9_hp_field'] ) ) {
                // Silently fail for bots
                return $this->render_code_portal();
            }

            // 3. Rate limit check
            if ( $this->is_code_rate_limited() ) {
                return $this->render_code_portal( 'Too many attempts. Please wait 15 minutes before trying again.' );
            }

            // 4. Validate and resolve the submitted code
            $submitted_code = isset( $_POST['e9_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['e9_code'] ) ) ) : '';
            $submitted_code = preg_replace( '/[^A-Z0-9\-]/', '', $submitted_code );
            $submitted_code = substr( $submitted_code, 0, 32 );

            if ( empty( $submitted_code ) ) {
                return $this->render_code_portal( 'Please enter a valid company code.' );
            }

            $resolved_id = $this->resolve_form_by_code( $submitted_code );
            if ( $resolved_id ) {
                update_user_meta( get_current_user_id(), '_e9_assigned_form_id', $resolved_id );
                // Reload the page cleanly to avoid re-POST on refresh
                wp_redirect( get_permalink() );
                exit;
            } else {
                return $this->render_code_portal( 'The code "' . esc_html( $submitted_code ) . '" was not found. Please check with your administrator.' );
            }
        }

        // --- Dynamic resolution when no explicit id is given ---
        if ( ! $form_id ) {
            // 1) Check user meta (previously assigned)
            $assigned = get_user_meta( get_current_user_id(), '_e9_assigned_form_id', true );
            $form_id  = $assigned ? intval( $assigned ) : 0;

            // 2) Still no form — show portal
            if ( ! $form_id ) {
                return $this->render_code_portal();
            }
        }

        if ( ! $form_id || get_post_type( $form_id ) !== 'e9_form' ) {
            return '<p>Elite 9 Assessment not found.</p>';
        }

        $questions = get_post_meta( $form_id, '_e9_questions', true );
        if ( empty( $questions ) ) {
            return '<p>No elements configured for this assessment.</p>';
        }


        if ( isset( $_GET['e9_logout'] ) && intval( $_GET['e9_logout'] ) === 1 ) {
            if ( is_user_logged_in() ) {
                delete_user_meta( get_current_user_id(), '_e9_assigned_form_id' );
            }
            return '<script>
                document.cookie = "e9_auth_' . intval($form_id) . '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                window.location.href = window.location.pathname;
            </script><p>Switching company code...</p>';
        }

        // Check Password Wall
        $form_password = get_post_meta( $form_id, '_e9_form_password', true );
        $is_authenticated = false;
        
        if ( empty( $form_password ) ) {
            $is_authenticated = true;
        } else {
            if ( isset( $_COOKIE['e9_auth_' . $form_id] ) ) {
                $cookie_parts = explode('|', wp_unslash($_COOKIE['e9_auth_' . $form_id]));
                if ( count($cookie_parts) === 2 ) {
                    $expiration = intval($cookie_parts[0]);
                    $token = $cookie_parts[1];
                    if ( $expiration > time() && $token === wp_hash( $form_id . '|' . $form_password . '|' . $expiration ) ) {
                        $is_authenticated = true;
                    }
                }
            }
        }

        if ( ! $is_authenticated ) {
            wp_enqueue_style('e9-form-style', E9_PLUGIN_URL . 'public/css/e9-form.css', array(), '1.1');
            $error_html = isset( $_GET['e9_pw_error'] ) ? '<p class="e9-pw-error">Incorrect password. Please try again.</p>' : '';
            $site_name = get_bloginfo('name');
            
            ob_start();
            include plugin_dir_path(__FILE__) . 'partials/e9-password-wall-template.php';
            $html = ob_get_clean();
            
            // Strip newlines to prevent wpautop issues
            return str_replace(array("\r", "\n"), '', $html);
        }

        // Check for edit mode
        $editing_sub_id = isset($_GET['edit_sub']) ? intval($_GET['edit_sub']) : 0;
        $existing_data = array();
        
        if ( $editing_sub_id ) {
            if ( ! is_user_logged_in() ) {
                return '<div class="e9-notice e9-notice-auth">
                    <h3>Authentication Required</h3>
                    <p>You must be logged in to edit your submission.</p>
                    <div class="e9-auth-actions">
                        <a href="' . esc_url( wp_login_url( get_permalink() . '?edit_sub=' . $editing_sub_id ) ) . '" class="e9-login-btn">Log In to Edit</a>
                        <span>Not registered?</span>
                        <a href="' . esc_url( home_url( '/register' ) ) . '" >Sign up</a>
                        <span class="e9-auth-separator">|</span>
                        <a href="' . esc_url( home_url( '/forgot-password' ) ) . '" class="e9-form-footer-link">Forgot Password?</a>
                    </div>
                </div>';
            }

            $sub = E9_DB::get_by_id( $editing_sub_id );
            if ( $sub ) {
                $current_user_id = get_current_user_id();
                // Check permission: Admin or the logged-in author
                if ( current_user_can('manage_options') || ( $current_user_id > 0 && (int) $sub->user_id === $current_user_id ) ) {
                    $score_data = $sub->score_data;
                    $existing_data = array(
                        'role'               => $sub->participant_role,
                        'target_role'        => $sub->target_role,
                        'department'         => $sub->target_department,
                        'person_to_evaluate' => $sub->target_name,
                        'ans'                => array()
                    );
                    
                    // Remap answer array for safe retrieval where keys match $idx
                    if ( isset( $score_data['responses'] ) ) {
                        foreach ( $questions as $index => $q ) {
                            $existing_data['ans'][$index] = $score_data['responses'][$index]['answer'] ?? '';
                        }
                    }
                } else {
                    return '<div class="e9-notice e9-notice-error">
                        <p class="e9-error-title">Permission Denied</p>
                        <p class="e9-error-desc">You do not have permission to edit this submission. Only the original author or an administrator can modify it.</p>
                    </div>';
                }
            } else {
                return '<div class="e9-notice e9-notice-error"><p class="e9-error-title">Submission not found.</p></div>';
            }
        }

        $past_climate_answers = array();
        $has_past_submission = false;
        $current_user_id = get_current_user_id();

        if ( ! $editing_sub_id && $current_user_id ) {
            $user_submissions = E9_DB::get_submissions( array(
                'user_id' => $current_user_id,
                'form_id' => $form_id,
                'limit'   => 1,
            ) );
            if ( ! empty( $user_submissions ) ) {
                $has_past_submission = true;
                $first_sub = $user_submissions[0];
                if ( isset( $first_sub->score_data['responses'] ) ) {
                    foreach ( $questions as $index => $q ) {
                        $part = ! empty( $q['part'] ) ? $q['part'] : 'climate';
                        if ( $part === 'climate' ) {
                            $past_climate_answers[$index] = $first_sub->score_data['responses'][$index]['answer'] ?? '';
                        }
                    }
                }
            }
        }

        // Group questions by part and domain
        $grouped_questions = array();
        $standalone_count = 0;
        foreach ( $questions as $i => $q ) {
            $part = ! empty( $q['part'] ) ? $q['part'] : 'climate';

            // Skip rendering climate questions if we are pre-filling from a past submission
            if ( $has_past_submission && ! $editing_sub_id && $part === 'climate' ) {
                continue;
            }

            $is_standalone = ($q['type'] === 'wysiwyg' && (!isset($q['display_mode']) || $q['display_mode'] === 'standalone'));
            
            if ($is_standalone) {
                $standalone_count++;
                $group_key = 'Standalone|||' . $standalone_count;
                $grouped_questions[$group_key][] = array_merge( $q, array( 'orig_index' => $i ) );
            } else {
                $domain = ! empty( $q['domain'] ) ? $q['domain'] : 'General/Open-ended';
                
                $part_display = ($part === '360') ? '360 Leadership Assessment' : 'Climate Survey';
                $group_key = $part_display . '|||' . $domain;
                $grouped_questions[$group_key][] = array_merge( $q, array( 'orig_index' => $i ) );
            }
        }

        $start_date = get_post_meta( $form_id, '_e9_start_date', true );
        $end_date   = get_post_meta( $form_id, '_e9_end_date', true );
        $surveyor_limit = get_post_meta( $form_id, '_e9_surveyor_limit', true );
        $today      = date('Y-m-d');

        if ( ! $editing_sub_id ) {
            if ( ! empty( $start_date ) && $today < $start_date ) {
                return sprintf( '<p class="e9-notice">This assessment starts on <strong>%s</strong>.</p>', date_i18n( get_option( 'date_format' ), strtotime( $start_date ) ) );
            }
            if ( ! empty( $end_date ) && $today > $end_date ) {
                if ( ! isset( $_GET['submit_another'] ) ) {
                    return '<div class="e9-notice e9-notice-closed e9-notice-box">
                        <div class="e9-notice-icon-error">
                            <svg class="e9-notice-icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        </div>
                        <h3 class="e9-notice-heading">Assessment Closed</h3>
                        <p class="e9-notice-text">This assessment closed on <strong>' . date_i18n( get_option( 'date_format' ), strtotime( $end_date ) ) . '</strong> and is no longer accepting submissions.</p>
                        <div class="e9-notice-actions">
                            <a href="' . esc_url( home_url( '/results' ) ) . '" class="e9-results-btn e9-btn-dark">View Your Results</a>
                            <a href="?submit_another=1" class="e9-results-btn e9-btn-blue">Submit Another Survey</a>
                            <a href="?e9_logout=1" class="e9-results-btn e9-btn-dark" style="background:#475569;">Enter New Code</a>
                        </div>
                    </div>';
                }
            }
            if ( ! empty( $surveyor_limit ) && intval( $surveyor_limit ) > 0 ) {
                $submission_count = E9_DB::count_submissions( array( 'form_id' => $form_id ) );
                if ( $submission_count >= intval( $surveyor_limit ) ) {
                    return '<div class="e9-notice e9-notice-closed e9-notice-box">
                        <div class="e9-notice-icon-error">
                            <svg class="e9-notice-icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        </div>
                        <h3 class="e9-notice-heading">Assessment Closed</h3>
                        <p class="e9-notice-text">This assessment has reached its maximum limit. Submissions and is no longer accepting responses.</p>
                        <a href="' . esc_url( home_url( '/results' ) ) . '" class="e9-results-btn e9-btn-dark">View Your Results</a>
                    </div>';
                }
            }

            // Check if the user has already finished/submitted this form
            $user_id = get_current_user_id();
            if ( $user_id && ! isset( $_GET['submit_another'] ) ) {
                $user_submissions = E9_DB::get_submissions( array(
                    'user_id' => $user_id,
                    'form_id' => $form_id,
                    'limit'   => 1,
                ) );
                if ( ! empty( $user_submissions ) ) {
                    return '<div class="e9-notice e9-notice-finished e9-notice-box">
                        <div class="e9-notice-icon-success">
                            <svg class="e9-notice-icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <h3 class="e9-notice-heading">Assessment Completed</h3>
                        <p class="e9-notice-text">You have already completed and submitted your response for this assessment.</p>
                        <div class="e9-notice-actions">
                            <a href="' . esc_url( home_url( '/results' ) ) . '" class="e9-results-btn e9-btn-dark">View Your Results</a>
                            <a href="?submit_another=1" class="e9-results-btn e9-btn-blue">Submit Another Survey</a>
                            <a href="?e9_logout=1" class="e9-results-btn e9-btn-dark" style="background:#475569;">Enter New Code</a>
                        </div>
                    </div>';
                }
            }
        }

        wp_enqueue_script( 'jquery' );
        $this->enqueue_form_assets(count($grouped_questions) + 1);
        
        $industry = get_post_meta($form_id, '_e9_industry_type', true);
        $form_title = get_the_title($form_id);
        $is_healthcare = ( $industry === 'Healthcare' || strpos($form_title, 'Healthcare') !== false );
        $is_law_firm = ( $industry === 'Law Firm' || strpos($form_title, 'Law Firm') !== false );

        $theme_class = 'e9-theme-generic';
        if ( $is_healthcare ) {
            $theme_class = 'e9-theme-healthcare';
        } elseif ( $is_law_firm ) {
            $theme_class = 'e9-theme-law-firm';
        }

        ob_start();
        ?>
        <div class="e9-form-wrapper <?php echo esc_attr( $theme_class ); ?>">
            <?php if ( ! empty( $form_password ) ) : ?>
                <div style="text-align: right; margin-bottom: 10px;">
                    <a href="?e9_logout=1" style="color: #64748b; font-size: 12px; text-decoration: none; font-weight: 600;">&larr; Switch Company Code</a>
                </div>
            <?php endif; ?>
            <form id="e9-assessment-form" class="e9-assessment-form">
                <?php wp_nonce_field( 'e9_submit_nonce', 'e9_nonce' ); ?>
                <input type="hidden" name="action" value="e9_submit_form">
                <input type="hidden" name="form_id" value="<?php echo esc_attr( $form_id ); ?>">
                <input type="hidden" name="editing_sub_id" value="<?php echo esc_attr( $editing_sub_id ); ?>">

                <?php if ( $has_past_submission && ! $editing_sub_id ) : ?>
                    <!-- Pre-filled Climate Answers -->
                    <?php foreach ( $past_climate_answers as $idx => $val ) : ?>
                        <input type="hidden" name="e9_ans[<?php echo esc_attr( $idx ); ?>]" value="<?php echo esc_attr( $val ); ?>">
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Step 1: Context -->
                <div class="e9-step-pane active" data-step="1">
                    <div class="e9-participant-info">
                        <div class="e9-domain-header e9-context-header">
                            <div class="e9-domain-title">Assessment Context</div>
                            <div class="e9-domain-desc">Identify the participant and evaluation perspective.</div>
                        </div>

                        <?php 
                        $industry = get_post_meta($form_id, '_e9_industry_type', true);
                        $form_title = get_the_title($form_id);
                        $is_healthcare = ( $industry === 'Healthcare' || strpos($form_title, 'Healthcare') !== false );
                        
                        if ( $is_healthcare ) {
                            $hc_roles_raw = get_post_meta($form_id, '_e9_healthcare_roles', true);
                            if (empty($hc_roles_raw)) {
                                $hc_roles_raw = "[Administration]\nNurse Managers\nDirectors\nDepartment Heads\nExecutives\nPractice Managers\nClinical Supervisors";
                            }
                            $lines = explode("\n", str_replace("\r", "", $hc_roles_raw));
                            $departments = array();
                            $current_dept = '';
                            foreach ($lines as $line) {
                                $line = trim($line);
                                if (empty($line)) continue;
                                if (preg_match('/^\[(.*?)\]$/', $line, $matches)) {
                                    $current_dept = $matches[1];
                                    $departments[$current_dept] = array();
                                } else {
                                    if ($current_dept) {
                                        $departments[$current_dept][] = $line;
                                    } else {
                                        $departments['General'][] = $line;
                                    }
                                }
                            }
                            
                            $existing_dept = $existing_data['department'] ?? '';
                            $existing_role = $existing_data['target_role'] ?? '';
                        ?>
                        <div class="e9-info-field">
                            <label>Department</label>
                            <select name="target_department" id="e9_target_department" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach(array_keys($departments) as $dept): ?>
                                    <option value="<?php echo esc_attr($dept); ?>" <?php selected($existing_dept, $dept); ?>><?php echo esc_html($dept); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="e9-info-field">
                            <label>Target Role</label>
                            <select name="target_role" id="e9_target_role" required>
                                <option value="">-- Select Target Role --</option>
                                <?php 
                                if ($existing_role) {
                                    echo '<option value="' . esc_attr($existing_role) . '" selected>' . esc_html($existing_role) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <script>
                        (function(){
                            var depts = <?php echo json_encode($departments); ?>;
                            var deptSelect = document.getElementById('e9_target_department');
                            var roleSelect = document.getElementById('e9_target_role');
                            var existingRole = "<?php echo esc_js($existing_role); ?>";
                            
                            function updateRoles() {
                                var dept = deptSelect.value;
                                roleSelect.innerHTML = '<option value="">-- Select Target Role --</option>';
                                if (dept && depts[dept]) {
                                    depts[dept].forEach(function(role) {
                                        var opt = document.createElement('option');
                                        opt.value = role;
                                        opt.textContent = role;
                                        if (role === existingRole) {
                                            opt.selected = true;
                                        }
                                        roleSelect.appendChild(opt);
                                    });
                                }
                            }
                            
                            deptSelect.addEventListener('change', updateRoles);
                            if (deptSelect.value) {
                                updateRoles();
                            }
                        })();
                        </script>
                        <?php
                        // Person to Evaluate — optional text input filled by the user
                        $existing_person = $existing_data['person_to_evaluate'] ?? '';
                        ?>
                        <div class="e9-info-field" style="grid-column: 1 / -1;">
                            <label>Person to Evaluate <span style="font-weight:400; font-size:12px; color:#94a3b8;">(Optional)</span></label>
                            <input type="text" name="person_to_evaluate" value="<?php echo esc_attr( $existing_person ); ?>" placeholder="e.g. Dr. John Doe" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                        </div>
                        <?php } else { ?>
                        <div class="e9-info-field">
                            <label>Target Role</label>
                            <select name="target_role" required>
                                <option value="">-- Select Target Role --</option>
                                <?php 
                                $target_roles = array('Partners', 'Managing Attorneys', 'Practice Group Chairs', 'Firm Administrators');
                                foreach($target_roles as $tr): ?>
                                    <option value="<?php echo esc_attr($tr); ?>" <?php selected($existing_data['target_role'] ?? '', $tr); ?>><?php echo esc_html($tr); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php } ?>

                        <div class="e9-info-field">
                            <label>Your Role Perspective</label>
                            <select name="participant_role" required>
                                <option value="">-- Select Your Role --</option>
                                <?php $roles = array('Self', 'Supervisor', 'Peers', 'Direct Reports'); 
                                foreach($roles as $rl): ?>
                                    <option value="<?php echo esc_attr($rl); ?>" <?php selected($existing_data['role'] ?? '', $rl); ?>><?php echo esc_html($rl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Domain Steps -->
                <?php $step_idx = 2; foreach ( $grouped_questions as $group_key => $qs ) : 
                    $key_parts = explode('|||', $group_key);
                    $part = $key_parts[0];
                    $domain = $key_parts[1];

                    // Fetch domain description if it exists
                    $domain_posts = get_posts(array(
                        'post_type' => 'e9_domain',
                        'title'     => $domain,
                        'posts_per_page' => 1
                    ));
                    $domain_post = !empty($domain_posts) ? $domain_posts[0] : null;
                    $domain_desc = $domain_post ? ($domain_post->post_excerpt ?: $domain_post->post_content) : '';
                ?>
                    <div class="e9-step-pane" data-step="<?php echo $step_idx; ?>">
                        <?php if ( $part !== 'Standalone' ) : ?>
                        <div class="e9-domain-header">
                            <div class="e9-domain-title e9-domain-part-title"><?php echo esc_html($part); ?></div>
                            <div class="e9-domain-title"><?php echo esc_html($domain); ?></div>
                            <?php if ($domain_desc): ?>
                                <div class="e9-domain-desc"><?php echo wp_kses_post($domain_desc); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <div class="e9-matrix-wrap">
                            <?php 
                            $has_likert = false;
                            foreach ($qs as $q) {
                                if ($q['type'] === 'likert') { $has_likert = true; break; }
                            }
                            if ($has_likert) : ?>
                            <div class="e9-matrix-header">
                                <div class="e9-q-col"></div>
                                <div class="e9-a-col">Strongly agree</div>
                                <div class="e9-a-col">Agree</div>
                                <div class="e9-a-col">Neutral</div>
                                <div class="e9-a-col">Disagree</div>
                                <div class="e9-a-col">Strongly disagree</div>
                            </div>
                            <?php endif; ?>
                            
                            <?php 
                            $row_idx = 0;
                            foreach ( $qs as $q ) : 
                                $idx = $q['orig_index'];
                                $val = $existing_data['ans'][$idx] ?? '';
                                $zebra = ($row_idx % 2 === 0) ? 'e9-row-alt' : '';
                                $is_text = ($q['type'] !== 'likert');
                            ?>
                                <div class="e9-matrix-row <?php echo $zebra; ?> <?php if($is_text) echo 'e9-matrix-row-text'; ?>">
                                    <?php if ( $q['type'] !== 'wysiwyg' ) : ?>
                                        <div class="e9-q-col <?php if($is_text) echo 'e9-q-col-text'; ?>"><?php echo esc_html( $q['question'] ); ?></div>
                                    <?php endif; ?>
                                    <?php if ( ! $is_text ) : ?>
                                        <div class="e9-a-col" data-label="Strongly agree">
                                            <label class="e9-matrix-opt">
                                                <input type="radio" name="e9_ans[<?php echo $idx; ?>]" value="5" <?php checked($val, 5); ?> required>
                                                <span class="e9-radio-dot"></span>
                                            </label>
                                        </div>
                                        <div class="e9-a-col" data-label="Agree">
                                            <label class="e9-matrix-opt">
                                                <input type="radio" name="e9_ans[<?php echo $idx; ?>]" value="4" <?php checked($val, 4); ?> required>
                                                <span class="e9-radio-dot"></span>
                                            </label>
                                        </div>
                                        <div class="e9-a-col" data-label="Neutral">
                                            <label class="e9-matrix-opt">
                                                <input type="radio" name="e9_ans[<?php echo $idx; ?>]" value="3" <?php checked($val, 3); ?> required>
                                                <span class="e9-radio-dot"></span>
                                            </label>
                                        </div>
                                        <div class="e9-a-col" data-label="Disagree">
                                            <label class="e9-matrix-opt">
                                                <input type="radio" name="e9_ans[<?php echo $idx; ?>]" value="2" <?php checked($val, 2); ?> required>
                                                <span class="e9-radio-dot"></span>
                                            </label>
                                        </div>
                                        <div class="e9-a-col" data-label="Strongly disagree">
                                            <label class="e9-matrix-opt">
                                                <input type="radio" name="e9_ans[<?php echo $idx; ?>]" value="1" <?php checked($val, 1); ?> required>
                                                <span class="e9-radio-dot"></span>
                                            </label>
                                        </div>
                                    <?php elseif ( $q['type'] === 'wysiwyg' ) : ?>
                                        <div class="e9-text-col e9-wysiwyg-content">
                                            <?php
                                            $wysiwyg_html = wp_kses_post( $q['question'] );
                                            $wysiwyg_html = str_replace(
                                                '{{E9_IMG_URL}}',
                                                esc_url( rtrim( E9_PLUGIN_URL, '/' ) . '/public/images' ),
                                                $wysiwyg_html
                                            );
                                            echo wpautop( $wysiwyg_html );
                                            ?>
                                        </div>
                                    <?php else : ?>
                                        <div class="e9-text-col e9-text-col-textarea">
                                            <textarea name="e9_ans[<?php echo $idx; ?>]" class="e9-text-input e9-textarea" rows="3" placeholder="Enter your comments..." required><?php echo esc_textarea($val); ?></textarea>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php $row_idx++; endforeach; ?>
                        </div>
                    </div>
                <?php $step_idx++; endforeach; ?>

                <div class="e9-nav-footer">
                    <div class="e9-btn-wrap">
                        <button type="button" class="e9-btn e9-btn-prev" id="e9-prev-step" disabled>Back</button>
                        <button type="button" class="e9-btn e9-btn-next" id="e9-next-step">Next</button>
                        <button type="submit" class="e9-btn e9-btn-submit" id="e9-submit-btn" style="display:none;"><?php echo $editing_sub_id ? 'Update Assessment' : 'Submit Assessment'; ?></button>
                    </div>
                    
                    <div class="e9-progress-wrap">
                        <span>Page <span id="e9-current-step">1</span> of <?php echo count($grouped_questions) + 1; ?></span>
                        <div class="e9-progress-bar">
                            <div class="e9-progress-fill" id="e9-progress-fill"></div>
                        </div>
                    </div>
                </div>
                <div id="e9-response-msg"></div>
            </form>
        </div>
        <?php
        $html = ob_get_clean();
        // Minify HTML strictly between tags to completely disable wpautop injection of <br/> and <p>
        return preg_replace('/>\s+</', '><', $html);
    }

    public function process_submission() {
        if ( ! isset( $_POST['e9_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_nonce'] ) ), 'e9_submit_nonce' ) ) {
            wp_send_json_error( 'Session expired. Please refresh the page.' );
            return;
        }

        $form_id    = intval( $_POST['form_id'] ?? 0 );
        $editing_id = isset( $_POST['editing_sub_id'] ) ? intval( $_POST['editing_sub_id'] ) : 0;

        if ( ! $form_id || get_post_type( $form_id ) !== 'e9_form' ) {
            wp_send_json_error( 'Invalid form.' );
            return;
        }

        // Check surveyor limit before saving new submissions
        if ( ! $editing_id ) {
            $surveyor_limit = get_post_meta( $form_id, '_e9_surveyor_limit', true );
            if ( ! empty( $surveyor_limit ) && intval( $surveyor_limit ) > 0 ) {
                $submission_count = E9_DB::count_submissions( array( 'form_id' => $form_id ) );
                if ( $submission_count >= intval( $surveyor_limit ) ) {
                    wp_send_json_error( 'This assessment has reached its maximum limit of ' . intval( $surveyor_limit ) . ' submissions and is closed.' );
                    return;
                }
            }
        }

        // When editing, ensure the submission belongs to this form (prevent IDOR)
        if ( $editing_id ) {
            $existing_sub = E9_DB::get_by_id( $editing_id );
            if ( ! $existing_sub || (int) $existing_sub->form_id !== $form_id ) {
                wp_send_json_error( 'Invalid submission.' );
                return;
            }
            // Only allow the author or an admin to edit
            if ( ! current_user_can( 'manage_options' ) && (int) $existing_sub->user_id !== get_current_user_id() ) {
                wp_send_json_error( 'Permission denied.' );
                return;
            }
        }

        $participant_role = sanitize_text_field( $_POST['participant_role'] ?? '' );
        $target_role      = sanitize_text_field( $_POST['target_role'] ?? '' );
        $target_department= sanitize_text_field( $_POST['target_department'] ?? '' );
        $person_to_evaluate = sanitize_text_field( $_POST['person_to_evaluate'] ?? '' );

        $answers = isset( $_POST['e9_ans'] ) ? (array) wp_unslash( $_POST['e9_ans'] ) : array();
        if ( empty( $answers ) ) {
            wp_send_json_error( 'No answers provided.' );
        }

        $questions = get_post_meta( $form_id, '_e9_questions', true );
        if ( empty( $questions ) ) {
            wp_send_json_error( 'Form configuration error.' );
        }

        $score_data = array(
            'domains'         => array(),
            'climate_domains' => array(),
            '360_domains'     => array(),
            'responses'       => array(),
            'e9li'            => 0,
            'climate_e9li'    => 0,
            '360_e9li'        => 0
        );

        $domain_totals = array('climate' => array(), '360' => array());
        $domain_counts = array('climate' => array(), '360' => array());

        foreach ( $questions as $i => $q ) {
            $q_part = ! empty( $q['part'] ) ? $q['part'] : 'climate';
            $ans_val = isset( $answers[$i] ) ? $answers[$i] : '';
            
            $score_data['responses'][$i] = array(
                'question' => $q['question'],
                'domain'   => $q['domain'],
                'type'     => $q['type'],
                'part'     => $q_part,
                'answer'   => is_numeric( $ans_val ) && $q['type'] === 'likert' ? floatval( $ans_val ) : sanitize_textarea_field( $ans_val )
            );

            if ( $q['type'] === 'wysiwyg' ) {
                $score_data['responses'][$i]['answer'] = null;
                continue;
            }

            if ( $q['type'] === 'likert' ) {
                $ans_int = intval( $ans_val );
                // Reject out-of-range likert values
                if ( $ans_int < 1 || $ans_int > 5 ) {
                    wp_send_json_error( 'Invalid answer value.' );
                    return;
                }
                $score_data['responses'][$i]['answer'] = $ans_int;
            }

            if ( $q['type'] === 'likert' && ! empty( $q['domain'] ) ) {
                $domain = $q['domain'];
                if ( ! isset( $domain_totals[$q_part][$domain] ) ) {
                    $domain_totals[$q_part][$domain] = 0;
                    $domain_counts[$q_part][$domain] = 0;
                }
                $domain_totals[$q_part][$domain] += floatval( $ans_val );
                $domain_counts[$q_part][$domain]++;
            }
        }

        $overall_sum = 0;
        $overall_count = 0;
        $climate_sum = 0;
        $climate_count = 0;
        $t360_sum = 0;
        $t360_count = 0;

        foreach ( array('climate', '360') as $part ) {
            foreach ( $domain_totals[$part] as $domain => $total ) {
                $avg = $total / $domain_counts[$part][$domain];
                
                if ( !isset($score_data['domains'][$domain]) ) {
                    $score_data['domains'][$domain] = array('sum' => 0, 'count' => 0);
                }
                $score_data['domains'][$domain]['sum'] += $total;
                $score_data['domains'][$domain]['count'] += $domain_counts[$part][$domain];
                
                if ( $part === 'climate' ) {
                    $score_data['climate_domains'][$domain] = round($avg, 2);
                    $climate_sum += $avg;
                    $climate_count++;
                } else {
                    $score_data['360_domains'][$domain] = round($avg, 2);
                    $t360_sum += $avg;
                    $t360_count++;
                }

                $overall_sum += $avg;
                $overall_count++;
            }
        }

        // Combine overall domains
        $final_overall_domains = array();
        foreach ( $score_data['domains'] as $d => $ddata ) {
            $final_overall_domains[$d] = round($ddata['sum'] / $ddata['count'], 2);
        }
        $score_data['domains'] = $final_overall_domains;

        if ( $climate_count > 0 ) $score_data['climate_e9li'] = round($climate_sum / $climate_count, 2);
        if ( $t360_count > 0 ) $score_data['360_e9li'] = round($t360_sum / $t360_count, 2);
        $e9li = $overall_count > 0 ? round($overall_sum / $overall_count, 2) : 0;
        $score_data['e9li'] = $e9li;

        if ( $editing_id ) {
            E9_DB::update( $editing_id, array(
                'target_role'       => $target_role,
                'target_department' => $target_department,
                'target_name'       => $person_to_evaluate,
                'participant_role'  => $participant_role,
                'score_data'        => $score_data,
            ) );
            $sub_id = $editing_id;
        } else {
            $sub_id = E9_DB::insert( array(
                'form_id'           => $form_id,
                'user_id'           => get_current_user_id(),
                'target_role'       => $target_role,
                'target_department' => $target_department,
                'target_name'       => $person_to_evaluate,
                'participant_role'  => $participant_role,
                'score_data'        => $score_data,
                'access_token'      => bin2hex( random_bytes( 16 ) ),
            ) );

            if ( false === $sub_id ) {
                wp_send_json_error( 'Failed to save submission.' );
                return;
            }

            // If they are a guest, append this ID to their cookie so they can claim it upon logging in.
            if ( ! is_user_logged_in() ) {
                $existing_subs = isset( $_COOKIE['e9_guest_subs'] ) ? json_decode( stripslashes( $_COOKIE['e9_guest_subs'] ), true ) : array();
                if ( ! is_array( $existing_subs ) ) {
                    $existing_subs = array();
                }
                $existing_subs[] = $sub_id;
                setcookie( 'e9_guest_subs', json_encode( $existing_subs ), time() + (86400 * 30), COOKIEPATH, COOKIE_DOMAIN ); // 30 days
            }
        }

        // Fetch the saved access token
        $saved = E9_DB::get_by_id( $sub_id );
        $access_token = $saved ? $saved->access_token : '';

        // Clear the form auth session so the password is required again on refresh
        setcookie( 'e9_auth_' . $form_id, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN );

        wp_send_json_success( array( 'sub_id' => $sub_id, 'token' => $access_token ) );
    }

}

new E9_Form_Renderer();

