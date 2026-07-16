<?php
/**
 * Template for the Elite 9 Assessment Password Wall
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="e9-password-wall-wrapper">
    <div class="e9-pw-brand">
        Logo here
    </div>
    
    <div class="e9-password-wall">
        <div class="e9-pw-header">
            <h2>ELITE 9 ASSESSMENT</h2>
            <p>Leadership Evaluation Portal</p>
        </div>
        
        <div class="e9-pw-role-box">
            <strong>Participant</strong>
            <span>Secure Access Required</span>
        </div>
        
        <?php echo wp_kses_post( $error_html ); ?>
        
        <form method="post" action="" class="e9-pw-form">
            <label class="e9-pw-label">ASSESSMENT PASSWORD</label>
            <input type="hidden" name="e9_form_auth_submit" value="1">
            <input type="hidden" name="e9_form_id" value="<?php echo esc_attr( $form_id ); ?>">
            <input type="password" name="e9_password" placeholder="Enter password" required class="e9-pw-input">
            <button type="submit" class="e9-pw-btn">SIGN IN &rarr;</button>
        </form>
        
        <div class="e9-pw-footer">
            <p>Contact your administrator for access credentials</p>
            <p><span class="e9-dot"></span> Session valid for 30 minutes</p>
        </div>
    </div>
</div>
