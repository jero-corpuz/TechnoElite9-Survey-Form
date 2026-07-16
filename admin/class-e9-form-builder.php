<?php
/**
 * Elite 9 Form Builder
 * Adds a meta box to the e9_form CPT to build questions dynamically.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_Form_Builder {

    private function get_all_domains() {
        return array(
            'Healthcare' => array(
                'Leadership Trust & Visibility',
                'Communication & Information Flow',
                'Staffing Support & Workload Management',
                'Accountability & Performance Standards',
                'Employee Engagement & Retention Risk',
                'Change Readiness & Innovation',
                'Teamwork & Interdisciplinary Collaboration',
                'Leadership Capability & Supervisor Effectiveness',
                'Workplace Climate, Safety & Well-Being',
            ),
            'Law Firm' => array(
                'Leadership Trust & Transparency',
                'Communication & Decision Clarity',
                'Workload Management & Resource Support',
                'Accountability & Performance Standards',
                'Engagement & Retention Risk',
                'Professional Development & Growth',
                'Collaboration & Practice Group Cohesion',
                'Leadership Capability & Manager Effectiveness',
                'Workplace Climate & Well-Being',
            )
        );
    }

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_builder_meta_box' ) );
        add_action( 'save_post', array( $this, 'save_builder_data' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_action( 'admin_post_e9_seed_form', array( $this, 'handle_seed_form' ) );
        add_action( 'admin_post_e9_export_form', array( $this, 'handle_export_form' ) );
        add_action( 'admin_post_e9_import_form', array( $this, 'handle_import_form' ) );
        add_action( 'admin_menu', array( $this, 'register_transfer_page' ) );
        add_filter( 'post_row_actions', array( $this, 'add_form_row_actions' ), 10, 2 );
        add_action( 'admin_notices', array( $this, 'seed_success_notice' ) );
        add_action( 'admin_notices', array( $this, 'company_code_notices' ) );
    }

    /**
     * Generate a unique company access code.
     */
    private function generate_unique_company_code() {
        do {
            $code = 'E9-' . strtoupper( substr( str_shuffle( '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ' ), 0, 6 ) );
        } while ( $this->company_code_exists( $code, 0 ) );
        return $code;
    }

    /**
     * Check if a company code is already used by another form.
     */
    private function company_code_exists( $code, $exclude_post_id = 0 ) {
        global $wpdb;
        $query = $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_e9_company_code'
               AND meta_value = %s
               AND post_id != %d
             LIMIT 1",
            $code,
            $exclude_post_id
        );
        return ! empty( $wpdb->get_var( $query ) );
    }

    /**
     * Display admin notices for company code events.
     */
    public function company_code_notices() {
        $user_id = get_current_user_id();
        $notice  = get_transient( 'e9_code_notice_' . $user_id );
        if ( $notice ) {
            delete_transient( 'e9_code_notice_' . $user_id );
            $type    = isset( $notice['type'] ) ? $notice['type'] : 'error';
            $message = isset( $notice['message'] ) ? $notice['message'] : '';
            echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
        }
    }

    public function register_transfer_page() {
        add_submenu_page(
            'edit.php?post_type=e9_form',
            __( 'Import / Export Forms', 'elite9' ),
            __( 'Import / Export', 'elite9' ),
            'edit_e9_forms',
            'e9-form-transfer',
            array( $this, 'render_transfer_page' )
        );
    }

    private function get_transfer_page_url( $args = array() ) {
        return add_query_arg( $args, admin_url( 'edit.php?post_type=e9_form&page=e9-form-transfer' ) );
    }

    private function get_import_error_message( $code ) {
        $messages = array(
            'unauthorized'    => __( 'You are not allowed to import forms.', 'elite9' ),
            'missing_file'    => __( 'No JSON file was uploaded.', 'elite9' ),
            'upload_failed'   => __( 'The uploaded file could not be read.', 'elite9' ),
            'invalid_json'    => __( 'The file is not valid JSON.', 'elite9' ),
            'empty_questions' => __( 'No valid questions were found in the imported JSON file.', 'elite9' ),
            'create_failed'   => __( 'Failed to create a new form from the imported JSON file.', 'elite9' ),
            'invalid_nonce'   => __( 'Security check failed. Please try again.', 'elite9' ),
        );

        return isset( $messages[ $code ] ) ? $messages[ $code ] : __( 'An unknown import error occurred.', 'elite9' );
    }

    public function render_transfer_page() {
        if ( ! current_user_can( 'edit_e9_forms' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'elite9' ) );
        }

        $forms = get_posts( array(
            'post_type'      => 'e9_form',
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );

        $selected_form = isset( $_GET['e9_form_id'] ) ? intval( $_GET['e9_form_id'] ) : 0;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Import / Export Forms (JSON)', 'elite9' ); ?></h1>
            <?php if ( isset( $_GET['e9_import_error'] ) ) : ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php echo esc_html( $this->get_import_error_message( sanitize_text_field( wp_unslash( $_GET['e9_import_error'] ) ) ) ); ?></p>
                </div>
            <?php endif; ?>
            <div style="background:#fff; padding:20px; border:1px solid #dcdcde; border-radius:4px; max-width:900px; margin-top:20px;">
                <h2 style="margin-top:0;"><?php esc_html_e( 'Export Form', 'elite9' ); ?></h2>
                <?php if ( empty( $forms ) ) : ?>
                    <p><?php esc_html_e( 'No forms are available to export.', 'elite9' ); ?></p>
                <?php else : ?>
                    <p><?php esc_html_e( 'Select a form, then export it as a JSON file.', 'elite9' ); ?></p>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php wp_nonce_field( 'e9_export_form_action', 'e9_export_form_nonce' ); ?>
                        <input type="hidden" name="action" value="e9_export_form">
                        <table class="form-table" role="presentation">
                            <tr>
                                <th scope="row"><label for="e9_export_form_id"><?php esc_html_e( 'Form to Export', 'elite9' ); ?></label></th>
                                <td>
                                    <select name="e9_form_id" id="e9_export_form_id" required>
                                        <option value=""><?php esc_html_e( '-- Select Form --', 'elite9' ); ?></option>
                                        <?php foreach ( $forms as $form ) : ?>
                                            <option value="<?php echo esc_attr( $form->ID ); ?>" <?php selected( $selected_form, $form->ID ); ?>>
                                                <?php echo esc_html( $form->post_title ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        <p>
                            <button type="submit" class="button button-secondary"><?php esc_html_e( 'Export JSON', 'elite9' ); ?></button>
                        </p>
                    </form>
                <?php endif; ?>
            </div>
            <div style="background:#fff; padding:20px; border:1px solid #dcdcde; border-radius:4px; max-width:900px; margin-top:20px;">
                <h2 style="margin-top:0;"><?php esc_html_e( 'Import Form JSON', 'elite9' ); ?></h2>
                <p><?php esc_html_e( 'Upload a JSON file to create a new form. The new form title comes from the JSON file title.', 'elite9' ); ?></p>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'e9_import_form_action', 'e9_import_form_nonce' ); ?>
                    <input type="hidden" name="action" value="e9_import_form">
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="e9_import_file"><?php esc_html_e( 'JSON File', 'elite9' ); ?></label></th>
                            <td>
                                <input type="file" id="e9_import_file" name="e9_import_file" accept="application/json,.json" required>
                            </td>
                        </tr>
                    </table>
                    <p>
                        <button type="submit" class="button button-primary">
                            <?php esc_html_e( 'Import JSON', 'elite9' ); ?>
                        </button>
                    </p>
                </form>
            </div>
        </div>
        <?php
    }

    public function add_form_row_actions( $actions, $post ) {
        if ( ! $post || $post->post_type !== 'e9_form' ) {
            return $actions;
        }

        if ( ! current_user_can( 'edit_post', $post->ID ) ) {
            return $actions;
        }

        $transfer_url = add_query_arg(
            array(
                'post_type'  => 'e9_form',
                'page'       => 'e9-form-transfer',
                'e9_form_id' => $post->ID,
            ),
            admin_url( 'edit.php' )
        );

        $actions['e9_export_json'] = '<a href="' . esc_url( $transfer_url ) . '">' . esc_html__( 'Export JSON', 'elite9' ) . '</a>';

        return $actions;
    }

    public function enqueue_admin_scripts($hook) {
        if ( ! in_array( $hook, array( 'post-new.php', 'post.php' ) ) ) return;
        
        $screen = get_current_screen();
        if ( $screen->post_type !== 'e9_form' ) return;

        wp_enqueue_style( 'e9-builder-style', E9_PLUGIN_URL . 'admin/css/e9-builder.css', array(), time() );
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_editor();
        wp_enqueue_script( 'e9-builder-script', E9_PLUGIN_URL . 'admin/js/e9-builder.js', array('jquery', 'jquery-ui-sortable'), time(), true );
        
        $questions = get_post_meta( get_the_ID(), '_e9_questions', true );
        wp_localize_script( 'e9-builder-script', 'e9BuilderConfig', array(
            'questionIndex' => is_array($questions) ? count($questions) : 0
        ));
    }

    public function add_builder_meta_box() {
        add_meta_box(
            'e9_form_builder',
            __( 'Elite 9 Assessment Builder', 'elite9' ),
            array( $this, 'render_builder_meta_box' ),
            'e9_form',
            'normal',
            'high'
        );
        add_meta_box(
            'e9_form_tools',
            __( 'Templates & Import/Export', 'elite9' ),
            array( $this, 'render_tools_meta_box' ),
            'e9_form',
            'side',
            'core'
        );
    }

    public function render_tools_meta_box( $post ) {
        ?>
        <div style="margin-bottom:15px;">
            <strong style="display:block; margin-bottom:8px;"><?php esc_html_e( 'Ready Made Templates', 'elite9' ); ?></strong>
            <p class="description" style="margin-bottom:10px;"><?php esc_html_e( 'Load a pre-configured template. WARNING: This will overwrite current form elements.', 'elite9' ); ?></p>
            <?php 
                $seed_url_hc = wp_nonce_url( admin_url( 'admin-post.php?action=e9_seed_form&e9_seed_form_id=' . $post->ID . '&template=healthcare' ), 'e9_seed_form_nonce' ); 
                $seed_url_lf = wp_nonce_url( admin_url( 'admin-post.php?action=e9_seed_form&e9_seed_form_id=' . $post->ID . '&template=lawfirm' ), 'e9_seed_form_nonce' ); 
            ?>
            <a href="<?php echo esc_url( $seed_url_hc ); ?>" class="button button-secondary" style="display:block; text-align:center; margin-bottom:5px;" onclick="return confirm('Overwrite current elements with the Healthcare template?');"><?php esc_html_e( 'Load Healthcare Assessment', 'elite9' ); ?></a>
            <a href="<?php echo esc_url( $seed_url_lf ); ?>" class="button button-secondary" style="display:block; text-align:center;" onclick="return confirm('Overwrite current elements with the Law Firm template?');"><?php esc_html_e( 'Load Law Firm Assessment', 'elite9' ); ?></a>
        </div>
        <hr style="border-top:1px solid #dcdcde; border-bottom:none; margin:15px -12px;" />
        <div style="margin-top:15px;">
            <strong style="display:block; margin-bottom:8px;"><?php esc_html_e( 'Form JSON Import / Export', 'elite9' ); ?></strong>
            <?php
            $transfer_url = add_query_arg(
                array(
                    'post_type'  => 'e9_form',
                    'page'       => 'e9-form-transfer',
                    'e9_form_id' => $post->ID,
                ),
                admin_url( 'edit.php' )
            );
            ?>
            <a href="<?php echo esc_url( $transfer_url ); ?>" class="button button-secondary" style="display:block; text-align:center;"><?php esc_html_e( 'Open Import / Export Tools', 'elite9' ); ?></a>
            <p class="description" style="margin:8px 0 0;"><?php esc_html_e( 'Export uses a form dropdown. Import creates a new form automatically from the JSON title.', 'elite9' ); ?></p>
        </div>
        <?php
    }

    public function render_builder_meta_box( $post ) {
        wp_nonce_field( 'e9_save_form_builder', 'e9_form_builder_nonce' );

        // Retrieve existing questions
        $questions = get_post_meta( $post->ID, '_e9_questions', true );
        if ( ! is_array( $questions ) ) {
            $questions = array();
        }

        $start_date = get_post_meta( $post->ID, '_e9_start_date', true );
        $end_date   = get_post_meta( $post->ID, '_e9_end_date', true );
        $company    = get_post_meta( $post->ID, '_e9_company_name', true );
        $industry   = get_post_meta( $post->ID, '_e9_industry_type', true );
        $company_code = get_post_meta( $post->ID, '_e9_company_code', true );
        $form_password = get_post_meta( $post->ID, '_e9_form_password', true );
        $surveyor_limit = get_post_meta( $post->ID, '_e9_surveyor_limit', true );
        $hc_roles   = get_post_meta( $post->ID, '_e9_healthcare_roles', true );

        if ( empty( $hc_roles ) ) {
            $hc_roles = "[Administration]\nNurse Managers\nDirectors\nDepartment Heads\nExecutives\nPractice Managers\nClinical Supervisors";
        }


        ?>
        <div class="e9-form-settings">
            <div class="e9-setting e9-setting-half">
                <label><?php _e( 'Company Name (Evaluated Target)', 'elite9' ); ?></label>
                <input type="text" id="e9_company_name" name="e9_company_name" value="<?php echo esc_attr( $company ); ?>" placeholder="e.g. Acme Health">
            </div>
            <div class="e9-setting e9-setting-half">
                <label><?php _e( 'Industry Type', 'elite9' ); ?></label>
                <select id="e9_industry_type" name="e9_industry_type">
                    <option value="">-- Select Industry --</option>
                    <option value="Healthcare" <?php selected($industry, 'Healthcare'); ?>>Healthcare</option>
                    <option value="Law Firm" <?php selected($industry, 'Law Firm'); ?>>Law Firm</option>
                </select>
            </div>
            <div class="e9-setting e9-setting-half e9-company-code-box">
                <label class="e9-company-code-label">
                    <svg class="e9-company-code-label-icon" fill="none" stroke="#1e3a5f" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                    <?php _e( 'Company Access Code', 'elite9' ); ?>
                </label>
                <div class="e9-company-code-input-wrap">
                    <input type="text" id="e9_company_code" name="e9_company_code"
                           value="<?php echo esc_attr( $company_code ); ?>"
                           placeholder="Leave blank to auto-generate (e.g. E9-K7R9B2)"
                           class="e9-company-code-input"
                           oninput="this.value = this.value.toUpperCase()">
                    <?php if ( ! empty( $company_code ) ) : ?>
                    <span class="e9-company-code-badge">
                        <svg class="e9-company-code-badge-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Active Code
                    </span>
                    <?php endif; ?>
                </div>
                <p class="description e9-setting-desc">This code is shared with employees. Leave blank to auto-generate. Codes must be <strong>unique</strong> across all forms.</p>
            </div>
            <div class="e9-setting e9-setting-half">
                <label><?php _e( 'Form Password (Optional)', 'elite9' ); ?></label>
                <input type="text" id="e9_form_password" name="e9_form_password" value="<?php echo esc_attr( $form_password ); ?>" placeholder="Leave blank for no password">
                <p class="description e9-setting-desc-sub">If set, users will need to enter this password to access the form.</p>
            </div>
            <div class="e9-setting e9-setting-half">
                <label><?php _e( 'Surveyor Response Limit (Optional)', 'elite9' ); ?></label>
                <input type="number" id="e9_surveyor_limit" name="e9_surveyor_limit" value="<?php echo esc_attr( $surveyor_limit ); ?>" min="1" step="1" placeholder="Leave blank for no limit">
                <p class="description e9-setting-desc-sub">If set, only this many submissions will be accepted before the form closes.</p>
            </div>

            <div class="e9-setting e9-setting-half e9-hc-roles-wrap" id="e9_hc_roles_container">
                <label><?php _e( 'Healthcare Departments & Roles', 'elite9' ); ?></label>
                <textarea id="e9_healthcare_roles" name="e9_healthcare_roles" rows="8" class="e9-hc-roles-textarea"><?php echo esc_textarea( $hc_roles ); ?></textarea>
                <p class="description e9-setting-desc-sub">Define departments inside brackets <code>[Department]</code> and list roles below them, one per line.</p>
            </div>
            
            <div class="e9-date-group">
                <div class="e9-setting">
                    <label><?php _e( 'Review Period: Start Date', 'elite9' ); ?></label>
                    <input type="date" id="e9_start_date" name="e9_start_date" value="<?php echo esc_attr( $start_date ); ?>">
                </div>
                <div class="e9-setting">
                    <label><?php _e( 'Review Period: End Date', 'elite9' ); ?></label>
                    <input type="date" id="e9_end_date" name="e9_end_date"
                           value="<?php echo esc_attr( $end_date ); ?>"
                           min="<?php echo esc_attr( $start_date ); ?>">
                    <p class="description e9-setting-desc-sub">
                        Ends at <strong>12:00 AM (midnight)</strong> on the selected date.
                    </p>
                </div>
            </div>

            <div class="e9-instruction-box">
                <p class="e9-instruction-text">The questionnaire will only be accessible to participants during this period. Leave blank for no restriction.</p>
            </div>
        </div>

        <script>
        (function() {
            var startInput = document.getElementById('e9_start_date');
            var endInput   = document.getElementById('e9_end_date');
            if ( startInput && endInput ) {
                function syncMin() {
                    var startVal = startInput.value;
                    endInput.min = startVal;
                    if ( endInput.value && endInput.value < startVal ) {
                        endInput.value = '';
                    }
                }
                startInput.addEventListener('change', syncMin);
                syncMin();
            }

            var indSelect = document.getElementById('e9_industry_type');
            var hcContainer = document.getElementById('e9_hc_roles_container');
            if ( indSelect ) {
                function toggleHcRoles() {
                    var isHc = indSelect.value === 'Healthcare';
                    if ( hcContainer ) {
                        hcContainer.style.display = isHc ? 'flex' : 'none';
                    }
                }
                indSelect.addEventListener('change', toggleHcRoles);
                toggleHcRoles();
            }
        })();
        </script>

        <div id="e9-questions-container">
            <?php
            if ( ! empty( $questions ) ) {
                foreach ( $questions as $index => $q ) {
                    $this->render_question_row( $index, $q );
                }
            }
            ?>
        </div>
        
        <p>
            <button type="button" class="button button-primary" id="e9-add-question"><?php _e( '+ Add Element', 'elite9' ); ?></button>
        </p>

        <!-- Template for new questions -->
        <script type="text/template" id="e9-question-template">
            <?php $this->render_question_row( '{{INDEX}}', array( 'question' => '', 'domain' => '', 'type' => 'likert', 'part' => 'climate' ) ); ?>
        </script>
        <?php
    }

    private function render_question_row( $index, $data ) {
        $q_text   = isset( $data['question'] ) ? esc_html( $data['question'] ) : '';
        $q_domain = isset( $data['domain'] ) ? $data['domain'] : ''; // Keep raw for selected() comparison
        $q_type   = isset( $data['type'] ) ? $data['type'] : 'likert';
        $q_part   = isset( $data['part'] ) ? $data['part'] : 'climate';
        $q_display_mode = isset( $data['display_mode'] ) ? $data['display_mode'] : 'standalone';
        ?>
        <div class="e9-question-row">
            <div class="e9-question-header">
                <span class="e9-drag-handle" title="Drag to reorder">&#9776;</span>
                <h4>Element <span class="q-num"></span></h4>
                <div class="e9-header-actions">
                    <span class="e9-toggle-accordion" title="Toggle">&#9660;</span>
                    <a href="#" class="e9-remove-question" title="Remove Element">&times;</a>
                </div>
            </div>
            
            <div class="e9-question-body" style="display: none;">
                <div class="e9-field-group">
                    <label>Element Type</label>
                    <select name="e9_questions[<?php echo $index; ?>][type]" class="e9-q-type-select" style="width: 100%;">
                        <option value="likert" <?php selected( $q_type, 'likert' ); ?>>Rate (1-5)</option>
                        <option value="text" <?php selected( $q_type, 'text' ); ?>>Open-Ended</option>
                        <option value="wysiwyg" <?php selected( $q_type, 'wysiwyg' ); ?>>Paragraph/Instructional Text</option>
                    </select>
                </div>

                <div class="e9-field-group e9-part-group">
                    <label>Assessment Part</label>
                    <select name="e9_questions[<?php echo $index; ?>][part]" style="width: 100%;">
                        <option value="climate" <?php selected( $q_part, 'climate' ); ?>>Climate Report</option>
                        <option value="360" <?php selected( $q_part, '360' ); ?>>360 Report</option>
                    </select>
                </div>
                
                <div class="e9-field-group e9-domain-group">
                    <label>Leadership Domain</label>
                    <select name="e9_questions[<?php echo $index; ?>][domain]" style="width: 100%;">
                        <option value="">-- Select Domain/Part --</option>
                        <?php 
                        $domain_groups = $this->get_all_domains();
                        foreach ( $domain_groups as $group_label => $domains ) : ?>
                            <optgroup label="<?php echo esc_attr( $group_label ); ?>">
                                <?php foreach ( $domains as $domain ) : ?>
                                    <option value="<?php echo esc_attr( $domain ); ?>" <?php selected( $q_domain, $domain ); ?>><?php echo esc_html( $domain ); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="e9-field-group e9-wysiwyg-display-group" style="display: none;">
                    <label>Display Mode</label>
                    <select name="e9_questions[<?php echo $index; ?>][display_mode]" style="width: 100%;">
                        <option value="standalone" <?php selected( $q_display_mode, 'standalone' ); ?>>Standalone Step</option>
                        <option value="inline" <?php selected( $q_display_mode, 'inline' ); ?>>Inline (with other elements)</option>
                    </select>
                </div>

                <div class="e9-field-group">
                    <label class="e9-text-label"><?php echo ($q_type === 'wysiwyg') ? 'Element Text' : 'Question'; ?></label>
                    <textarea name="e9_questions[<?php echo $index; ?>][question]" id="e9_q_text_<?php echo $index; ?>" class="e9-question-text" rows="4" style="width: 100%; resize: vertical;"><?php echo $q_text; ?></textarea>
                </div>
                
                <p class="description e9-scoring-desc" style="margin-top: 0; <?php if($q_type !== 'likert') echo 'display:none;'; ?>">Only Likert scale elements factor into the E9LI and Domain calculations.</p>
            </div>
        </div>
        <?php
    }

    public function save_builder_data( $post_id ) {
        // Check nonce
        if ( ! isset( $_POST['e9_form_builder_nonce'] ) || ! wp_verify_nonce( $_POST['e9_form_builder_nonce'], 'e9_save_form_builder' ) ) {
            return;
        }

        // Check autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save Review Period
        if ( isset( $_POST['e9_start_date'] ) ) {
            update_post_meta( $post_id, '_e9_start_date', sanitize_text_field( $_POST['e9_start_date'] ) );
        }
        if ( isset( $_POST['e9_end_date'] ) ) {
            update_post_meta( $post_id, '_e9_end_date', sanitize_text_field( $_POST['e9_end_date'] ) );
        }

        // Save General Form Config
        if ( isset( $_POST['e9_company_name'] ) ) {
            update_post_meta( $post_id, '_e9_company_name', sanitize_text_field( $_POST['e9_company_name'] ) );
        }
        if ( isset( $_POST['e9_industry_type'] ) ) {
            update_post_meta( $post_id, '_e9_industry_type', sanitize_text_field( $_POST['e9_industry_type'] ) );
        }

        // Save Company Access Code (auto-generate if blank, reject duplicates)
        if ( isset( $_POST['e9_company_code'] ) ) {
            $raw_code      = strtoupper( sanitize_text_field( $_POST['e9_company_code'] ) );
            $existing_code = get_post_meta( $post_id, '_e9_company_code', true );

            if ( empty( $raw_code ) ) {
                // Auto-generate a unique code
                $raw_code = $this->generate_unique_company_code();
                update_post_meta( $post_id, '_e9_company_code', $raw_code );
                set_transient(
                    'e9_code_notice_' . get_current_user_id(),
                    array( 'type' => 'success', 'message' => 'Company Access Code auto-generated: ' . $raw_code ),
                    30
                );
            } elseif ( $this->company_code_exists( $raw_code, $post_id ) ) {
                // Duplicate detected — keep old code and warn admin
                set_transient(
                    'e9_code_notice_' . get_current_user_id(),
                    array( 'type' => 'error', 'message' => 'Company Access Code "' . $raw_code . '" is already in use by another form. The previous code has been retained.' ),
                    30
                );
                // Re-save the existing code to ensure no blank is stored
                if ( ! empty( $existing_code ) ) {
                    update_post_meta( $post_id, '_e9_company_code', $existing_code );
                } else {
                    $auto = $this->generate_unique_company_code();
                    update_post_meta( $post_id, '_e9_company_code', $auto );
                }
            } else {
                update_post_meta( $post_id, '_e9_company_code', $raw_code );
            }
        } else {
            // No field submitted (e.g. quick edit): ensure code exists
            $existing_code = get_post_meta( $post_id, '_e9_company_code', true );
            if ( empty( $existing_code ) ) {
                update_post_meta( $post_id, '_e9_company_code', $this->generate_unique_company_code() );
            }
        }

        if ( isset( $_POST['e9_form_password'] ) ) {
            update_post_meta( $post_id, '_e9_form_password', sanitize_text_field( $_POST['e9_form_password'] ) );
        }
        if ( isset( $_POST['e9_surveyor_limit'] ) ) {
            $limit_val = $_POST['e9_surveyor_limit'] !== '' ? intval( $_POST['e9_surveyor_limit'] ) : '';
            update_post_meta( $post_id, '_e9_surveyor_limit', $limit_val );
        }
        if ( isset( $_POST['e9_healthcare_roles'] ) ) {
            update_post_meta( $post_id, '_e9_healthcare_roles', sanitize_textarea_field( $_POST['e9_healthcare_roles'] ) );
        }

        if ( isset( $_POST['e9_questions'] ) && is_array( $_POST['e9_questions'] ) ) {
            // Sanitize
            $sanitized_questions = array();
            foreach ( $_POST['e9_questions'] as $q ) {
                if ( ! empty( $q['question'] ) ) {
                    $q_type = sanitize_text_field( $q['type'] ?? 'likert' );
                    $question_text = ( $q_type === 'wysiwyg' ) ? wp_kses_post( $q['question'] ) : sanitize_textarea_field( $q['question'] );
                    $sanitized_questions[] = array(
                        'question' => $question_text,
                        'domain'   => sanitize_text_field( $q['domain'] ?? '' ),
                        'type'     => $q_type,
                        'part'     => sanitize_text_field( $q['part'] ?? 'climate' ),
                        'display_mode' => sanitize_text_field( $q['display_mode'] ?? 'standalone' )
                    );
                }
            }
            update_post_meta( $post_id, '_e9_questions', $sanitized_questions );
        } else {
            delete_post_meta( $post_id, '_e9_questions' );
        }
    }

    public function handle_export_form() {
        if ( ! isset( $_POST['e9_export_form_nonce'] ) || ! wp_verify_nonce( $_POST['e9_export_form_nonce'], 'e9_export_form_action' ) ) {
            wp_die( esc_html__( 'Security check failed. Please try again.', 'elite9' ) );
        }

        $form_id = isset( $_POST['e9_form_id'] ) ? intval( $_POST['e9_form_id'] ) : 0;

        if ( ! $form_id ) {
            wp_die( esc_html__( 'Invalid form ID.', 'elite9' ) );
        }

        if ( ! current_user_can( 'edit_post', $form_id ) ) {
            wp_die( esc_html__( 'Unauthorized', 'elite9' ) );
        }


        $form = get_post( $form_id );
        if ( ! $form || $form->post_type !== 'e9_form' ) {
            wp_die( esc_html__( 'Form not found.', 'elite9' ) );
        }

        $questions = get_post_meta( $form_id, '_e9_questions', true );
        if ( ! is_array( $questions ) ) {
            $questions = array();
        }

        $payload = array(
            'format'      => 'elite9_form_json',
            'version'     => '1.0',
            'exported_at' => current_time( 'mysql' ),
            'form'        => array(
                'title'          => $form->post_title,
                'industry_type'  => get_post_meta( $form_id, '_e9_industry_type', true ),
                'start_date'     => get_post_meta( $form_id, '_e9_start_date', true ),
                'end_date'       => get_post_meta( $form_id, '_e9_end_date', true ),
                'surveyor_limit' => get_post_meta( $form_id, '_e9_surveyor_limit', true ),
                'healthcare_roles' => get_post_meta( $form_id, '_e9_healthcare_roles', true ),
                'questions'      => array_values( $questions ),
            ),
        );

        $filename_base = sanitize_title( $form->post_title );
        if ( '' === $filename_base ) {
            $filename_base = 'elite9-form-' . $form_id;
        }

        $json = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        if ( false === $json ) {
            wp_die( esc_html__( 'Could not encode form JSON.', 'elite9' ) );
        }

        nocache_headers();
        header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );
        header( 'Content-Disposition: attachment; filename="' . $filename_base . '.json"' );
        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public function handle_import_form() {
        if ( ! current_user_can( 'edit_e9_forms' ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'unauthorized' ) ) );
            exit;
        }

        if ( ! isset( $_POST['e9_import_form_nonce'] ) || ! wp_verify_nonce( $_POST['e9_import_form_nonce'], 'e9_import_form_action' ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'invalid_nonce' ) ) );
            exit;
        }

        if ( ! isset( $_FILES['e9_import_file'] ) || empty( $_FILES['e9_import_file']['tmp_name'] ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'missing_file' ) ) );
            exit;
        }

        if ( ! empty( $_FILES['e9_import_file']['error'] ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'upload_failed' ) ) );
            exit;
        }

        $raw = file_get_contents( $_FILES['e9_import_file']['tmp_name'] );
        if ( false === $raw ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'upload_failed' ) ) );
            exit;
        }

        $decoded = json_decode( $raw, true );
        if ( ! is_array( $decoded ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'invalid_json' ) ) );
            exit;
        }

        $import_form_data = ( isset( $decoded['form'] ) && is_array( $decoded['form'] ) ) ? $decoded['form'] : $decoded;
        $questions_raw = isset( $import_form_data['questions'] ) && is_array( $import_form_data['questions'] ) ? $import_form_data['questions'] : array();
        $sanitized_questions = array();

        foreach ( $questions_raw as $q ) {
            if ( ! is_array( $q ) ) {
                continue;
            }

            $type   = isset( $q['type'] ) && in_array( $q['type'], array( 'likert', 'text', 'wysiwyg' ), true ) ? $q['type'] : 'likert';
            $question_text = isset( $q['question'] ) ? ( $type === 'wysiwyg' ? wp_kses_post( $q['question'] ) : sanitize_textarea_field( $q['question'] ) ) : '';
            if ( '' === trim( $question_text ) ) {
                continue;
            }

            $domain = isset( $q['domain'] ) ? sanitize_text_field( $q['domain'] ) : '';
            $part   = isset( $q['part'] ) ? sanitize_text_field( $q['part'] ) : 'climate';
            $display_mode = isset( $q['display_mode'] ) ? sanitize_text_field( $q['display_mode'] ) : 'standalone';

            $sanitized_questions[] = array(
                'question' => $question_text,
                'domain'   => $domain,
                'type'     => $type,
                'part'     => $part,
                'display_mode' => $display_mode,
            );
        }

        if ( empty( $sanitized_questions ) ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'empty_questions' ) ) );
            exit;
        }

        $title      = isset( $import_form_data['title'] ) ? sanitize_text_field( $import_form_data['title'] ) : '';
        $industry   = isset( $import_form_data['industry_type'] ) ? sanitize_text_field( $import_form_data['industry_type'] ) : '';
        $start_date = isset( $import_form_data['start_date'] ) ? sanitize_text_field( $import_form_data['start_date'] ) : '';
        $end_date   = isset( $import_form_data['end_date'] ) ? sanitize_text_field( $import_form_data['end_date'] ) : '';
        $surveyor_limit = isset( $import_form_data['surveyor_limit'] ) && $import_form_data['surveyor_limit'] !== '' ? intval( $import_form_data['surveyor_limit'] ) : '';
        $healthcare_roles = isset( $import_form_data['healthcare_roles'] ) ? sanitize_textarea_field( $import_form_data['healthcare_roles'] ) : '';

        $target_form_id = wp_insert_post( array(
            'post_type'   => 'e9_form',
            'post_status' => 'publish',
            'post_title'  => ( '' !== $title ) ? $title : __( 'Imported Elite 9 Form', 'elite9' ),
        ) );

        if ( is_wp_error( $target_form_id ) || ! $target_form_id ) {
            wp_safe_redirect( $this->get_transfer_page_url( array( 'e9_import_error' => 'create_failed' ) ) );
            exit;
        }

        if ( '' !== $industry ) {
            update_post_meta( $target_form_id, '_e9_industry_type', $industry );
        }
        
        if ( '' !== $start_date ) {
            update_post_meta( $target_form_id, '_e9_start_date', $start_date );
        } else {
            delete_post_meta( $target_form_id, '_e9_start_date' );
        }

        if ( '' !== $end_date ) {
            update_post_meta( $target_form_id, '_e9_end_date', $end_date );
        } else {
            delete_post_meta( $target_form_id, '_e9_end_date' );
        }

        if ( '' !== $surveyor_limit ) {
            update_post_meta( $target_form_id, '_e9_surveyor_limit', $surveyor_limit );
        } else {
            delete_post_meta( $target_form_id, '_e9_surveyor_limit' );
        }

        if ( '' !== $healthcare_roles ) {
            update_post_meta( $target_form_id, '_e9_healthcare_roles', $healthcare_roles );
        } else {
            delete_post_meta( $target_form_id, '_e9_healthcare_roles' );
        }


        update_post_meta( $target_form_id, '_e9_questions', $sanitized_questions );

        $redirect = add_query_arg(
            array(
                'post'            => $target_form_id,
                'action'          => 'edit',
                'e9_imported'     => 1,
                'e9_import_count' => count( $sanitized_questions ),
            ),
            admin_url( 'post.php' )
        );

        wp_safe_redirect( $redirect );
        exit;
    }
    public function handle_seed_form() {
        $form_id = intval( $_REQUEST['e9_seed_form_id'] ?? 0 );
        if ( ! $form_id ) wp_die( 'Invalid form ID' );

        if ( ! current_user_can( 'edit_post', $form_id ) ) wp_die( 'Unauthorized' );
        check_admin_referer( 'e9_seed_form_nonce' );

        $template = $_REQUEST['template'] ?? '';
        
        $json_file = '';
        if ( $template === 'healthcare' ) {
            $json_file = E9_PLUGIN_PATH . 'healthcare-assessment.json';
        } elseif ( $template === 'lawfirm' ) {
            $json_file = E9_PLUGIN_PATH . 'law-firm-assessment.json';
        }

        if ( $json_file && file_exists( $json_file ) ) {
            $raw = file_get_contents( $json_file );
            if ( $raw ) {
                $decoded = json_decode( $raw, true );
                if ( is_array( $decoded ) ) {
                    $import_form_data = ( isset( $decoded['form'] ) && is_array( $decoded['form'] ) ) ? $decoded['form'] : $decoded;
                    $questions_raw = isset( $import_form_data['questions'] ) && is_array( $import_form_data['questions'] ) ? $import_form_data['questions'] : array();
                    $sanitized_questions = array();

                    foreach ( $questions_raw as $q ) {
                        if ( ! is_array( $q ) ) continue;

                        $type   = isset( $q['type'] ) && in_array( $q['type'], array( 'likert', 'text', 'wysiwyg' ), true ) ? $q['type'] : 'likert';
                        $question_text = isset( $q['question'] ) ? ( $type === 'wysiwyg' ? wp_kses_post( $q['question'] ) : sanitize_textarea_field( $q['question'] ) ) : '';
                        if ( '' === trim( $question_text ) ) continue;

                        $sanitized_questions[] = array(
                            'question' => $question_text,
                            'domain'   => isset( $q['domain'] ) ? sanitize_text_field( $q['domain'] ) : '',
                            'type'     => $type,
                            'part'     => isset( $q['part'] ) ? sanitize_text_field( $q['part'] ) : 'climate',
                            'display_mode' => isset( $q['display_mode'] ) ? sanitize_text_field( $q['display_mode'] ) : 'standalone',
                        );
                    }
                    if ( ! empty( $sanitized_questions ) ) {
                        update_post_meta( $form_id, '_e9_questions', $sanitized_questions );
                        
                        if ( isset( $import_form_data['industry_type'] ) ) {
                            update_post_meta( $form_id, '_e9_industry_type', sanitize_text_field( $import_form_data['industry_type'] ) );
                        }
                    }
                }
            }
        }
        
        wp_redirect( admin_url( 'post.php?post=' . $form_id . '&action=edit&e9_seeded=1' ) );
        exit;
    }

    public function seed_success_notice() {
        if ( isset( $_GET['e9_seeded'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>✅ Form questions seeded from the sample report template successfully!</p></div>';
        }

        if ( isset( $_GET['e9_imported'] ) ) {
            $count = isset( $_GET['e9_import_count'] ) ? intval( $_GET['e9_import_count'] ) : 0;
            echo '<div class="notice notice-success is-dismissible"><p>✅ Form imported from JSON successfully' . ( $count > 0 ? ' (' . esc_html( $count ) . ' questions).' : '.' ) . '</p></div>';
        }
    }
}

new E9_Form_Builder();
