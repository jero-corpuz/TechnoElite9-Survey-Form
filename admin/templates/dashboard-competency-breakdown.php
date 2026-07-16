<?php
/**
 * Template: Competency & Question Breakdown Table
 * Variables: $question_stats, $report_part
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$report_part = isset($report_part) ? $report_part : 'all';

// Pre-process: group questions by part
$grouped_stats = array('climate' => array(), '360' => array());
if ( ! empty( $question_stats ) ) {
    foreach ($question_stats as $domain => $qs) {
        foreach ($qs as $q_text => $stats) {
            $p = isset($stats['part']) ? $stats['part'] : 'climate';
            if (!isset($grouped_stats[$p][$domain])) {
                $grouped_stats[$p][$domain] = array();
            }
            $grouped_stats[$p][$domain][$q_text] = $stats;
        }
    }
}

// Determine which sections to render
if ( $report_part === 'climate' ) {
    $sections = array('climate' => 'Climate Survey');
} elseif ( $report_part === '360' ) {
    $sections = array('360' => '360 Assessment');
} else {
    $sections = array('climate' => 'Climate Survey', '360' => '360 Assessment');
}
?>
<div class="e9-card">
    <h2>Competency & Element Breakdown</h2>
    <div class="e9-heatmap-wrap e9-p-0">
        <table class="e9-heatmap">
            <thead>
                <tr class="e9-bg-light">
                    <th class="e9-w-40">Competency / Element</th>
                    <th class="e9-text-center">Self avg</th>
                    <th class="e9-text-center">Manager avg</th>
                    <th class="e9-text-center">Peers avg</th>
                    <th class="e9-text-center">Total avg</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $question_stats ) ) : ?>
                    <tr><td colspan="5" class="e9-text-center e9-p-20">No numerical data available for selected filters.</td></tr>
                <?php else : ?>

                    <?php foreach ( $sections as $part_key => $part_name ) :
                        if ( empty( $grouped_stats[$part_key] ) ) continue;
                    ?>
                        <?php if ( $report_part === 'all' ) : ?>
                        <!-- Part Header (only shown when viewing all) -->
                        <tr>
                            <td colspan="5" class="e9-header-primary">
                                <?php echo esc_html($part_name); ?>
                            </td>
                        </tr>
                        <?php endif; ?>

                        <?php foreach ( $grouped_stats[$part_key] as $domain => $qs ) :
                            // Domain-level aggregates
                            $d_self_sum = 0; $d_self_cnt = 0;
                            $d_mgr_sum  = 0; $d_mgr_cnt  = 0;
                            $d_peer_sum = 0; $d_peer_cnt = 0;

                            foreach ( $qs as $q_data ) {
                                $d_self_sum += $q_data['self_sum'];    $d_self_cnt += $q_data['self_count'];
                                $d_mgr_sum  += $q_data['manager_sum']; $d_mgr_cnt  += $q_data['manager_count'];
                                $d_peer_sum += $q_data['peers_sum'];   $d_peer_cnt += $q_data['peers_count'];
                            }

                            $d_self_avg = $d_self_cnt > 0 ? $d_self_sum / $d_self_cnt : 0;
                            $d_mgr_avg  = $d_mgr_cnt  > 0 ? $d_mgr_sum  / $d_mgr_cnt  : 0;
                            $d_peer_avg = $d_peer_cnt > 0 ? $d_peer_sum / $d_peer_cnt : 0;
                            $d_tot_sum  = $d_self_sum + $d_mgr_sum + $d_peer_sum;
                            $d_tot_cnt  = $d_self_cnt + $d_mgr_cnt + $d_peer_cnt;
                            $d_tot_avg  = $d_tot_cnt  > 0 ? $d_tot_sum  / $d_tot_cnt  : 0;
                        ?>
                            <!-- Domain Row -->
                            <tr class="e9-bg-blue-light">
                                <td class="e9-text-blue"><?php echo esc_html( $domain ); ?></td>
                                <td class="e9-text-center"><span class="score-pill e9-badge-success"><?php echo $d_self_avg ? number_format( $d_self_avg, 1 ) : '-'; ?></span></td>
                                <td class="e9-text-center"><span class="score-pill e9-badge-neutral"><?php echo $d_mgr_avg  ? number_format( $d_mgr_avg,  1 ) : '-'; ?></span></td>
                                <td class="e9-text-center"><span class="score-pill e9-badge-warning"><?php echo $d_peer_avg ? number_format( $d_peer_avg, 1 ) : '-'; ?></span></td>
                                <td class="e9-text-center"><span class="score-pill e9-badge-success"><?php echo $d_tot_avg  ? number_format( $d_tot_avg,  1 ) : '-'; ?></span></td>
                            </tr>

                            <!-- Per-Element Rows -->
                            <?php foreach ( $qs as $q_text => $stats ) :
                                $s_avg = $stats['self_count']    > 0 ? $stats['self_sum']    / $stats['self_count']    : 0;
                                $m_avg = $stats['manager_count'] > 0 ? $stats['manager_sum'] / $stats['manager_count'] : 0;
                                $p_avg = $stats['peers_count']   > 0 ? $stats['peers_sum']   / $stats['peers_count']   : 0;
                                $t_sum = $stats['self_sum'] + $stats['manager_sum'] + $stats['peers_sum'];
                                $t_cnt = $stats['self_count'] + $stats['manager_count'] + $stats['peers_count'];
                                $t_avg = $t_cnt > 0 ? $t_sum / $t_cnt : 0;
                            ?>
                                <tr>
                                    <td class="e9-comment-text"><?php echo esc_html( $q_text ); ?></td>
                                    <td class="e9-text-center"><?php echo $s_avg ? number_format( $s_avg, 1 ) : '-'; ?></td>
                                    <td class="e9-text-center"><?php echo $m_avg ? number_format( $m_avg, 1 ) : '-'; ?></td>
                                    <td class="e9-text-center"><?php echo $p_avg ? number_format( $p_avg, 1 ) : '-'; ?></td>
                                    <td class="e9-text-center e9-fw-600"><?php echo $t_avg ? number_format( $t_avg, 1 ) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
