<?php
/**
 * Template: Capability Radar Chart + Key Improvement Themes
 * Variables: $domain_averages, $domain_labels, $domain_aggregates
 * Note: The actual Chart.js canvas is rendered here; data is passed via wp_localize_script in the main class.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-grid">
    <!-- Radar Chart -->
    <div class="e9-card e9-chart-container">
        <h2>Capability Radar</h2>
        <div class="e9-flex-grow-relative">
            <canvas id="e9RadarChart"></canvas>
        </div>
    </div>

    <!-- Key Improvement Themes -->
    <div class="e9-card e9-scroll-box">
        <h2>Key Improvement Themes</h2>
        <?php
            $sorted_domains = $domain_averages;
            asort( $sorted_domains );
            $weakest = array_slice( $sorted_domains, 0, 3, true );

            if ( ! empty( $weakest ) ) {
                foreach ( $weakest as $idx => $val ) {
                    echo '<div class="e9-alert-left">'
                       . '<strong class="e9-d-block">' . esc_html( $domain_labels[ $idx ] ) . '</strong>'
                       . '<span class="e9-text-danger">' . number_format( $val, 2 ) . '</span>'
                       . '</div>';
                }
            } else {
                echo '<p class="e9-text-888">Insufficient data.</p>';
            }
        ?>
    </div>
</div>
