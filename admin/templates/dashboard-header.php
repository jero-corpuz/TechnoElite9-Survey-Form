<?php
/**
 * Template: Dashboard Header
 * Variables: $report_title, $report_date, $all_forms, $all_targets, $selected_form, $selected_target, $company_filter
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-dash-header">
    <div class="e9-dash-title">
        <p class="e9-uppercase-label">Executive Oversight Dashboard</p>
        <h1>Leadership Intelligence Engine</h1>
        <p>Analysis for: <strong><?php echo esc_html( $report_title ); ?></strong> | <?php echo esc_html( $report_date ); ?></p>
    </div>
    <div class="e9-no-print e9-flex-end-gap">
        <?php if ( empty( $sub_id_filter ) && empty( $is_public ) ) : ?>
        <form method="get" action="" class="e9-flex-gap">
            <input type="hidden" name="post_type" value="e9_form">
            <input type="hidden" name="page" value="elite9-dashboard">

            <div class="e9-filter-group">
                <label>Company Code</label>
                <input type="text" name="company_filter"
                       value="<?php echo esc_attr( $company_filter ?? '' ); ?>"
                       placeholder="e.g. E9-K7R9B2"
                       style="padding: 6px 10px; border: 1px solid #ccd0d4; border-radius: 4px; font-size: 13px; font-family: monospace; text-transform: uppercase; letter-spacing: 1px; width: 140px;"
                       oninput="this.value=this.value.toUpperCase()">
            </div>

            <div class="e9-filter-group">
                <label>Assessment Form</label>
                <select name="form_filter" onchange="this.form.submit()">
                    <option value="">-- All Forms --</option>
                    <?php foreach ( $all_forms as $f ) :
                        $f_code = get_post_meta( $f->ID, '_e9_company_code', true );
                        $f_label = esc_html( $f->post_title );
                        if ( $f_code ) $f_label .= ' [' . esc_html( $f_code ) . ']';
                    ?>
                        <option value="<?php echo $f->ID; ?>" <?php selected( $selected_form, $f->ID ); ?>><?php echo $f_label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="e9-filter-group">
                <label>Target Role</label>
                <select name="target_filter" onchange="this.form.submit()">
                    <option value="">-- All Target Roles --</option>
                    <?php foreach ( $all_targets as $t ) : ?>
                        <option value="<?php echo esc_attr( $t->post_title ); ?>" <?php selected( $selected_target, $t->post_title ); ?>><?php echo esc_html( $t->post_title ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="button button-primary" style="align-self: flex-end;">Apply</button>
        </form>
        <?php endif; ?>
        <button class="e9-export-btn" onclick="window.print()">⬇ Export PDF</button>
    </div>
</div>
