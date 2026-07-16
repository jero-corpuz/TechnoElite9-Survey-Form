<?php
/**
 * Elite 9 Report Generator
 * Generates frontend reports for e9_submissions with print-to-PDF capabilities
 * Based on the iSpring 360 Report sample design.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class E9_Report_Generator {

    public function __construct() {
        add_filter( 'template_include', array( $this, 'render_submission_report' ), 99 );

        // add_filter( 'manage_e9_submission_posts_columns', array( $this, 'add_report_link_column' ) );
        // add_action( 'manage_e9_submission_posts_custom_column', array( $this, 'fill_report_link_column' ), 10, 2 );
    }

    // public function add_report_link_column( $columns ) {
    //     $columns['report_link'] = __( '360 Report', 'elite9' );
    //     return $columns;
    // }

    // public function fill_report_link_column( $column, $post_id ) {
    //     if ( 'report_link' === $column ) {
    //         $url = get_permalink( $post_id );
    //         echo '<a href="' . esc_url( $url ) . '" target="_blank" class="button button-small">View Report</a>';
    //     }
    // }

    public function render_submission_report( $template ) {
        if ( is_singular( 'e9_submission' ) ) {
            $this->output_report_html();
            exit;
        }
        return $template;
    }

    private function get_aggregated_data( $target_name, $form_id ) {
        $args = array(
            'post_type'      => 'e9_submission',
            'post_parent'    => $form_id,
            'posts_per_page' => -1,
            'meta_query'     => array( array( 'key' => '_e9_target_role', 'value' => $target_name ) )
        );
        $submissions = get_posts( $args );

        $roles           = array();
        $domain_totals   = array();
        $question_totals = array();
        $open_feedback   = array();

        foreach ( $submissions as $sub ) {
            $role_raw = get_post_meta( $sub->ID, '_e9_participant_role', true );
            $role = $role_raw;
            if ( strcasecmp( $role_raw, 'supervisor' ) === 0 ) {
                $role = 'Manager';
            } elseif ( strcasecmp( $role_raw, 'peers' ) === 0 ) {
                $role = 'Peer';
            } elseif ( strcasecmp( $role_raw, 'direct reports' ) === 0 ) {
                $role = 'Direct Report';
            }
            if ( ! in_array( $role, $roles ) ) $roles[] = $role;

            $score_data = get_post_meta( $sub->ID, '_e9_score_data', true );
            if ( ! isset( $score_data['responses'] ) ) continue;

            foreach ( $score_data['responses'] as $resp ) {
                $domain   = $resp['domain'];
                $question = $resp['question'];

                if ( $resp['type'] === 'likert' ) {
                    $val = floatval( $resp['answer'] );

                    if ( ! isset( $domain_totals[$domain][$role] ) ) $domain_totals[$domain][$role] = array( 'sum' => 0, 'count' => 0 );
                    $domain_totals[$domain][$role]['sum']   += $val;
                    $domain_totals[$domain][$role]['count'] ++;

                    if ( ! isset( $question_totals[$domain][$question][$role] ) ) $question_totals[$domain][$question][$role] = array( 'sum' => 0, 'count' => 0 );
                    $question_totals[$domain][$question][$role]['sum']   += $val;
                    $question_totals[$domain][$question][$role]['count'] ++;
                } elseif ( $resp['type'] === 'text' && ! empty( trim( $resp['answer'] ) ) ) {
                    $open_feedback[$question][] = $resp['answer'];
                }
            }
        }

        // Build averages
        $domain_scores   = array();
        $question_scores = array();

        foreach ( $domain_totals as $domain => $by_role ) {
            foreach ( $by_role as $role => $stats ) {
                $domain_scores[$domain][$role] = round( $stats['sum'] / $stats['count'], 1 );
            }
        }

        foreach ( $question_totals as $domain => $by_q ) {
            foreach ( $by_q as $question => $by_role ) {
                foreach ( $by_role as $role => $stats ) {
                    $question_scores[$domain][$question][$role] = round( $stats['sum'] / $stats['count'], 1 );
                }
                // Average w/o Self
                $sum = 0; $cnt = 0;
                foreach ( $by_role as $r => $st ) {
                    if ( $r !== 'Self' ) { $sum += $st['sum'] / $st['count']; $cnt++; }
                }
                $question_scores[$domain][$question]['AvgOthers'] = $cnt > 0 ? round( $sum / $cnt, 1 ) : 0;
            }
        }

        // Domain avg w/o Self
        foreach ( $domain_scores as $domain => $by_role ) {
            $sum = 0; $cnt = 0;
            foreach ( $by_role as $r => $avg ) {
                if ( $r !== 'Self' ) { $sum += $avg; $cnt++; }
            }
            $domain_scores[$domain]['AvgOthers'] = $cnt > 0 ? round( $sum / $cnt, 1 ) : 0;
        }

        // Build sorted question list for strengths / gaps
        $all_q = array();
        foreach ( $question_scores as $domain => $by_q ) {
            foreach ( $by_q as $question => $by_role ) {
                $all_q[] = array(
                    'domain'     => $domain,
                    'question'   => $question,
                    'avg_others' => $by_role['AvgOthers'] ?? 0,
                    'self'       => $by_role['Self'] ?? 0,
                );
            }
        }
        usort( $all_q, fn( $a, $b ) => $b['avg_others'] <=> $a['avg_others'] );

        return array(
            'roles'           => $roles,
            'domain_scores'   => $domain_scores,
            'question_scores' => $question_scores,
            'open_feedback'   => $open_feedback,
            'top_strengths'   => array_slice( $all_q, 0, 5 ),
            'top_weaknesses'  => array_slice( array_reverse( $all_q ), 0, 5 ),
            'blind_spots'     => array_values( array_filter( $all_q, fn($i) => ( $i['self'] - $i['avg_others'] ) >= 0.5 ) ),
            'hidden_strengths'=> array_values( array_filter( $all_q, fn($i) => ( $i['avg_others'] - $i['self'] ) >= 0.5 ) ),
        );
    }

    private function score_color( $score ) {
        if ( $score === '-' || $score === 0 ) return '#f5f5f5';
        if ( $score >= 4.5 ) return '#d1e7dd'; // Light green
        if ( $score >= 3.5 ) return '#fff3cd'; // Pale yellow
        return '#f8d7da'; // Light red
    }

    private function output_report_html() {
        global $post;
        $target_role = get_post_meta( $post->ID, '_e9_target_role', true );
        $actual_target_name = get_post_meta( $post->ID, '_e9_target_name', true );
        $target_dept = get_post_meta( $post->ID, '_e9_target_department', true );
        $form_id     = $post->post_parent;
        $d           = $this->get_aggregated_data( $target_role, $form_id );

        // Only show actual name (person to evaluate) to admins or the user who submitted this assessment
        $sub_author_id   = (int) get_post_field( 'post_author', $post->ID );
        $can_see_person  = current_user_can( 'manage_options' ) || ( is_user_logged_in() && get_current_user_id() === $sub_author_id );
        $target_name = ( $can_see_person && ! empty( $actual_target_name ) ) ? $actual_target_name : $target_role;


        // Ordered roles matching sample
        $role_order   = array( 'Self', 'Manager', 'Peer', 'Direct Report' );
        $actual_roles = array_values( array_filter( $role_order, fn($r) => in_array( $r, $d['roles'] ) ) );

        // Colors per role (matching iSpring sample)
        $role_colors = array(
            'Self'          => 'rgba(66,133,244,1)',
            'Manager'       => 'rgba(255,167,38,1)',
            'Peer'          => 'rgba(76,175,80,1)',
            'Direct Report' => 'rgba(0,188,212,1)',
            'Average w/o Self' => 'rgba(233,30,99,1)',
        );

        $radar_labels   = array_keys( $d['domain_scores'] );
        $radar_datasets = array();
        foreach ( $actual_roles as $role ) {
            $pts = array();
            foreach ( $radar_labels as $domain ) {
                $pts[] = $d['domain_scores'][$domain][$role] ?? 0;
            }
            $radar_datasets[] = array(
                'label'           => $role,
                'data'            => $pts,
                'borderColor'     => $role_colors[$role] ?? 'rgba(150,150,150,1)',
                'backgroundColor' => 'transparent',
                'borderWidth'     => 2,
                'pointBackgroundColor' => $role_colors[$role] ?? 'rgba(150,150,150,1)',
            );
        }

        // Average w/o Self dataset
        $avg_pts = array();
        foreach ( $radar_labels as $domain ) {
            $avg_pts[] = $d['domain_scores'][$domain]['AvgOthers'] ?? 0;
        }
        $radar_datasets[] = array(
            'label'           => 'Average w/o Self',
            'data'            => $avg_pts,
            'borderColor'     => $role_colors['Average w/o Self'],
            'backgroundColor' => 'transparent',
            'borderWidth'     => 2,
            'borderDash'      => array(5, 3),
            'pointBackgroundColor' => $role_colors['Average w/o Self'],
        );

        $report_date = date( 'n/j/Y' );
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>360 Report — <?php echo esc_html( $target_name ); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ---- Base ---- */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            color: #1a1a1a;
            margin: 0;
            padding: 40px 20px;
            font-size: 15px;
            line-height: 1.6;
        }

        /* ---- Page container ---- */
        .rpt-page {
            max-width: 860px;
            margin: 0 auto 50px auto;
            background: #fff;
            padding: 60px 70px;
            box-shadow: 0 2px 12px rgba(0,0,0,.08);
        }

        /* ---- Cover ---- */
        .cover-name { 
            font-family: 'Playfair Display', serif;
            font-size: 52px; 
            font-weight: 700; 
            line-height: 1.1; 
            margin: 0 0 50px 0; 
            color: #000;
        }
        .cover-table { width: 100%; border-collapse: collapse; margin-bottom: 80px; }
        .cover-table td { padding: 15px 0; font-size: 16px; border-bottom: 1px solid #eee; }
        .cover-table td:first-child { width: 220px; color: #666; }
        .cover-table td:last-child { font-weight: 500; }

        /* ---- Section headers ---- */
        h2.section-title {
            font-size: 26px;
            font-weight: 700;
            margin: 0 0 6px 0;
        }
        h3.sub-title {
            font-size: 18px;
            font-weight: 600;
            margin: 40px 0 8px 0;
        }
        .desc { color: #555; margin: 0 0 24px 0; font-size: 14px; }

        /* ---- Legend pills ---- */
        .legend-wrap { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 40px; }
        .legend-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f1e4e4; /* matching the subtle tint in sample */
            border: 1px solid #d4b8b8;
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 14px;
            font-weight: 500;
        }
        .legend-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }

        /* ---- Radar ---- */
        .radar-wrap { display: flex; justify-content: center; padding: 20px 0; }
        .radar-wrap canvas { max-width: 580px; width: 100%; }

        /* ---- Competency Summary Table ---- */
        .comp-table { width: 100%; border-collapse: collapse; margin-bottom: 40px; font-size: 14px; }
        .comp-table thead th {
            text-align: left;
            padding: 12px 14px;
            border-bottom: 2px solid #ddd;
            color: #888;
            font-weight: 500;
        }
        .comp-table thead th:not(:first-child) { text-align: center; }

        .comp-table .domain-row td {
            padding: 16px 14px 10px;
            font-weight: 700;
            font-size: 15px;
            border-top: 2px solid #eee;
        }
        .comp-table .domain-row td:not(:first-child) { text-align: center; }

        .comp-table .q-row td {
            padding: 10px 14px 10px 30px;
            border-bottom: 1px solid #f0f0f0;
            color: #444;
        }
        .comp-table .q-row td:not(:first-child) { text-align: center; }

        .score-chip {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 4px;
            font-weight: 600;
            min-width: 60px;
            text-align: center;
            font-size: 16px;
            color: #333;
        }

        /* ---- Strengths / Improvements table ---- */
        .si-table { width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 20px; }
        .si-table th { padding: 12px 14px; text-align: left; color: #888; font-weight: 500; border-bottom: 1px solid #ddd; }
        .si-table td { padding: 14px 14px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
        .si-table .ind-cell { font-weight: 600; border-left: 4px solid #e53935; padding-left: 10px; }
        .si-table .score-chip { font-size: 16px; }

        /* ---- Empty state ---- */
        .empty-box {
            border: 1px solid #e8e8e8;
            border-radius: 10px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #888;
            font-size: 14px;
            margin-bottom: 24px;
        }
        .empty-box svg { flex-shrink: 0; }

        /* ---- Feedback ---- */
        .fb-question { font-size: 18px; font-weight: 700; margin: 30px 0 16px 0; }
        .fb-answer {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 12px;
            font-size: 14px;
            color: #333;
        }

        /* ---- Print button (screen only) ---- */
        .print-btn {
            position: fixed;
            top: 24px;
            right: 24px;
            background: #1a73e8;
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,.2);
            font-family: 'Inter', sans-serif;
            z-index: 999;
        }
        .print-btn:hover { background: #1558b0; }

        /* ---- Print ---- */
        @media print {
            body { background: #fff; padding: 0; }
            .rpt-page { box-shadow: none; max-width: 100%; padding: 30px 40px; margin: 0; page-break-after: always; }
            .rpt-page:last-child { page-break-after: avoid; }
            .print-btn { display: none; }
            .radar-wrap canvas { max-width: 100%; }
            .comp-table .domain-row td { page-break-after: avoid; }
            .si-table tr { page-break-inside: avoid; }
            .rpt-footer { display: flex !important; }
        }

        .rpt-footer {
            display: none;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            color: #888;
            margin-top: 40px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>
<body>
<?php
$footer_html = '
<div class="rpt-footer">
    <div style="max-width: 70%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">' . esc_url( home_url( add_query_arg( array(), $GLOBALS['wp']->request ) ) ) . '</div>
    <div>' . date('n/j/y, g:i A') . '</div>
</div>';
?>
<button class="print-btn" onclick="window.print()">Export to PDF</button>

<!-- ============================================================
     PAGE 1: COVER
     ============================================================ -->
<div class="rpt-page">
    <div class="cover-name"><?php echo esc_html( $target_name ); ?></div>

    <table class="cover-table">
        <tr><td>Job title:</td><td><?php echo esc_html( $target_role ); ?></td></tr>
        <tr><td>Department:</td><td><?php echo esc_html( $target_dept ); ?></td></tr>
        <tr><td>Performance review:</td><td>360</td></tr>
        <tr><td>Review period:</td><td>
            <?php 
            $start = get_post_meta( $form_id, '_e9_start_date', true );
            $end   = get_post_meta( $form_id, '_e9_end_date', true );
            if ( $start && $end ) {
                echo date('n/j/Y', strtotime($start)) . ' - ' . date('n/j/Y', strtotime($end));
            } else {
                echo esc_html( $report_date ); 
            }
            ?>
        </td></tr>
        <tr><td>Assessment manager:</td><td>Elite 9 Talent Solutions Learning Academy</td></tr>
    </table>

    <h2 class="section-title" style="margin-top:60px;">Competency Radar Chart</h2>
    <p class="desc">The diagram shows scores given by each reviewer group across all competencies. It allows you to identify gaps between the scores of different groups.</p>

    <div class="legend-wrap">
        <?php
        $all_legend = array_merge( $actual_roles, array('Average w/o Self') );
        foreach ( $all_legend as $lrole ) :
            $col = $role_colors[$lrole] ?? 'rgba(150,150,150,1)';
            // Convert rgba to hex-approx for dot
        ?>
        <div class="legend-pill">
            <div class="legend-dot" style="background:<?php echo $col; ?>"></div>
            <span><?php echo esc_html( $lrole ); ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php echo $footer_html; ?>
</div>

<!-- ============================================================
     PAGE 2: RADAR CHART
     ============================================================ -->
<div class="rpt-page">
    <div class="radar-wrap">
        <canvas id="mainRadar"></canvas>
    </div>

    <h2 class="section-title" style="margin-top:50px;">Competency Summary</h2>
    <p class="desc">The table shows scores given by each reviewer group across all competencies.</p>

    <table class="comp-table">
        <thead>
            <tr>
                <th>Competency</th>
                <?php foreach ( $actual_roles as $r ) : ?><th><?php echo esc_html($r); ?></th><?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $d['question_scores'] as $domain => $questions ) : ?>
            <tr class="domain-row">
                <td><?php echo esc_html($domain); ?></td>
                <?php foreach ( $actual_roles as $r ) :
                    $s = $d['domain_scores'][$domain][$r] ?? '-';
                    $bg = $s === '-' ? '#f5f5f5' : $this->score_color($s);
                ?>
                <td>
                    <?php if($s !== '-'): ?>
                        <span class="score-chip" style="background:<?php echo $bg;?>"><?php echo number_format($s,1);?></span>
                    <?php else: echo '—'; endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php foreach ( $questions as $question => $by_role ) : ?>
            <tr class="q-row">
                <td><?php echo esc_html($question); ?></td>
                <?php foreach ( $actual_roles as $r ) :
                    $s = $by_role[$r] ?? '-';
                ?>
                <td><?php echo $s !== '-' ? number_format($s,1) : '—'; ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php echo $footer_html; ?>
</div>

<!-- ============================================================
     PAGE 3: STRENGTHS
     ============================================================ -->
<div class="rpt-page">
    <h2 class="section-title">Strengths</h2>

    <h3 class="sub-title">Evident Strengths</h3>
    <p class="desc">These are the areas that the employees perform in and received the high scores from reviewers.</p>
    <?php
    $evident = array_filter( $d['top_strengths'], fn($i) => $i['avg_others'] >= 4.5 );
    if ( $evident ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Average w/o Self</th></tr></thead>
            <tbody>
            <?php foreach ( $evident as $item ) : $bg = $this->score_color( $item['avg_others'] ); ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><span class="score-chip" style="background:<?php echo $bg;?>"><?php echo number_format($item['avg_others'],1); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas with high scores.</span>
        </div>
    <?php endif; ?>

    <h3 class="sub-title">Greatest Strengths</h3>
    <p class="desc">This includes the attributes that received the highest scores and are considered to be the employee's key strengths.</p>
    <?php if ( ! empty( $d['top_strengths'] ) ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Average w/o Self</th></tr></thead>
            <tbody>
            <?php foreach ( $d['top_strengths'] as $item ) : $bg = $this->score_color( $item['avg_others'] ); ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><span class="score-chip" style="background:<?php echo $bg;?>"><?php echo number_format($item['avg_others'],1); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas with high scores.</span>
        </div>
    <?php endif; ?>
    <?php echo $footer_html; ?>
</div>

<!-- ============================================================
     PAGE 4: AREAS OF IMPROVEMENT
     ============================================================ -->
<div class="rpt-page">
    <h2 class="section-title">Areas of Improvement</h2>

    <h3 class="sub-title">Evident Areas of Improvement</h3>
    <p class="desc">These are the competencies that both the employee and reviewers identify as needing development.</p>
    <?php
    $evident_imp = array_filter( $d['top_weaknesses'], fn($i) => $i['avg_others'] < 3.5 && $i['self'] < 3.5 );
    if ( $evident_imp ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Average w/o Self</th></tr></thead>
            <tbody>
            <?php foreach ( $evident_imp as $item ) : $bg = $this->score_color( $item['avg_others'] ); ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><span class="score-chip" style="background:<?php echo $bg;?>"><?php echo number_format($item['avg_others'],1); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas with low scores.</span>
        </div>
    <?php endif; ?>

    <h3 class="sub-title">Development Opportunities</h3>
    <p class="desc">Below are the attributes that are least common in the employee's behavior and are rated as being the least developed.</p>
    <?php if ( ! empty( $d['top_weaknesses'] ) ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Average w/o Self</th></tr></thead>
            <tbody>
            <?php foreach ( $d['top_weaknesses'] as $item ) : $bg = $this->score_color( $item['avg_others'] ); ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><span class="score-chip" style="background:<?php echo $bg;?>"><?php echo number_format($item['avg_others'],1); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas with low scores.</span>
        </div>
    <?php endif; ?>
    <?php echo $footer_html; ?>
</div>

<!-- ============================================================
     PAGE 5: HIDDEN STRENGTHS + BLIND SPOTS
     ============================================================ -->
<div class="rpt-page">
    <h2 class="section-title">Hidden Strengths</h2>
    <p class="desc">Here are the areas where others scored the employee higher than the employee did themselves. These are thus the strengths that the employee probably isn't aware of.</p>
    <?php if ( ! empty( $d['hidden_strengths'] ) ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Others Avg</th><th>Self</th></tr></thead>
            <tbody>
            <?php foreach ( $d['hidden_strengths'] as $item ) : ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><?php echo number_format($item['avg_others'],1); ?></td>
                    <td><?php echo number_format($item['self'],1); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas where scores from reviewers are significantly higher than those of self-evaluation.</span>
        </div>
    <?php endif; ?>

    <h2 class="section-title" style="margin-top:50px;">Blind Spots</h2>
    <p class="desc">These are the areas where the employee scored themselves higher than other reviewers. It's more likely that the employee should focus on developing them.</p>
    <?php if ( ! empty( $d['blind_spots'] ) ) : ?>
        <table class="si-table">
            <thead><tr><th>Indicator</th><th>Competency</th><th>Self</th><th>Others Avg</th></tr></thead>
            <tbody>
            <?php foreach ( $d['blind_spots'] as $item ) : ?>
                <tr>
                    <td class="ind-cell"><?php echo esc_html($item['question']); ?></td>
                    <td><?php echo esc_html($item['domain']); ?></td>
                    <td><?php echo number_format($item['self'],1); ?></td>
                    <td><?php echo number_format($item['avg_others'],1); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <div class="empty-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#aaa" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><strong>Not available.</strong> There are no areas where self-evaluation is significantly higher than the reviewers' score.</span>
        </div>
    <?php endif; ?>
    <?php echo $footer_html; ?>
</div>

<!-- ============================================================
     PAGE 6: OPEN-ENDED FEEDBACK
     ============================================================ -->
<?php if ( ! empty( $d['open_feedback'] ) ) : ?>
<div class="rpt-page">
    <h2 class="section-title">Open-Ended Feedback</h2>
    <p class="desc">Comments given by each reviewer on open-ended questions are provided anonymously here.</p>

    <?php foreach ( $d['open_feedback'] as $question => $answers ) : ?>
        <div class="fb-question"><?php echo esc_html($question); ?></div>
        <?php foreach ( $answers as $ans ) : ?>
            <div class="fb-answer"><?php echo nl2br( esc_html( $ans ) ); ?></div>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <?php echo $footer_html; ?>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    new Chart(document.getElementById('mainRadar').getContext('2d'), {
        type: 'radar',
        data: {
            labels: <?php echo json_encode($radar_labels); ?>,
            datasets: <?php echo json_encode($radar_datasets); ?>
        },
        options: {
            responsive: true,
            scales: {
                r: {
                    min: 0,
                    max: 5,
                    ticks: { stepSize: 1, backdropColor: 'transparent', font: { size: 11 } },
                    grid: { color: '#ddd' },
                    angleLines: { color: '#ccc' },
                    pointLabels: { font: { size: 12, weight: '500' } }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>
</body>
</html>
        <?php
    }
}

new E9_Report_Generator();
