<?php
/**
 * Fired during plugin initialization to set up Custom Post Types and Admin Columns
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_CPT_Setup {

    /**
     * Register Custom Post Types for the Elite 9 Engine
     */
    public function register_post_types() {

        // 1. Elite 9 Form (The Assessment Builder)
        $form_labels = array(
            'name'                  => _x( 'Elite 9 Forms', 'Post Type General Name', 'elite9' ),
            'singular_name'         => _x( 'Elite 9 Form', 'Post Type Singular Name', 'elite9' ),
            'menu_name'             => __( 'Elite 9', 'elite9' ),
            'name_admin_bar'        => __( 'Elite 9 Form', 'elite9' ),
            'archives'              => __( 'Form Archives', 'elite9' ),
            'attributes'            => __( 'Form Attributes', 'elite9' ),
            'parent_item_colon'     => __( 'Parent Form:', 'elite9' ),
            'all_items'             => __( 'All Forms', 'elite9' ),
            'add_new_item'          => __( 'Add New Form', 'elite9' ),
            'add_new'               => __( 'Add Form', 'elite9' ),
            'new_item'              => __( 'New Form', 'elite9' ),
            'edit_item'             => __( 'Edit Form', 'elite9' ),
            'update_item'           => __( 'Update Form', 'elite9' ),
            'view_item'             => __( 'View Form', 'elite9' ),
            'view_items'            => __( 'View Forms', 'elite9' ),
            'search_items'          => __( 'Search Form', 'elite9' ),
            'not_found'             => __( 'Not found', 'elite9' ),
            'not_found_in_trash'    => __( 'Not found in Trash', 'elite9' ),
        );
        $form_args = array(
            'label'                 => __( 'Elite 9 Form', 'elite9' ),
            'description'           => __( 'Elite 9 Leadership Assessments', 'elite9' ),
            'labels'                => $form_labels,
            'supports'              => array( 'title', 'revisions' ),
            'hierarchical'          => false,
            'public'                => false,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 30,
            'menu_icon'             => 'dashicons-clipboard',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => false,
            'can_export'            => true,
            'has_archive'           => false,
            'exclude_from_search'   => true,
            'publicly_queryable'    => false,
            'rewrite'               => false,
            'capability_type'       => 'e9_form',
            'map_meta_cap'          => true,
            'show_in_rest'          => false, // Disable Gutenberg for the form builder
        );
        register_post_type( 'e9_form', $form_args );

        // 2. Elite 9 Submission (The Assessment Results)
        $sub_labels = array(
            'name'                  => _x( 'Submissions', 'Post Type General Name', 'elite9' ),
            'singular_name'         => _x( 'Submission', 'Post Type Singular Name', 'elite9' ),
            'menu_name'             => __( 'Submissions', 'elite9' ),
            'all_items'             => __( 'All Submissions', 'elite9' ),
            'view_item'             => __( 'View Submission', 'elite9' ),
            'search_items'          => __( 'Search Submissions', 'elite9' ),
            'not_found'             => __( 'No submissions found', 'elite9' ),
            'not_found_in_trash'    => __( 'No submissions found in Trash', 'elite9' ),
        );
        $sub_args = array(
            'label'                 => __( 'Submission', 'elite9' ),
            'labels'                => $sub_labels,
            'supports'              => array( 'title' ),
            'hierarchical'          => false,
            'public'                => false,
            'show_ui'               => true,
            'show_in_menu'          => 'edit.php?post_type=e9_form', // Submenu under Forms
            'menu_position'         => null,
            'show_in_admin_bar'     => false,
            'show_in_nav_menus'     => false,
            'can_export'            => true,
            'has_archive'           => false,
            'exclude_from_search'   => true,
            'publicly_queryable'    => false,
            'rewrite'               => false,
            'capability_type'       => 'post',
            'capabilities' => array(
                'create_posts' => 'do_not_allow', // Admins shouldn't manually create submissions
            ),
            'map_meta_cap' => true, 
        );
        register_post_type( 'e9_submission', $sub_args );

        // 3. Elite 9 Target (The Company or Person being evaluated)
        $target_labels = array(
            'name'                  => _x( 'Targets', 'Post Type General Name', 'elite9' ),
            'singular_name'         => _x( 'Target', 'Post Type Singular Name', 'elite9' ),
            'menu_name'             => __( 'Targets', 'elite9' ),
            'all_items'             => __( 'All Targets', 'elite9' ),
            'add_new_item'          => __( 'Add New Target', 'elite9' ),
            'add_new'               => __( 'Add New', 'elite9' ),
            'edit_item'             => __( 'Edit Target', 'elite9' ),
            'view_item'             => __( 'View Target', 'elite9' ),
            'search_items'          => __( 'Search Targets', 'elite9' ),
        );
        // Target CPT removed as per request (targets are now fixed)

        // Domain CPT removed as per request
    }
    /**
     * Explicitly inject the "Add New" creation links and force the specific requested submenu order
     */
    public function fix_admin_menus() {
        $parent = 'edit.php?post_type=e9_form';

        // 1. Remove standard "Add New Form" shortcut from the menu block
        // remove_submenu_page( $parent, 'post-new.php?post_type=e9_form' );

        // 2. Force the exact requested layout array
        global $submenu;
        if ( isset($submenu[$parent]) ) {
            $items_by_slug = array();
            foreach ( $submenu[$parent] as $item ) {
                $items_by_slug[$item[2]] = $item;
            }

            $new_sub = array();
            $idx = 0;
            
            // 1. All Forms
            if ( isset($items_by_slug['edit.php?post_type=e9_form']) ) {
                $items_by_slug['edit.php?post_type=e9_form'][0] = 'All Forms';
                $new_sub[$idx++] = $items_by_slug['edit.php?post_type=e9_form'];
                unset($items_by_slug['edit.php?post_type=e9_form']);
            }

            // 2. Executive Dashboard
            if ( isset( $items_by_slug['elite9-dashboard'] ) ) {
                $new_sub[ $idx++ ] = $items_by_slug['elite9-dashboard'];
                unset( $items_by_slug['elite9-dashboard'] );
            }

            // 3. All Submissions — point to our custom table page
            $custom_sub_slug = 'e9-submissions';
            if ( isset( $items_by_slug[ $custom_sub_slug ] ) ) {
                $new_sub[ $idx++ ] = $items_by_slug[ $custom_sub_slug ];
                unset( $items_by_slug[ $custom_sub_slug ] );
            }
            // Remove the empty CPT list entry
            if ( isset( $items_by_slug['edit.php?post_type=e9_submission'] ) ) {
                unset( $items_by_slug['edit.php?post_type=e9_submission'] );
            }

            // Target and Domain CPTs removed.
            if ( isset($items_by_slug['edit.php?post_type=e9_target']) ) unset($items_by_slug['edit.php?post_type=e9_target']);

            // Catch anything else remaining just in case
            foreach ($items_by_slug as $slug => $item) {
                $new_sub[$idx++] = $item;
            }

            $submenu[$parent] = $new_sub;
        }
    }

    /**
     * Add Shortcode column to e9_form list
     */
    public function form_columns( $columns ) {
        $columns['e9_company_code'] = 'Company Code';
        $columns['e9_shortcode']    = 'Shortcode';
        return $columns;
    }

    /**
     * Render Shortcode column
     */
    public function form_custom_column( $column, $post_id ) {
        if ( $column === 'e9_company_code' ) {
            $code = get_post_meta( $post_id, '_e9_company_code', true );
            if ( ! empty( $code ) ) {
                echo '<div style="display:flex;align-items:center;gap:8px;">';
                echo '<code style="background:#1e3a5f;color:#facc15;padding:5px 12px;border-radius:6px;font-size:13px;font-weight:700;letter-spacing:1px;font-family:monospace;">' . esc_html( $code ) . '</code>';
                echo '<button type="button" class="button button-small e9-copy-code" data-code="' . esc_attr( $code ) . '" style="vertical-align:middle;">Copy</button>';
                echo '</div>';
            } else {
                echo '<em style="color:#aaa;">None</em>';
            }
        }
        if ( $column === 'e9_shortcode' ) {
            $shortcode = '[elite9_form id="' . $post_id . '"]';
            echo '<code style="background:#eee; padding:3px 8px; border-radius:4px; font-size:11px;">' . esc_html( $shortcode ) . '</code>';
            echo '<button type="button" class="button button-small e9-copy-shortcode" data-code="' . esc_attr($shortcode) . '" style="margin-left:5px; vertical-align:middle;">Copy</button>';
        }
    }

    /**
     * Output JS for the admin footer (copy shortcode and copy code functions)
     */
    public function admin_footer_scripts() {
        ?>
        <script>
        jQuery(document).ready(function($) {
            // Shortcode copy script
            $(document).on('click', '.e9-copy-shortcode, .e9-copy-code', function(e) {
                e.preventDefault();
                var code = $(this).data('code');
                var $btn = $(this);
                var originalText = $btn.text();

                var temp = $('<input>');
                $('body').append(temp);
                temp.val(code).select();
                document.execCommand('copy');
                temp.remove();

                $btn.text('Copied!');
                setTimeout(function(){ $btn.text(originalText); }, 2000);
            });
        });
        </script>
        <?php
    }

    /**
     * Add Submission columns
     */
    public function sub_columns( $columns ) {
        $columns['parent_form'] = 'Assessment Form';
        $columns['submitted_by'] = 'Submitted By';
        $columns['sub_actions'] = 'Actions';
        return $columns;
    }

    /**
     * Render Submission columns
     */
    public function sub_custom_column( $column, $post_id ) {
        if ( $column === 'parent_form' ) {
            $parent_id = wp_get_post_parent_id($post_id);
            if ($parent_id) {
                echo '<a href="' . get_edit_post_link($parent_id) . '">' . get_the_title($parent_id) . '</a>';
            } else { echo '-'; }
        }
        if ( $column === 'submitted_by' ) {
            $post = get_post($post_id);
            if ($post->post_author) {
                $user = get_userdata($post->post_author);
                if ($user) {
                    echo esc_html($user->display_name . ' (' . $user->user_email . ')');
                } else {
                    echo 'Unknown User';
                }
            } else {
                echo 'Guest';
            }
        }
        if ( $column === 'sub_actions' ) {
            $parent_id = wp_get_post_parent_id($post_id);
            echo '<a href="' . admin_url('admin.php?page=elite9-dashboard&sub_id_filter=' . $post_id . '&report_part=climate') . '" class="button button-small" style="margin-right:5px;">Climate Report</a>';
            echo '<a href="' . admin_url('admin.php?page=elite9-dashboard&sub_id_filter=' . $post_id . '&report_part=360') . '" class="button button-small" style="margin-right:5px;">360 Report</a>';
            echo '<a href="' . add_query_arg(array('edit_sub' => $post_id, 'id' => $parent_id), home_url('/')) . '" class="button button-small">Edit Form</a>';
        }
    }

    /**
     * Domains are now fixed and no longer use CPT.
     */
    public function migrate_legacy_domains() {
        // Obsolete
    }

    public function setup_roles_and_caps() {
        // Administrator gets all capabilities
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $caps = array(
                'edit_e9_form',
                'read_e9_form',
                'delete_e9_form',
                'edit_e9_forms',
                'edit_others_e9_forms',
                'publish_e9_forms',
                'read_private_e9_forms',
                'delete_e9_forms',
                'delete_private_e9_forms',
                'delete_published_e9_forms',
                'delete_others_e9_forms',
                'edit_private_e9_forms',
                'edit_published_e9_forms'
            );
            foreach ( $caps as $cap ) {
                $admin->add_cap( $cap );
            }
        }

        // Register Elite 9 Moderator Role
        $moderator_caps = array(
            'read'                      => true,
            'edit_e9_form'              => true,
            'read_e9_form'              => true,
            'delete_e9_form'            => true,
            'edit_e9_forms'             => true,
            'publish_e9_forms'          => true,
            'delete_e9_forms'           => true,
            'delete_published_e9_forms' => true,
            'edit_published_e9_forms'   => true,
            // Explicitly deny "others" caps
            'edit_others_e9_forms'      => false,
            'delete_others_e9_forms'    => false,
        );

        // add_role only works if it doesn't exist. If it does, we should update it.
        $mod_role = get_role( 'e9_moderator' );
        if ( ! $mod_role ) {
            add_role( 'e9_moderator', __( 'Elite 9 Moderator', 'elite9' ), $moderator_caps );
        } else {
            foreach ( $moderator_caps as $cap => $grant ) {
                if ( $grant ) {
                    $mod_role->add_cap( $cap );
                } else {
                    $mod_role->remove_cap( $cap );
                }
            }
        }

        // Register 360 Leader Role (identical capabilities to Moderator)
        $leader_role = get_role( 'e9_360_leader' );
        if ( ! $leader_role ) {
            add_role( 'e9_360_leader', __( '360 Leader', 'elite9' ), $moderator_caps );
        } else {
            foreach ( $moderator_caps as $cap => $grant ) {
                if ( $grant ) {
                    $leader_role->add_cap( $cap );
                } else {
                    $leader_role->remove_cap( $cap );
                }
            }
        }
    }

    public function restrict_e9_form_view( $query ) {
        if ( is_admin() && $query->is_main_query() ) {
            $post_type = $query->get( 'post_type' );
            if ( $post_type === 'e9_form' ) {
                if ( ! current_user_can( 'edit_others_e9_forms' ) ) {
                    $query->set( 'author', get_current_user_id() );
                }
            }
        }
    }

}
