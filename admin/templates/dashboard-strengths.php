<?php
/**
 * Template: Strengths Section (Top 5 by Average w/o Self)
 * Variables: $top_strengths (array of ['question', 'domain', 'wo_self_avg'])
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-card">
    <h2>Strengths</h2>
    <div class="e9-mb-25">
        <h3 class="e9-mb-5 e9-fs-16">Greatest Strengths</h3>
        <p class="e9-text-muted e9-mt-0 e9-fs-13">This includes the attributes that received the highest scores and are considered to be the leader's key strengths.</p>

        <table class="e9-heatmap e9-mt-15 e9-border-top">
            <thead>
                <tr>
                    <th class="e9-th-half e9-th-default">Indicator</th>
                    <th class="e9-th-default">Competency</th>
                    <th class="e9-text-center e9-th-default">Average w/o Self</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $top_strengths ) ) : ?>
                    <tr><td colspan="3" class="e9-td-empty-msg">🛈 Not available. There are no areas with high scores.</td></tr>
                <?php else : ?>
                    <?php foreach ( $top_strengths as $ts ) : ?>
                        <tr>
                            <td class="e9-td-green-left"><?php echo esc_html( $ts['question'] ); ?></td>
                            <td><?php echo esc_html( $ts['domain'] ); ?></td>
                            <td class="e9-td-green-bg"><?php echo number_format( $ts['wo_self_avg'], 1 ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
