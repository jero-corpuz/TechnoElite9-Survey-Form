<?php
/**
 * Elite 9 — Custom Submissions Admin List & Edit Page
 *
 * Replaces the empty e9_submission CPT list with a proper WP_List_Table
 * that reads directly from wp_elite9_submissions.
 *
 * Menu slug : admin.php?page=e9-submissions
 * Edit slug : admin.php?page=e9-submissions&action=edit&id={row_id}
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

// =============================================================================
// List Table class
// =============================================================================

class E9_Submissions_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array(
            'singular' => 'submission',
            'plural'   => 'submissions',
            'ajax'     => false,
        ) );
    }

    // ── Columns ───────────────────────────────────────────────────────────────

    public function get_columns() {
        return array(
            'cb'               => '<input type="checkbox">',
            'id'               => 'ID',
            'target_name'      => 'Person Evaluated',
            'target_role'      => 'Target Role',
            'target_department'=> 'Department',
            'participant_role' => 'Perspective',
            'form_id'          => 'Assessment Form',
            'e9li'             => 'E9LI Score',
            'user_id'          => 'Submitted By',
            'created_at'       => 'Date',
        );
    }

    public function get_sortable_columns() {
        return array(
            'id'               => array( 'id',               false ),
            'target_name'      => array( 'target_name',      false ),
            'target_role'      => array( 'target_role',      false ),
            'participant_role' => array( 'participant_role', false ),
            'e9li'             => array( 'e9li',             false ),
            'created_at'       => array( 'created_at',       true  ), // default sort
        );
    }

    protected function get_bulk_actions() {
        return array(
            'bulk_delete' => 'Delete',
        );
    }

    // ── Data ─────────────────────────────────────────────────────────────────

    public function prepare_items() {
        $per_page     = 20;
        $current_page = $this->get_pagenum();

        // Sorting
        $orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at';
        $order   = isset( $_GET['order'] ) && strtoupper( $_GET['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        // Search
        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

        // Filters
        $form_filter   = isset( $_GET['form_filter'] )   ? intval( $_GET['form_filter'] )   : 0;
        $role_filter   = isset( $_GET['role_filter'] )   ? sanitize_text_field( wp_unslash( $_GET['role_filter'] ) ) : '';

        global $wpdb;
        $table = E9_DB::table_name();

        $where   = array( '1=1' );
        $values  = array();

        if ( $search ) {
            $where[]  = '(target_name LIKE %s OR target_role LIKE %s OR participant_role LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $values[] = $like;
            $values[] = $like;
            $values[] = $like;
        }
        if ( $form_filter ) {
            $where[]  = 'form_id = %d';
            $values[] = $form_filter;
        }
        if ( $role_filter ) {
            $where[]  = 'participant_role = %s';
            $values[] = $role_filter;
        }

        $where_sql = implode( ' AND ', $where );
        
        if ( ! current_user_can( 'edit_others_e9_forms' ) ) {
            $user_id = get_current_user_id();
            $user_forms = get_posts( array(
                'post_type'      => 'e9_form',
                'author'         => $user_id,
                'fields'         => 'ids',
                'posts_per_page' => -1,
            ) );
            if ( empty( $user_forms ) ) {
                $where_sql .= " AND 1=0"; // User owns no forms
            } else {
                $in_clause = implode( ',', array_map( 'intval', $user_forms ) );
                $where_sql .= " AND form_id IN ($in_clause)";
            }
        }

        // Allowed sort columns
        $allowed_cols = array( 'id', 'target_name', 'target_role', 'participant_role', 'created_at' );
        if ( ! in_array( $orderby, $allowed_cols, true ) ) {
            $orderby = 'created_at';
        }

        // Total count
        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
        $total_items = empty( $values )
            ? (int) $wpdb->get_var( $count_sql )
            : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $values ) );

        $offset  = ( $current_page - 1 ) * $per_page;

        // Fetch rows (we join e9li from score_data via JSON — just pull full rows)
        $data_sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $params   = array_merge( $values, array( $per_page, $offset ) );
        $rows_raw = $wpdb->get_results( $wpdb->prepare( $data_sql, $params ) );

        // Decode score_data and extract e9li for display
        $rows = array();
        foreach ( $rows_raw as $r ) {
            $sd = json_decode( $r->score_data, true );
            $r->score_data_decoded = is_array( $sd ) ? $sd : array();
            $r->e9li_display       = isset( $sd['e9li'] ) ? number_format( floatval( $sd['e9li'] ), 2 ) : '—';
            $rows[] = $r;
        }

        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil( $total_items / $per_page ),
        ) );

        $this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
        $this->items = $rows;
    }

    // ── Cell renderers ────────────────────────────────────────────────────────

    protected function column_cb( $item ) {
        return '<input type="checkbox" name="submission_ids[]" value="' . esc_attr( $item->id ) . '">';
    }

    protected function column_id( $item ) {
        $edit_url   = admin_url( 'admin.php?page=e9-submissions&action=edit&id=' . $item->id );
        $delete_url = wp_nonce_url(
            admin_url( 'admin.php?page=e9-submissions&action=delete&id=' . $item->id ),
            'e9_delete_sub_' . $item->id
        );

        $actions = array(
            'edit'   => '<a href="' . esc_url( $edit_url ) . '">Edit</a>',
            'delete' => '<a href="' . esc_url( $delete_url ) . '" onclick="return confirm(\'Delete this submission?\');" style="color:#dc2626;">Delete</a>',
        );

        return '<strong>#' . esc_html( $item->id ) . '</strong>' . $this->row_actions( $actions );
    }

    protected function column_target_name( $item ) {
        $edit_url = admin_url( 'admin.php?page=e9-submissions&action=edit&id=' . $item->id );
        return '<a href="' . esc_url( $edit_url ) . '"><strong>' . ( $item->target_name ? esc_html( $item->target_name ) : '<em style="color:#94a3b8;">—</em>' ) . '</strong></a>';
    }

    protected function column_target_role( $item ) {
        return $item->target_role ? esc_html( $item->target_role ) : '<em style="color:#94a3b8;">—</em>';
    }

    protected function column_target_department( $item ) {
        return $item->target_department ? esc_html( $item->target_department ) : '<em style="color:#94a3b8;">—</em>';
    }

    protected function column_participant_role( $item ) {
        $colors = array(
            'self'           => '#1e40af:#dbeafe',
            'supervisor'     => '#065f46:#d1fae5',
            'peers'          => '#6d28d9:#ede9fe',
            'direct reports' => '#92400e:#fef3c7',
        );
        $key   = strtolower( $item->participant_role );
        $style = isset( $colors[ $key ] ) ? $colors[ $key ] : '#334155:#f1f5f9';
        list( $color, $bg ) = explode( ':', $style );
        return '<span style="background:' . $bg . ';color:' . $color . ';padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;">'
            . esc_html( $item->participant_role ) . '</span>';
    }

    protected function column_form_id( $item ) {
        if ( ! $item->form_id ) return '<em style="color:#94a3b8;">—</em>';
        $title = get_the_title( $item->form_id );
        return $title
            ? '<a href="' . esc_url( get_edit_post_link( $item->form_id ) ) . '">' . esc_html( $title ) . '</a>'
            : '#' . $item->form_id;
    }

    protected function column_e9li( $item ) {
        $val = $item->e9li_display;
        if ( $val === '—' ) return '<em style="color:#94a3b8;">—</em>';
        $score = floatval( str_replace( ',', '', $val ) );
        $color = $score >= 4 ? '#16a34a' : ( $score >= 3 ? '#d97706' : '#dc2626' );
        return '<strong style="color:' . $color . ';">' . esc_html( $val ) . '</strong>';
    }

    protected function column_user_id( $item ) {
        if ( ! $item->user_id ) return '<em style="color:#94a3b8;">Guest</em>';
        $user = get_userdata( $item->user_id );
        return $user ? esc_html( $user->display_name ) : '<em>User #' . $item->user_id . '</em>';
    }

    protected function column_created_at( $item ) {
        return esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $item->created_at ) ) );
    }

    protected function column_default( $item, $column_name ) {
        return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '—';
    }
}


// =============================================================================
// Admin page controller
// =============================================================================

class E9_Submissions_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_page' ), 20 );
        // Redirect the old CPT URL to our custom page
        add_action( 'load-edit.php', array( $this, 'redirect_cpt_list' ) );
    }

    public function register_page() {
        add_submenu_page(
            'edit.php?post_type=e9_form',
            __( 'All Submissions', 'elite9' ),
            __( 'All Submissions', 'elite9' ),
            'edit_e9_forms',
            'e9-submissions',
            array( $this, 'render_page' )
        );
    }

    /**
     * Redirect edit.php?post_type=e9_submission to our custom page.
     */
    public function redirect_cpt_list() {
        if ( isset( $_GET['post_type'] ) && $_GET['post_type'] === 'e9_submission' ) {
            wp_redirect( admin_url( 'admin.php?page=e9-submissions' ) );
            exit;
        }
    }

    // ── Main page dispatcher ──────────────────────────────────────────────────

    public function render_page() {
        $action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';

        switch ( $action ) {
            case 'edit':
                $this->render_edit_page();
                break;
            case 'delete':
                $this->handle_delete();
                break;
            default:
                $this->handle_bulk_actions();
                $this->render_list_page();
        }
    }

    // ── List Page ─────────────────────────────────────────────────────────────

    private function render_list_page() {
        $table = new E9_Submissions_List_Table();
        $table->prepare_items();

        $all_forms = get_posts( array( 'post_type' => 'e9_form', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $form_filter = isset( $_GET['form_filter'] ) ? intval( $_GET['form_filter'] ) : 0;
        $role_filter = isset( $_GET['role_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['role_filter'] ) ) : '';
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">All Submissions</h1>
            <hr class="wp-header-end">

            <?php if ( isset( $_GET['msg'] ) ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo esc_html( urldecode( $_GET['msg'] ) ); ?></p>
                </div>
            <?php endif; ?>

            <?php
            // Search box & filters
            echo '<form method="get" style="display:flex;align-items:center;gap:10px;margin:16px 0;flex-wrap:wrap;">';
            echo '<input type="hidden" name="page" value="e9-submissions">';
            $table->search_box( 'Search', 'e9_sub_search' );

            // Form filter
            echo '<select name="form_filter" onchange="this.form.submit()" style="height:32px;">';
            echo '<option value="">— All Forms —</option>';
            foreach ( $all_forms as $f ) {
                $sel = ( $form_filter === $f->ID ) ? 'selected' : '';
                echo '<option value="' . esc_attr( $f->ID ) . '" ' . $sel . '>' . esc_html( get_the_title( $f->ID ) ) . '</option>';
            }
            echo '</select>';

            // Perspective filter
            echo '<select name="role_filter" onchange="this.form.submit()" style="height:32px;">';
            echo '<option value="">— All Perspectives —</option>';
            foreach ( array( 'Self', 'Supervisor', 'Peers', 'Direct Reports' ) as $r ) {
                $sel = ( $role_filter === $r ) ? 'selected' : '';
                echo '<option value="' . esc_attr( $r ) . '" ' . $sel . '>' . esc_html( $r ) . '</option>';
            }
            echo '</select>';

            echo '</form>';
            ?>

            <form method="post">
                <input type="hidden" name="page" value="e9-submissions">
                <?php
                wp_nonce_field( 'e9_bulk_submissions' );
                $table->display();
                ?>
            </form>
        </div>
        <?php
    }

    // ── Bulk action handler ───────────────────────────────────────────────────

    private function handle_bulk_actions() {
        if (
            isset( $_POST['action'] ) &&
            $_POST['action'] === 'bulk_delete' &&
            ! empty( $_POST['submission_ids'] ) &&
            check_admin_referer( 'e9_bulk_submissions' )
        ) {
            global $wpdb;
            $ids = array_map( 'intval', (array) $_POST['submission_ids'] );
            foreach ( $ids as $id ) {
                $wpdb->delete( E9_DB::table_name(), array( 'id' => $id ), array( '%d' ) );
            }
            wp_redirect( admin_url( 'admin.php?page=e9-submissions&msg=' . urlencode( count( $ids ) . ' submission(s) deleted.' ) ) );
            exit;
        }
    }

    // ── Single Delete ─────────────────────────────────────────────────────────

    private function handle_delete() {
        $id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
        if ( ! $id || ! check_admin_referer( 'e9_delete_sub_' . $id ) ) {
            wp_die( 'Invalid request.' );
        }
        global $wpdb;
        $wpdb->delete( E9_DB::table_name(), array( 'id' => $id ), array( '%d' ) );
        wp_redirect( admin_url( 'admin.php?page=e9-submissions&msg=' . urlencode( 'Submission #' . $id . ' deleted.' ) ) );
        exit;
    }

    // ── Edit Page ─────────────────────────────────────────────────────────────

    private function render_edit_page() {
        $id  = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
        $sub = $id ? E9_DB::get_by_id( $id ) : null;

        if ( ! $sub ) {
            echo '<div class="wrap"><div class="notice notice-error"><p>Submission not found.</p></div></div>';
            return;
        }

        // Handle save
        if ( isset( $_POST['e9_edit_sub_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['e9_edit_sub_nonce'] ) ), 'e9_edit_sub_' . $id ) ) {
            $data = array(
                'target_name'       => sanitize_text_field( wp_unslash( $_POST['target_name'] ?? '' ) ),
                'target_role'       => sanitize_text_field( wp_unslash( $_POST['target_role'] ?? '' ) ),
                'target_department' => sanitize_text_field( wp_unslash( $_POST['target_department'] ?? '' ) ),
                'participant_role'  => sanitize_text_field( wp_unslash( $_POST['participant_role'] ?? '' ) ),
                'user_id'           => intval( $_POST['user_id'] ?? $sub->user_id ),
            );

            // Allow editing the access token (regenerate if checkbox ticked)
            if ( ! empty( $_POST['regenerate_token'] ) ) {
                $data['access_token'] = bin2hex( random_bytes( 16 ) );
            }

            E9_DB::update( $id, $data );

            // Re-fetch to show updated data
            $sub = E9_DB::get_by_id( $id );
            $notice = '<div class="notice notice-success is-dismissible"><p>Submission #' . $id . ' updated successfully.</p></div>';
        }

        $score_data   = $sub->score_data;
        $all_forms    = get_posts( array( 'post_type' => 'e9_form', 'posts_per_page' => -1 ) );
        $form_title   = $sub->form_id ? get_the_title( $sub->form_id ) : '—';
        ?>
        <div class="wrap">
            <h1>Edit Submission <a href="<?php echo esc_url( admin_url( 'admin.php?page=e9-submissions' ) ); ?>" class="page-title-action">← Back to List</a></h1>
            <hr class="wp-header-end">

            <?php echo isset( $notice ) ? $notice : ''; ?>

            <style>
                .e9-edit-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; max-width: 900px; margin-top: 20px; }
                .e9-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; }
                .e9-card h2 { margin-top: 0; font-size: 15px; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; }
                .e9-field { margin-bottom: 16px; }
                .e9-field label { display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #64748b; margin-bottom: 4px; }
                .e9-field input, .e9-field select { width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
                .e9-field input:focus, .e9-field select:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
                .e9-save-btn { background: #0f172a; color: #fff; border: none; padding: 10px 24px; border-radius: 6px; font-size: 14px; font-weight: 700; cursor: pointer; }
                .e9-save-btn:hover { background: #1e293b; }
                .e9-score-table { width: 100%; border-collapse: collapse; font-size: 13px; }
                .e9-score-table th { background: #f8fafc; padding: 8px 10px; text-align: left; color: #475569; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
                .e9-score-table td { padding: 8px 10px; border-bottom: 1px solid #f8fafc; color: #334155; }
                .e9-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
                .e9-info-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; }
                .e9-info-row span:first-child { color: #64748b; }
                .e9-info-row span:last-child { font-weight: 600; color: #0f172a; }
            </style>

            <div class="e9-edit-grid">

                <!-- Left: Editable fields -->
                <div>
                    <form method="post">
                        <?php wp_nonce_field( 'e9_edit_sub_' . $id, 'e9_edit_sub_nonce' ); ?>

                        <div class="e9-card">
                            <h2>📋 Submission Details</h2>

                            <div class="e9-field">
                                <label>Person Evaluated</label>
                                <input type="text" name="target_name" value="<?php echo esc_attr( $sub->target_name ); ?>">
                            </div>
                            <div class="e9-field">
                                <label>Target Role</label>
                                <input type="text" name="target_role" value="<?php echo esc_attr( $sub->target_role ); ?>">
                            </div>
                            <div class="e9-field">
                                <label>Department</label>
                                <input type="text" name="target_department" value="<?php echo esc_attr( $sub->target_department ); ?>">
                            </div>
                            <div class="e9-field">
                                <label>Perspective (Participant Role)</label>
                                <select name="participant_role">
                                    <?php foreach ( array( 'Self', 'Supervisor', 'Peers', 'Direct Reports' ) as $r ) : ?>
                                        <option value="<?php echo esc_attr( $r ); ?>" <?php selected( $sub->participant_role, $r ); ?>><?php echo esc_html( $r ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="e9-field">
                                <label>Submitted By (User ID)</label>
                                <input type="number" name="user_id" value="<?php echo esc_attr( $sub->user_id ); ?>" min="0">
                                <?php
                                if ( $sub->user_id ) {
                                    $u = get_userdata( $sub->user_id );
                                    if ( $u ) {
                                        echo '<small style="color:#64748b;"> → ' . esc_html( $u->display_name ) . ' (' . esc_html( $u->user_email ) . ')</small>';
                                    }
                                } else {
                                    echo '<small style="color:#64748b;"> → Guest (0 = no account)</small>';
                                }
                                ?>
                            </div>
                            <div class="e9-field">
                                <label><input type="checkbox" name="regenerate_token" value="1"> Regenerate Access Token</label>
                                <small style="display:block;color:#64748b;margin-top:4px;">Current token: <code style="font-size:11px;"><?php echo esc_html( $sub->access_token ); ?></code></small>
                            </div>

                            <button type="submit" class="e9-save-btn">💾 Save Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Right: Read-only info + scores -->
                <div>
                    <div class="e9-card" style="margin-bottom:20px;">
                        <h2>📈 Generated Reports</h2>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <?php
                            $climate_url = home_url( '?e9_result=' . $sub->id . '&report_part=climate' );
                            $url_360     = home_url( '?e9_result=' . $sub->id . '&report_part=360' );
                            ?>
                            <a href="<?php echo esc_url( $climate_url ); ?>" target="_blank" class="button button-secondary" style="display:inline-flex;align-items:center;padding:5px 15px;height:auto;">
                                <span class="dashicons dashicons-media-document" style="margin-right:5px;"></span> Export PDF
                            </a>
                            <a href="<?php echo esc_url( $climate_url ); ?>" target="_blank" class="button button-primary" style="display:inline-flex;align-items:center;padding:5px 15px;height:auto;">
                                View Climate Report
                            </a>
                            <a href="<?php echo esc_url( $url_360 ); ?>" target="_blank" class="button button-primary" style="display:inline-flex;align-items:center;padding:5px 15px;height:auto;">
                                View 360 Report
                            </a>
                        </div>
                        <p class="description" style="margin-top: 10px;">Clicking these will open the public reports where you can use the built-in PDF export tool.</p>
                    </div>

                    <div class="e9-card" style="margin-bottom:20px;">
                        <h2>ℹ️ Meta Information</h2>
                        <div class="e9-info-row"><span>Submission ID</span><span>#<?php echo esc_html( $sub->id ); ?></span></div>
                        <div class="e9-info-row"><span>Assessment Form</span><span><?php echo esc_html( $form_title ); ?></span></div>
                        <div class="e9-info-row"><span>E9LI Score</span>
                            <span style="color:<?php $s = floatval( $score_data['e9li'] ?? 0 ); echo $s >= 4 ? '#16a34a' : ( $s >= 3 ? '#d97706' : '#dc2626' ); ?>;">
                                <?php echo isset( $score_data['e9li'] ) ? number_format( floatval( $score_data['e9li'] ), 2 ) : '—'; ?>
                            </span>
                        </div>
                        <div class="e9-info-row"><span>Climate E9LI</span><span><?php echo isset( $score_data['climate_e9li'] ) ? number_format( floatval( $score_data['climate_e9li'] ), 2 ) : '—'; ?></span></div>
                        <div class="e9-info-row"><span>360 E9LI</span><span><?php echo isset( $score_data['360_e9li'] ) ? number_format( floatval( $score_data['360_e9li'] ), 2 ) : '—'; ?></span></div>
                        <div class="e9-info-row"><span>Submitted</span><span><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' g:i A', strtotime( $sub->created_at ) ) ); ?></span></div>
                        <div class="e9-info-row"><span>Last Updated</span><span><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' g:i A', strtotime( $sub->updated_at ) ) ); ?></span></div>
                    </div>

                    <?php if ( ! empty( $score_data['domains'] ) ) : ?>
                    <div class="e9-card">
                        <h2>📊 Domain Scores</h2>
                        <table class="e9-score-table">
                            <thead><tr><th>Domain</th><th>Score</th></tr></thead>
                            <tbody>
                            <?php foreach ( $score_data['domains'] as $domain => $avg ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $domain ); ?></td>
                                    <td>
                                        <?php
                                        $avg_f = floatval( $avg );
                                        $c = $avg_f >= 4 ? '#16a34a' : ( $avg_f >= 3 ? '#d97706' : '#dc2626' );
                                        echo '<strong style="color:' . $c . ';">' . number_format( $avg_f, 2 ) . '</strong>';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ( ! empty( $score_data['responses'] ) ) : ?>
            <div class="e9-card" style="max-width:900px; margin-top:24px;">
                <h2>📝 Individual Responses</h2>
                <table class="e9-score-table">
                    <thead><tr><th>#</th><th>Question</th><th>Domain</th><th>Part</th><th>Answer</th></tr></thead>
                    <tbody>
                    <?php foreach ( $score_data['responses'] as $idx => $resp ) :
                        // Skip instructional/paragraph questions (wysiwyg type or null answer)
                        if ( ( $resp['type'] ?? '' ) === 'wysiwyg' || is_null( $resp['answer'] ?? null ) ) continue;
                    ?>
                        <tr>
                            <td style="color:#94a3b8;"><?php echo intval( $idx ) + 1; ?></td>
                            <td><?php echo esc_html( $resp['question'] ); ?></td>
                            <td><span style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:11px;"><?php echo esc_html( $resp['domain'] ?? '' ); ?></span></td>
                            <td><span style="background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:4px;font-size:11px;"><?php echo esc_html( $resp['part'] ?? 'climate' ); ?></span></td>
                            <td>
                                <?php
                                $ans = $resp['answer'];
                                if ( is_numeric( $ans ) ) {
                                    $stars = str_repeat( '★', intval( $ans ) ) . str_repeat( '☆', 5 - intval( $ans ) );
                                    echo '<span style="color:#f59e0b;">' . $stars . '</span> <span style="color:#64748b;font-size:12px;">(' . $ans . '/5)</span>';
                                } else {
                                    echo '<em>' . esc_html( $ans ) . '</em>';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

new E9_Submissions_Admin();
