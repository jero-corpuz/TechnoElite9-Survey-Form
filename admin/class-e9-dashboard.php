<?php
/**
 * Elite 9 Executive Dashboard
 *
 * Handles data aggregation and delegates all HTML rendering
 * to individual template files located in admin/templates/.
 *
 * Template files (admin/templates/):
 *   - dashboard-header.php
 *   - dashboard-metrics.php
 *   - dashboard-radar.php
 *   - dashboard-competency-breakdown.php
 *   - dashboard-strengths.php
 *   - dashboard-areas-improvement.php
 *   - dashboard-heatmap.php
 *   - dashboard-risk-indicators.php
 *   - dashboard-open-ended.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_Dashboard {

    /** Absolute path to the templates directory */
    private $template_dir;

    public function __construct() {
        $this->template_dir = plugin_dir_path( __FILE__ ) . 'templates/';
        add_action( 'admin_menu',            array( $this, 'register_dashboard_page' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_assets' ) );
    }

    // -------------------------------------------------------------------------
    // Asset Enqueuing
    // -------------------------------------------------------------------------

    public function enqueue_dashboard_assets( $hook ) {
        if ( strpos( $hook, 'elite9-dashboard' ) === false ) {
            return;
        }

        wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );
        wp_enqueue_style(  'e9-dashboard-style',  E9_PLUGIN_URL . 'admin/css/e9-dashboard.css', array(), '1.2' );
        wp_enqueue_script( 'e9-dashboard-script', E9_PLUGIN_URL . 'admin/js/e9-dashboard.js',  array( 'jquery', 'chart-js' ), '1.2', true );
    }

    // -------------------------------------------------------------------------
    // Menu Registration
    // -------------------------------------------------------------------------

    public function register_dashboard_page() {
        add_submenu_page(
            'edit.php?post_type=e9_form',
            __( 'Elite 9 Dashboard', 'elite9' ),
            __( 'Executive Dashboard', 'elite9' ),
            'edit_e9_forms',
            'elite9-dashboard',
            array( $this, 'render_dashboard' )
        );
    }

    // -------------------------------------------------------------------------
    // Helper: Load a template file with variables in scope
    // -------------------------------------------------------------------------

    private function load_template( $template_name, $vars = array() ) {
        $file = $this->template_dir . $template_name;
        if ( ! file_exists( $file ) ) {
            echo '<p style="color:red;">Template not found: ' . esc_html( $template_name ) . '</p>';
            return;
        }
        // Extract variables into local scope so templates can use them directly
        extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
        include $file;
    }

    // -------------------------------------------------------------------------
    // Data Aggregation
    // -------------------------------------------------------------------------

    private function aggregate_submissions( $submissions ) {
        $domain_aggregates   = array();
        $target_aggregates   = array();
        $question_stats      = array();
        $open_ended_feedback = array();

        $overall_e9li_sum = 0;
        $processed_count  = 0;

        foreach ( $submissions as $sub ) {
            $score_data  = $sub->score_data;
            $target_name = $sub->target_role;
            $role        = $sub->participant_role;

            if ( ! is_array( $score_data ) ) continue;

            $processed_count++;
            $role_lower = strtolower( $role );

            // Determine which part we're reporting on (if any specific part is requested)
            $report_part = isset($_GET['report_part']) ? sanitize_text_field($_GET['report_part']) : 'all';

            // --- E9LI ---
            $e9li_key = 'e9li';
            if ($report_part === 'climate') $e9li_key = 'climate_e9li';
            if ($report_part === '360') $e9li_key = '360_e9li';

            if ( isset( $score_data[$e9li_key] ) ) {
                $overall_e9li_sum += floatval( $score_data[$e9li_key] );
            }

            // --- Domain-level aggregation ---
            $domains_key = 'domains';
            if ($report_part === 'climate') $domains_key = 'climate_domains';
            if ($report_part === '360') $domains_key = '360_domains';

            if ( isset( $score_data[$domains_key] ) && is_array( $score_data[$domains_key] ) ) {
                foreach ( $score_data[$domains_key] as $domain => $score ) {
                    if ( ! isset( $domain_aggregates[$domain] ) ) {
                        $domain_aggregates[$domain] = array(
                            'sum' => 0, 'count' => 0,
                            'self_sum' => 0, 'self_count' => 0,
                            'manager_sum' => 0, 'manager_count' => 0,
                            'peers_sum' => 0, 'peers_count' => 0,
                        );
                    }
                    $domain_aggregates[$domain]['sum'] += floatval( $score );
                    $domain_aggregates[$domain]['count']++;

                    if ( $role_lower === 'self' ) {
                        $domain_aggregates[$domain]['self_sum']   += floatval( $score );
                        $domain_aggregates[$domain]['self_count']++;
                    } elseif ( $role_lower === 'manager' || $role_lower === 'supervisor' ) {
                        $domain_aggregates[$domain]['manager_sum']   += floatval( $score );
                        $domain_aggregates[$domain]['manager_count']++;
                    } else {
                        $domain_aggregates[$domain]['peers_sum']   += floatval( $score );
                        $domain_aggregates[$domain]['peers_count']++;
                    }
                }
            }

            // --- Target-level aggregation ---
            if ( $target_name ) {
                if ( ! isset( $target_aggregates[$target_name] ) ) {
                    $target_aggregates[$target_name] = array(
                        'e9li_sum' => 0, 'e9li_count' => 0,
                        'self_scores'  => array(),
                        'other_scores' => array(),
                        'domains'      => array(),
                    );
                }
                if ( isset( $score_data[$e9li_key] ) ) {
                    $target_aggregates[$target_name]['e9li_sum'] += floatval( $score_data[$e9li_key] );
                    $target_aggregates[$target_name]['e9li_count']++;
                }
                if ( isset( $score_data[$domains_key] ) && is_array( $score_data[$domains_key] ) ) {
                    foreach ( $score_data[$domains_key] as $domain => $score ) {
                        if ( ! isset( $target_aggregates[$target_name]['domains'][$domain] ) ) {
                            $target_aggregates[$target_name]['domains'][$domain] = array( 'sum' => 0, 'count' => 0 );
                        }
                        $target_aggregates[$target_name]['domains'][$domain]['sum']   += floatval( $score );
                        $target_aggregates[$target_name]['domains'][$domain]['count']++;

                        if ( $role_lower === 'self' ) {
                            $target_aggregates[$target_name]['self_scores'][$domain][]  = floatval( $score );
                        } else {
                            $target_aggregates[$target_name]['other_scores'][$domain][] = floatval( $score );
                        }
                    }
                }
            }

            // --- Question-level aggregation ---
            if ( ! isset( $score_data['responses'] ) ) continue;

            foreach ( $score_data['responses'] as $q_data ) {
                $q_text = $q_data['question'];
                $domain  = $q_data['domain'];
                $ans     = $q_data['answer'];
                $part    = $q_data['part'] ?? 'climate';

                if ($report_part !== 'all' && $part !== $report_part) {
                    continue; // Skip questions not in the requested part
                }

                // Open-ended (non-numeric) answers
                if ( ! is_numeric( $ans ) ) {
                    if ( ! empty( trim( $ans ) ) ) {
                        $open_ended_feedback[$q_text][] = trim( $ans );
                    }
                    continue;
                }

                if ( ! isset( $question_stats[$domain][$q_text] ) ) {
                    $question_stats[$domain][$q_text] = array(
                        'part'         => $part,
                        'self_sum'     => 0, 'self_count'    => 0,
                        'manager_sum'  => 0, 'manager_count' => 0,
                        'peers_sum'    => 0, 'peers_count'   => 0,
                    );
                }
                if ( $role_lower === 'self' ) {
                    $question_stats[$domain][$q_text]['self_sum']   += $ans;
                    $question_stats[$domain][$q_text]['self_count']++;
                } elseif ( $role_lower === 'manager' || $role_lower === 'supervisor' ) {
                    $question_stats[$domain][$q_text]['manager_sum']   += $ans;
                    $question_stats[$domain][$q_text]['manager_count']++;
                } else {
                    $question_stats[$domain][$q_text]['peers_sum']   += $ans;
                    $question_stats[$domain][$q_text]['peers_count']++;
                }
            }
        }

        return array(
            'domain_aggregates'   => $domain_aggregates,
            'target_aggregates'   => $target_aggregates,
            'question_stats'      => $question_stats,
            'open_ended_feedback' => $open_ended_feedback,
            'overall_e9li_sum'    => $overall_e9li_sum,
            'processed_count'     => $processed_count,
        );
    }

    // -------------------------------------------------------------------------
    // Build Domain Chart Vectors
    // -------------------------------------------------------------------------

    private function build_domain_vectors( $domain_aggregates ) {
        $domain_labels          = array();
        $domain_averages        = array();
        $domain_self_averages   = array();
        $domain_manager_averages = array();
        $domain_peers_averages  = array();
        $domain_wo_self_averages = array();

        foreach ( $domain_aggregates as $domain => $data ) {
            $domain_labels[] = $domain;
            $domain_averages[] = $data['count'] > 0 ? round( $data['sum'] / $data['count'], 2 ) : 0;
            $domain_self_averages[]    = $data['self_count']    > 0 ? round( $data['self_sum']    / $data['self_count'],    2 ) : 0;
            $domain_manager_averages[] = $data['manager_count'] > 0 ? round( $data['manager_sum'] / $data['manager_count'], 2 ) : 0;
            $domain_peers_averages[]   = $data['peers_count']   > 0 ? round( $data['peers_sum']   / $data['peers_count'],   2 ) : 0;

            $wo_self_cnt = $data['manager_count'] + $data['peers_count'];
            $wo_self_sum = $data['manager_sum']   + $data['peers_sum'];
            $domain_wo_self_averages[] = $wo_self_cnt > 0 ? round( $wo_self_sum / $wo_self_cnt, 2 ) : 0;
        }

        return compact(
            'domain_labels', 'domain_averages',
            'domain_self_averages', 'domain_manager_averages',
            'domain_peers_averages', 'domain_wo_self_averages'
        );
    }

    // -------------------------------------------------------------------------
    // Build Strengths & Improvement Lists
    // -------------------------------------------------------------------------

    private function build_flat_questions( $question_stats ) {
        $flat_questions = array();

        foreach ( $question_stats as $domain => $qs ) {
            foreach ( $qs as $q_text => $stats ) {
                $wo_self_cnt = $stats['manager_count'] + $stats['peers_count'];
                $wo_self_sum = $stats['manager_sum']   + $stats['peers_sum'];
                $wo_self_avg = $wo_self_cnt > 0 ? round( $wo_self_sum / $wo_self_cnt, 2 ) : 0;

                if ( $wo_self_cnt > 0 ) {
                    $flat_questions[] = array(
                        'domain'       => $domain,
                        'question'     => $q_text,
                        'wo_self_avg'  => $wo_self_avg,
                    );
                }
            }
        }

        usort( $flat_questions, function( $a, $b ) {
            return $b['wo_self_avg'] <=> $a['wo_self_avg'];
        });

        return $flat_questions;
    }

    // -------------------------------------------------------------------------
    // Main Render Entry-Point
    // -------------------------------------------------------------------------

    public function render_dashboard() {

        // --- Filters ---
        $selected_target  = isset( $_GET['target_filter'] )  ? sanitize_text_field( wp_unslash( $_GET['target_filter'] ) )  : '';
        $selected_form    = isset( $_GET['form_filter'] )    ? intval( $_GET['form_filter'] )    : 0;
        $sub_id_filter    = isset( $_GET['sub_id_filter'] )  ? intval( $_GET['sub_id_filter'] )  : 0;
        $report_part      = isset( $_GET['report_part'] )    ? sanitize_text_field( $_GET['report_part'] ) : 'all';
        $company_filter   = isset( $_GET['company_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['company_filter'] ) ) : '';

        // If a company_filter code is set, auto-select the matching form
        if ( $company_filter && ! $selected_form ) {
            global $wpdb;
            $form_by_code = $wpdb->get_var( $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_e9_company_code' AND meta_value = %s LIMIT 1",
                strtoupper( $company_filter )
            ) );
            if ( $form_by_code ) {
                $selected_form = intval( $form_by_code );
            }
        }

        // --- Fetch Dropdown Options ---
        $unique_roles = E9_DB::get_distinct_target_roles( $selected_form );
        if ( $selected_target && ! in_array( $selected_target, $unique_roles, true ) ) {
            $selected_target = '';
        }
        
        $all_targets = array_map( function( $role ) { return (object) array( 'post_title' => $role ); }, $unique_roles );
        
        $form_query_args = array( 'post_type' => 'e9_form', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' );
        if ( ! current_user_can( 'edit_others_e9_forms' ) ) {
            $form_query_args['author'] = get_current_user_id();
        }
        $all_forms = get_posts( $form_query_args );

        // --- Fetch Submissions ---
        $query_args = array();
        if ( ! empty( $selected_target ) ) {
            $query_args['target_role'] = $selected_target;
        }
        if ( ! empty( $selected_form ) ) {
            $query_args['form_id'] = $selected_form;
        }
        if ( ! empty( $sub_id_filter ) ) {
            $query_args['ids'] = array( $sub_id_filter );
        }
        
        if ( ! current_user_can( 'edit_others_e9_forms' ) ) {
            $user_id = get_current_user_id();
            $user_forms = get_posts( array(
                'post_type'      => 'e9_form',
                'author'         => $user_id,
                'fields'         => 'ids',
                'posts_per_page' => -1,
            ) );
            if ( empty( $user_forms ) ) {
                $query_args['form_ids'] = array( 0 );
            } else {
                $query_args['form_ids'] = $user_forms;
            }
        }
        $submissions = E9_DB::get_submissions( $query_args );

        // --- Aggregate ---
        $agg = $this->aggregate_submissions( $submissions );

        // --- Build Vectors ---
        $vectors = $this->build_domain_vectors( $agg['domain_aggregates'] );

        // --- Strengths / Improvements ---
        $flat_questions      = $this->build_flat_questions( $agg['question_stats'] );
        $top_strengths       = array_slice( $flat_questions, 0, 5 );
        $areas_of_improvement = array_slice( array_reverse( $flat_questions ), 0, 5 );

        // --- Summary Values ---
        $avg_e9li         = $agg['processed_count'] > 0 ? round( $agg['overall_e9li_sum'] / $agg['processed_count'], 2 ) : 0;
        $total_submissions = count( $submissions );
        $oci              = $avg_e9li;
        
        $report_title     = 'Organization — All Targets';
        if ( $sub_id_filter ) {
            $sub_row = E9_DB::get_by_id( $sub_id_filter );
            $target  = $sub_row ? $sub_row->target_name : '';
            $role    = $sub_row ? $sub_row->target_role : '';
            $p_role  = $sub_row ? $sub_row->participant_role : '';
            $sub_author_id = $sub_row ? (int) $sub_row->user_id : 0;
            $can_see_person = current_user_can( 'manage_options' ) || ( is_user_logged_in() && get_current_user_id() === $sub_author_id );
            if ( ! $can_see_person ) {
                $target = '';
            }
            $report_title = $target ? "Individual Submission: $target ($role) by $p_role" : "Individual Submission: ($role) by $p_role";
        } elseif ( $selected_form ) {
            $company_name = get_post_meta( $selected_form, '_e9_company_name', true );
            $company_code = get_post_meta( $selected_form, '_e9_company_code', true );
            $form_title   = get_the_title( $selected_form );
            if ( $company_name ) {
                $report_title = esc_html( $company_name );
                if ( $company_code ) {
                    $report_title .= ' [' . esc_html( $company_code ) . ']';
                }
            } elseif ( $form_title ) {
                $report_title = esc_html( $form_title );
            }
            if ( $selected_target ) {
                $report_title .= ' — ' . esc_html( $selected_target );
            }
        } elseif ( $selected_target ) {
            $report_title = esc_html( $selected_target );
        }

        if ($report_part === 'climate') $report_title .= ' [Climate Survey Report]';
        if ($report_part === '360') $report_title .= ' [360 Assessment Report]';

        $report_date      = date( 'F j, Y' );

        // --- Localize Chart Data ---
        wp_localize_script( 'e9-dashboard-script', 'e9DashboardConfig', array(
            'labels'       => $vectors['domain_labels'],
            'data_self'    => $vectors['domain_self_averages'],
            'data_manager' => $vectors['domain_manager_averages'],
            'data_peers'   => $vectors['domain_peers_averages'],
            'data_wo_self' => $vectors['domain_wo_self_averages'],
        ) );

        // --- Build shared template variables ---
        $is_public = ! is_admin();
        $template_vars = array_merge(
            $agg,
            $vectors,
            compact(
                'all_targets', 'all_forms', 'selected_target', 'selected_form', 'company_filter',
                'avg_e9li', 'total_submissions', 'oci', 'report_title', 'report_date',
                'top_strengths', 'areas_of_improvement', 'report_part', 'sub_id_filter', 'is_public'
            )
        );

        // =====================================================================
        // RENDER
        // =====================================================================
        ?>
        <div class="wrap" id="e9-dashboard-content">

            <?php $this->load_template( 'dashboard-header.php',   $template_vars ); ?>
            <?php $this->load_template( 'dashboard-metrics.php',  $template_vars ); ?>
            <?php $this->load_template( 'dashboard-radar.php',    $template_vars ); ?>
            <?php $this->load_template( 'dashboard-competency-breakdown.php', $template_vars ); ?>
            <?php $this->load_template( 'dashboard-strengths.php',           $template_vars ); ?>
            <?php $this->load_template( 'dashboard-areas-improvement.php',   $template_vars ); ?>
            <?php $this->load_template( 'dashboard-heatmap.php',             $template_vars ); ?>
            <?php $this->load_template( 'dashboard-risk-indicators.php',     $template_vars ); ?>
            <?php $this->load_template( 'dashboard-open-ended.php',          $template_vars ); ?>

        </div>
        <?php
    }
}

new E9_Dashboard();
