<?php
/**
 * Template: Organizational Heatmap (By Target)
 * Variables: $target_aggregates, $domain_labels
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-card">
    <h2>Organizational Heatmap (By Target Role)</h2>
    <div class="e9-heatmap-wrap">
        <table class="e9-heatmap">
            <thead>
                <tr>
                    <th>Target Role</th>
                    <th class="e9-w-100px">Overall E9LI</th>
                    <?php foreach ( $domain_labels as $dl ) : ?>
                        <th><?php echo esc_html( $dl ); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $target_aggregates as $name => $data ) :
                    $t_e9li = $data['e9li_count'] > 0 ? round( $data['e9li_sum'] / $data['e9li_count'], 2 ) : 0;
                ?>
                    <tr>
                        <td><strong><?php echo esc_html( $name ); ?></strong></td>
                        <td class="e9-text-center"><strong><?php echo number_format( $t_e9li, 2 ); ?></strong></td>
                        <?php foreach ( $domain_labels as $dl ) :
                            $v  = isset( $data['domains'][$dl] ) ? round( $data['domains'][$dl]['sum'] / $data['domains'][$dl]['count'], 2 ) : null;
                            $bg = $v === null ? '#f5f5f5' : ( $v >= 4.5 ? '#d1e7dd' : ( $v < 3.5 ? '#f8d7da' : '#fff3cd' ) );
                        ?>
                            <td><span class="score-pill e9-bg-box" style="background:<?php echo $bg; ?>;"><?php echo $v !== null ? number_format( $v, 2 ) : '-'; ?></span></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
