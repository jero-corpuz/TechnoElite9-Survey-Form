<?php
/**
 * Plugin Name:       Elite 9 Form & Leadership Engine
 * Description:       Custom form builder for Elite 9 Leadership Assessment, automated scoring, and Executive Dashboard generation.
 * Version:           2.0.2
 * Author:            Jero
 * Text Domain:       elite9
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Define Constants
 */
define( 'E9_VERSION', '2.1.0' );
define( 'E9_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'E9_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
class Elite9_Form_Plugin {

    /**
     * The unique identifier of this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     */
    public function __construct() {
        if ( defined( 'E9_VERSION' ) ) {
            $this->version = E9_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'elite9form-plugin';

        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        require_once E9_PLUGIN_PATH . 'includes/class-e9-db.php';
        require_once E9_PLUGIN_PATH . 'includes/class-e9-cpt-setup.php';
        require_once E9_PLUGIN_PATH . 'admin/class-e9-form-builder.php';
        require_once E9_PLUGIN_PATH . 'admin/class-e9-submissions-admin.php';
        require_once E9_PLUGIN_PATH . 'admin/class-e9-dashboard.php';
        require_once E9_PLUGIN_PATH . 'admin/class-e9-report-generator.php';
        require_once E9_PLUGIN_PATH . 'admin/class-e9-settings.php';
        require_once E9_PLUGIN_PATH . 'public/class-e9-form-renderer.php';
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     */
    private function define_admin_hooks() {
        $plugin_admin = new E9_CPT_Setup();

        add_action( 'init', array( $plugin_admin, 'register_post_types' ) );
        add_action( 'init', array( $plugin_admin, 'migrate_legacy_domains' ), 11 );
        add_action( 'init', array( $plugin_admin, 'setup_roles_and_caps' ), 12 );
        add_action( 'admin_menu', array( $plugin_admin, 'fix_admin_menus' ), 99 );
        
        if ( is_admin() ) {
            add_filter( 'manage_e9_form_posts_columns', array( $plugin_admin, 'form_columns' ) );
            add_action( 'manage_e9_form_posts_custom_column', array( $plugin_admin, 'form_custom_column' ), 10, 2 );
            add_action( 'admin_footer', array( $plugin_admin, 'admin_footer_scripts' ) );

            add_filter( 'manage_e9_submission_posts_columns', array( $plugin_admin, 'sub_columns' ) );
            add_action( 'manage_e9_submission_posts_custom_column', array( $plugin_admin, 'sub_custom_column' ), 10, 2 );
            add_action( 'pre_get_posts', array( $plugin_admin, 'restrict_e9_form_view' ) );
        }
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     */
    private function define_public_hooks() {
        // Core functionality handles its own hooks via constructor instantiation in the included files.
        // E.g. E9_Form_Renderer runs its own action mapping.
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     */
    public function run() {
        // Executes the instantiated class.
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * Retrieve the version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }

}

/**
 * Create the custom DB table on plugin activation.
 */
function e9_activate_plugin() {
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-e9-db.php';
    E9_DB::create_table();
}
register_activation_hook( __FILE__, 'e9_activate_plugin' );

/**
 * Begins execution of the plugin.
 */
function run_elite9form_plugin() {
    $plugin = new Elite9_Form_Plugin();
    $plugin->run();
}
run_elite9form_plugin();

// Run a lightweight version check on every load to handle manual plugin updates
add_action( 'init', array( 'E9_DB', 'maybe_upgrade' ), 1 );
