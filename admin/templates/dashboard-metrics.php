<?php
/**
 * Template: Key Metrics Bar
 * Variables: $avg_e9li, $total_submissions, $oci
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-metrics">
    <div class="e9-metric-card">
        <h3>E9LI</h3>
        <div class="value"><?php echo number_format( $avg_e9li, 2 ); ?></div>
    </div>
    <div class="e9-metric-card">
        <h3>Assessments</h3>
        <div class="value"><?php echo intval( $total_submissions ); ?></div>
    </div>
    <div class="e9-metric-card">
        <h3>Climate (OCI)</h3>
        <div class="value"><?php echo number_format( $oci, 2 ); ?></div>
    </div>
</div>
