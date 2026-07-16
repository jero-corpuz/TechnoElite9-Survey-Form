<?php
/**
 * Template: Open-Ended Feedback Section
 * Variables: $open_ended_feedback (array keyed by question text => array of answer strings)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $open_ended_feedback ) ) return;
?>
<div class="e9-card">
    <h2>Open-Ended Feedback</h2>
    <p class="e9-desc-text">Comments given by each reviewer on open-ended elements are provided anonymously here.</p>

    <?php foreach ( $open_ended_feedback as $question => $answers ) : ?>
        <div class="e9-mb-28">
            <p class="e9-card-subtitle"><strong><?php echo esc_html( $question ); ?></strong></p>
            <?php foreach ( $answers as $answer ) : ?>
                <div class="e9-info-box">
                    <?php echo esc_html( $answer ); ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
