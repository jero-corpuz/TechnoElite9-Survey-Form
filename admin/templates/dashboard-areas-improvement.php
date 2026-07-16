<?php
/**
 * Template: Areas of Improvement Section (Bottom 5 by Average w/o Self)
 * Variables: $areas_of_improvement (array of ['question', 'domain', 'wo_self_avg'])
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-card">
    <h2>Areas of Improvement</h2>
    <div class="e9-mb-25">
        <h3 class="e9-mb-5 e9-fs-16">Development Opportunities</h3>
        <p class="e9-text-muted e9-mt-0 e9-fs-13">Below are the attributes that are least common in the leader's behavior and are rated as being the least developed.</p>

        <table class="e9-heatmap e9-mt-15 e9-border-top">
            <thead>
                <tr>
                    <th class="e9-th-half e9-th-default">Indicator</th>
                    <th class="e9-th-default">Competency</th>
                    <th class="e9-text-center e9-th-default">Average w/o Self</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $areas_of_improvement ) ) : ?>
                    <tr><td colspan="3" class="e9-td-empty-msg">🛈 Not available. There are no areas with low scores.</td></tr>
                <?php else : ?>
                    <?php foreach ( $areas_of_improvement as $aoi ) : ?>
                        <tr>
                            <td class="e9-td-red-left"><?php echo esc_html( $aoi['question'] ); ?></td>
                            <td><?php echo esc_html( $aoi['domain'] ); ?></td>
                            <td class="e9-td-yellow-bg"><?php echo number_format( $aoi['wo_self_avg'], 1 ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
