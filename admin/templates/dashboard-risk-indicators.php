<?php
/**
 * Template: Critical Risk Indicators (Blind Spots)
 * Variables: $target_aggregates, $domain_labels
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="e9-card">
    <h2>Critical Risk Indicators (Blind Spots)</h2>
    <div class="e9-alert-box">
        <?php
            $risks_found = false;
            foreach ( $target_aggregates as $name => $data ) {
                foreach ( $domain_labels as $dl ) {
                    if ( ! empty( $data['self_scores'][$dl] ) && ! empty( $data['other_scores'][$dl] ) ) {
                        $s_avg = array_sum( $data['self_scores'][$dl] )  / count( $data['self_scores'][$dl] );
                        $o_avg = array_sum( $data['other_scores'][$dl] ) / count( $data['other_scores'][$dl] );
                        if ( ( $s_avg - $o_avg ) > 0.6 ) {
                            $risks_found = true;
                            echo '<div class="e9-alert-item">'
                               . '<span>🚨</span>'
                               . '<div><strong>' . esc_html( $name ) . ':</strong> Large Perception Gap in <strong>' . esc_html( $dl ) . '</strong>'
                               . ' (Self: ' . number_format( $s_avg, 2 ) . ', Others: ' . number_format( $o_avg, 2 ) . ')</div>'
                               . '</div>';
                        }
                    }
                }
            }
            if ( ! $risks_found ) {
                echo '<p class="e9-text-666">No significant misalignments detected.</p>';
            }
        ?>
    </div>

    <?php
    // --- Healthcare Specific Formulas ---
    $is_healthcare = isset( $domain_aggregates['Staffing Support & Workload Management'] ) || isset( $domain_aggregates['Leadership Trust & Visibility'] );

    if ( $is_healthcare ) {
        // SS: Staffing Support & Workload Management
        $ss_avg = null;
        if ( isset( $domain_aggregates['Staffing Support & Workload Management'] ) && $domain_aggregates['Staffing Support & Workload Management']['count'] > 0 ) {
            $ss_avg = $domain_aggregates['Staffing Support & Workload Management']['sum'] / $domain_aggregates['Staffing Support & Workload Management']['count'];
        }

        // SM: Workplace Climate, Safety & Well-Being
        $sm_avg = null;
        if ( isset( $domain_aggregates['Workplace Climate, Safety & Well-Being'] ) && $domain_aggregates['Workplace Climate, Safety & Well-Being']['count'] > 0 ) {
            $sm_avg = $domain_aggregates['Workplace Climate, Safety & Well-Being']['sum'] / $domain_aggregates['Workplace Climate, Safety & Well-Being']['count'];
        }

        // LS: Leadership Capability & Supervisor Effectiveness
        $ls_avg = null;
        if ( isset( $domain_aggregates['Leadership Capability & Supervisor Effectiveness'] ) && $domain_aggregates['Leadership Capability & Supervisor Effectiveness']['count'] > 0 ) {
            $ls_avg = $domain_aggregates['Leadership Capability & Supervisor Effectiveness']['sum'] / $domain_aggregates['Leadership Capability & Supervisor Effectiveness']['count'];
        }

        // ENG: Employee Engagement & Retention Risk
        $eng_avg = null;
        if ( isset( $domain_aggregates['Employee Engagement & Retention Risk'] ) && $domain_aggregates['Employee Engagement & Retention Risk']['count'] > 0 ) {
            $eng_avg = $domain_aggregates['Employee Engagement & Retention Risk']['sum'] / $domain_aggregates['Employee Engagement & Retention Risk']['count'];
        }

        // TR: Leadership Trust & Visibility
        $tr_avg = null;
        if ( isset( $domain_aggregates['Leadership Trust & Visibility'] ) && $domain_aggregates['Leadership Trust & Visibility']['count'] > 0 ) {
            $tr_avg = $domain_aggregates['Leadership Trust & Visibility']['sum'] / $domain_aggregates['Leadership Trust & Visibility']['count'];
        }

        // COM: Communication & Information Flow
        $hc_com = null;
        if ( isset( $domain_aggregates['Communication & Information Flow'] ) && $domain_aggregates['Communication & Information Flow']['count'] > 0 ) {
            $hc_com = $domain_aggregates['Communication & Information Flow']['sum'] / $domain_aggregates['Communication & Information Flow']['count'];
        }

        // STD: Accountability & Performance Standards
        $hc_std = null;
        if ( isset( $domain_aggregates['Accountability & Performance Standards'] ) && $domain_aggregates['Accountability & Performance Standards']['count'] > 0 ) {
            $hc_std = $domain_aggregates['Accountability & Performance Standards']['sum'] / $domain_aggregates['Accountability & Performance Standards']['count'];
        }

        // RESP: Teamwork & Interdisciplinary Collaboration
        $hc_resp = null;
        if ( isset( $domain_aggregates['Teamwork & Interdisciplinary Collaboration'] ) && $domain_aggregates['Teamwork & Interdisciplinary Collaboration']['count'] > 0 ) {
            $hc_resp = $domain_aggregates['Teamwork & Interdisciplinary Collaboration']['sum'] / $domain_aggregates['Teamwork & Interdisciplinary Collaboration']['count'];
        }

        // ITS: Intent to Stay (Search in question stats)
        $its_avg = null;
        if ( isset( $question_stats['Employee Engagement & Retention Risk'] ) ) {
            foreach ( $question_stats['Employee Engagement & Retention Risk'] as $q_text => $q_data ) {
                if ( stripos( $q_text, 'intend to remain here' ) !== false ) {
                    $sum   = $q_data['self_sum'] + $q_data['manager_sum'] + $q_data['peers_sum'];
                    $count = $q_data['self_count'] + $q_data['manager_count'] + $q_data['peers_count'];
                    if ( $count > 0 ) {
                        $its_avg = $sum / $count;
                    }
                    break;
                }
            }
        }

        echo '<div class="e9-healthcare-risks e9-risk-grid">';

        // 1. Burnout Risk Index (BRI)
        if ( $ss_avg !== null && $sm_avg !== null && $ls_avg !== null ) {
            $bri = ( ( 6 - $ss_avg ) + ( 6 - $sm_avg ) + ( 6 - $ls_avg ) ) / 3;
            $bri_label = 'Severe Risk';
            $bri_color = '#d32f2f';
            if ( $bri < 2.0 ) { $bri_label = 'Low Risk'; $bri_color = '#388e3c'; }
            elseif ( $bri < 3.0 ) { $bri_label = 'Moderate Risk'; $bri_color = '#fbc02d'; }
            elseif ( $bri < 4.0 ) { $bri_label = 'High Risk'; $bri_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $bri_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Burnout Risk Index (BRI)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $bri_color . ';">' . number_format($bri, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Risk Level:</strong> ' . $bri_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: Avg(6-SS, 6-SM, 6-LS)</p>';
            echo '</div>';
        }

        // 2. Retention Risk Score (RRS)
        // If ITS is missing (e.g. 360 report), try to use ENG as a fallback for ITS just to show a score, or skip.
        // Let's use ITS if available, otherwise just use ENG and TR and divide by 2.
        if ( $eng_avg !== null && $tr_avg !== null ) {
            if ( $its_avg !== null ) {
                $rrs = ( ( 6 - $eng_avg ) + ( 6 - $tr_avg ) + ( 6 - $its_avg ) ) / 3;
                $rrs_formula = 'Avg(6-ENG, 6-TR, 6-ITS)';
            } else {
                $rrs = ( ( 6 - $eng_avg ) + ( 6 - $tr_avg ) ) / 2;
                $rrs_formula = 'Avg(6-ENG, 6-TR)';
            }

            $rrs_label = 'Immediate Retention Concern';
            $rrs_color = '#d32f2f';
            if ( $rrs < 2.0 ) { $rrs_label = 'Stable'; $rrs_color = '#388e3c'; }
            elseif ( $rrs < 3.0 ) { $rrs_label = 'Watch List'; $rrs_color = '#fbc02d'; }
            elseif ( $rrs < 4.0 ) { $rrs_label = 'Elevated Risk'; $rrs_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $rrs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Retention Risk Score (RRS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $rrs_color . ';">' . number_format($rrs, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Risk Level:</strong> ' . $rrs_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: ' . $rrs_formula . '</p>';
            echo '</div>';
        }

        // 3. Leadership Confidence Score (LCS)
        $lcs_components = 0;
        $lcs_weight_sum = 0;
        if ( $tr_avg !== null ) { $lcs_components += $tr_avg * 0.40; $lcs_weight_sum += 0.40; }
        if ( $ls_avg !== null ) { $lcs_components += $ls_avg * 0.35; $lcs_weight_sum += 0.35; }
        if ( $hc_com !== null ) { $lcs_components += $hc_com * 0.25; $lcs_weight_sum += 0.25; }

        if ( $lcs_weight_sum > 0 ) {
            $lcs = $lcs_components / $lcs_weight_sum;
            $lcs_label = 'Low Confidence';
            $lcs_color = '#d32f2f'; // Red
            if ( $lcs >= 4.50 ) { $lcs_label = 'Elite Confidence'; $lcs_color = '#388e3c'; }
            elseif ( $lcs >= 4.00 ) { $lcs_label = 'Strong'; $lcs_color = '#1976d2'; }
            elseif ( $lcs >= 3.50 ) { $lcs_label = 'Moderate'; $lcs_color = '#fbc02d'; }
            elseif ( $lcs >= 3.00 ) { $lcs_label = 'Weakening'; $lcs_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $lcs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Leadership Confidence Score (LCS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $lcs_color . ';">' . number_format($lcs, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Interpretation:</strong> ' . $lcs_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: 0.40(TR) + 0.35(CAP) + 0.25(COM)</p>';
            if ( $lcs_weight_sum < 1.0 ) {
                echo '<p class="e9-calc-note">*Calculated with available data only.</p>';
            }
            echo '</div>';
        } else {
            echo '<div class="e9-risk-card e9-card-empty">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Leadership Confidence Score (LCS)</h3>';
            echo '<div class="e9-empty-title">Insufficient Data</div>';
            echo '<p class="e9-empty-desc">Requires TR, CAP, or COM domains.</p>';
            echo '</div>';
        }


        // 4. Safety Climate Score (SCS)
        $scs_components = 0;
        $scs_weight_sum = 0;
        if ( $sm_avg !== null ) { $scs_components += $sm_avg * 0.45; $scs_weight_sum += 0.45; }
        if ( $hc_resp !== null ) { $scs_components += $hc_resp * 0.30; $scs_weight_sum += 0.30; }
        if ( $hc_std !== null ) { $scs_components += $hc_std * 0.25; $scs_weight_sum += 0.25; }

        if ( $scs_weight_sum > 0 ) {
            $scs = $scs_components / $scs_weight_sum;
            $scs_label = 'Serious Safety Concern';
            $scs_color = '#d32f2f';
            if ( $scs >= 4.50 ) { $scs_label = 'High Reliability Culture'; $scs_color = '#388e3c'; }
            elseif ( $scs >= 4.00 ) { $scs_label = 'Strong Safety Climate'; $scs_color = '#1976d2'; }
            elseif ( $scs >= 3.50 ) { $scs_label = 'Adequate but Vulnerable'; $scs_color = '#fbc02d'; }
            elseif ( $scs >= 3.00 ) { $scs_label = 'At Risk'; $scs_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $scs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Safety Climate Score (SCS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $scs_color . ';">' . number_format($scs, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Interpretation:</strong> ' . $scs_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: 0.45(PSY) + 0.30(RESP) + 0.25(STD)</p>';
            if ( $scs_weight_sum < 1.0 ) {
                echo '<p class="e9-calc-note">*Calculated with available data only.</p>';
            }
            echo '</div>';
        } else {
            echo '<div class="e9-risk-card e9-card-empty">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Safety Climate Score (SCS)</h3>';
            echo '<div class="e9-empty-title">Insufficient Data</div>';
            echo '<p class="e9-empty-desc">Requires PSY, RESP, or STD domains.</p>';
            echo '</div>';
        }


        echo '</div>';
    }

    // --- Law Firm Specific Formulas ---
    $is_law_firm = isset( $domain_aggregates['Leadership Trust & Transparency'] ) || isset( $domain_aggregates['Workload Management & Resource Support'] );

    if ( $is_law_firm ) {
        // TR: Trust -> Leadership Trust & Transparency
        $lf_tr = null;
        if ( isset( $domain_aggregates['Leadership Trust & Transparency'] ) && $domain_aggregates['Leadership Trust & Transparency']['count'] > 0 ) {
            $lf_tr = $domain_aggregates['Leadership Trust & Transparency']['sum'] / $domain_aggregates['Leadership Trust & Transparency']['count'];
        }

        // COM: Communication -> Communication & Decision Clarity
        $lf_com = null;
        if ( isset( $domain_aggregates['Communication & Decision Clarity'] ) && $domain_aggregates['Communication & Decision Clarity']['count'] > 0 ) {
            $lf_com = $domain_aggregates['Communication & Decision Clarity']['sum'] / $domain_aggregates['Communication & Decision Clarity']['count'];
        }

        // WLM: Workload Management -> Workload Management & Resource Support
        $lf_wlm = null;
        if ( isset( $domain_aggregates['Workload Management & Resource Support'] ) && $domain_aggregates['Workload Management & Resource Support']['count'] > 0 ) {
            $lf_wlm = $domain_aggregates['Workload Management & Resource Support']['sum'] / $domain_aggregates['Workload Management & Resource Support']['count'];
        }

        // ENG: Engagement -> Engagement & Retention Risk
        $lf_eng = null;
        if ( isset( $domain_aggregates['Engagement & Retention Risk'] ) && $domain_aggregates['Engagement & Retention Risk']['count'] > 0 ) {
            $lf_eng = $domain_aggregates['Engagement & Retention Risk']['sum'] / $domain_aggregates['Engagement & Retention Risk']['count'];
        }

        // DEV: Development -> Professional Development & Growth
        $lf_dev = null;
        if ( isset( $domain_aggregates['Professional Development & Growth'] ) && $domain_aggregates['Professional Development & Growth']['count'] > 0 ) {
            $lf_dev = $domain_aggregates['Professional Development & Growth']['sum'] / $domain_aggregates['Professional Development & Growth']['count'];
        }

        // CAP: Leadership Capability -> Leadership Capability & Manager Effectiveness
        $lf_cap = null;
        if ( isset( $domain_aggregates['Leadership Capability & Manager Effectiveness'] ) && $domain_aggregates['Leadership Capability & Manager Effectiveness']['count'] > 0 ) {
            $lf_cap = $domain_aggregates['Leadership Capability & Manager Effectiveness']['sum'] / $domain_aggregates['Leadership Capability & Manager Effectiveness']['count'];
        }

        // PSY: Psychological Safety -> Workplace Climate & Well-Being
        $lf_psy = null;
        if ( isset( $domain_aggregates['Workplace Climate & Well-Being'] ) && $domain_aggregates['Workplace Climate & Well-Being']['count'] > 0 ) {
            $lf_psy = $domain_aggregates['Workplace Climate & Well-Being']['sum'] / $domain_aggregates['Workplace Climate & Well-Being']['count'];
        }

        // STD: Standards -> Accountability & Performance Standards
        $lf_std = null;
        if ( isset( $domain_aggregates['Accountability & Performance Standards'] ) && $domain_aggregates['Accountability & Performance Standards']['count'] > 0 ) {
            $lf_std = $domain_aggregates['Accountability & Performance Standards']['sum'] / $domain_aggregates['Accountability & Performance Standards']['count'];
        }

        // ITS: Intent to Stay (Search in question stats under Engagement & Retention Risk)
        $lf_its = null;
        if ( isset( $question_stats['Engagement & Retention Risk'] ) ) {
            foreach ( $question_stats['Engagement & Retention Risk'] as $q_text => $q_data ) {
                if ( stripos( $q_text, 'intend to remain here' ) !== false || stripos( $q_text, 'intend to stay' ) !== false ) {
                    $sum   = $q_data['self_sum'] + $q_data['manager_sum'] + $q_data['peers_sum'];
                    $count = $q_data['self_count'] + $q_data['manager_count'] + $q_data['peers_count'];
                    if ( $count > 0 ) {
                        $lf_its = $sum / $count;
                    }
                    break;
                }
            }
        }
        
        echo '<div class="e9-lawfirm-risks e9-risk-grid">';

        // 1. Burnout Risk Index (BRI)
        if ( $lf_wlm !== null && $lf_psy !== null && $lf_cap !== null ) {
            $bri = ( ( 6 - $lf_wlm ) + ( 6 - $lf_psy ) + ( 6 - $lf_cap ) ) / 3;
            $bri_label = 'Severe Risk';
            $bri_color = '#d32f2f';
            if ( $bri < 2.0 ) { $bri_label = 'Low Risk'; $bri_color = '#388e3c'; }
            elseif ( $bri < 3.0 ) { $bri_label = 'Moderate Risk'; $bri_color = '#fbc02d'; }
            elseif ( $bri < 4.0 ) { $bri_label = 'High Risk'; $bri_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $bri_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Burnout Risk Index (BRI)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $bri_color . ';">' . number_format($bri, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Risk Level:</strong> ' . $bri_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: Avg(6-WLM, 6-PSY, 6-CAP)</p>';
            echo '</div>';
        }

        // 2. Retention Risk Score (RRS)
        if ( $lf_eng !== null && $lf_tr !== null ) {
            if ( $lf_its !== null ) {
                $rrs = ( ( 6 - $lf_eng ) + ( 6 - $lf_tr ) + ( 6 - $lf_its ) ) / 3;
                $rrs_formula = 'Avg(6-ENG, 6-TR, 6-ITS)';
            } else {
                $rrs = ( ( 6 - $lf_eng ) + ( 6 - $lf_tr ) ) / 2;
                $rrs_formula = 'Avg(6-ENG, 6-TR)';
            }

            $rrs_label = 'Immediate Retention Concern';
            $rrs_color = '#d32f2f';
            if ( $rrs < 2.0 ) { $rrs_label = 'Stable'; $rrs_color = '#388e3c'; }
            elseif ( $rrs < 3.0 ) { $rrs_label = 'Watch List'; $rrs_color = '#fbc02d'; }
            elseif ( $rrs < 4.0 ) { $rrs_label = 'Elevated Risk'; $rrs_color = '#f57c00'; }

            echo '<div class="e9-risk-card" style="border-left-color: ' . $rrs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Retention Risk Score (RRS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $rrs_color . ';">' . number_format($rrs, 2) . '</div>';
            echo '<p class="e9-my-5"><strong>Risk Level:</strong> ' . $rrs_label . '</p>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: ' . $rrs_formula . '</p>';
            echo '</div>';
        }

        // 3. Leadership Confidence Score (LCS)
        if ( $lf_tr !== null && $lf_cap !== null && $lf_com !== null ) {
            $lcs = ( $lf_tr + $lf_cap + $lf_com ) / 3;
            $lcs_color = '#1976d2';
            echo '<div class="e9-risk-card" style="border-left-color: ' . $lcs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Leadership Confidence Score (LCS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $lcs_color . ';">' . number_format($lcs, 2) . '</div>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: Avg(TR, CAP, COM)</p>';
            echo '</div>';
        }

        // 4. Culture Health Score (CHS)
        if ( $lf_psy !== null && $lf_std !== null && $lf_eng !== null ) {
            $chs = ( $lf_psy + $lf_std + $lf_eng ) / 3;
            $chs_color = '#1976d2';
            echo '<div class="e9-risk-card" style="border-left-color: ' . $chs_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Culture Health Score (CHS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $chs_color . ';">' . number_format($chs, 2) . '</div>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: Avg(PSY, STD, ENG)</p>';
            echo '</div>';
        }

        // 5. Talent Development Score (TDS)
        if ( $lf_dev !== null && $lf_cap !== null && $lf_com !== null ) {
            $tds = ( $lf_dev + $lf_cap + $lf_com ) / 3;
            $tds_color = '#1976d2';
            echo '<div class="e9-risk-card" style="border-left-color: ' . $tds_color . ';">';
            echo '<h3 class="e9-mt-0 e9-fs-16">Talent Development Score (TDS)</h3>';
            echo '<div class="e9-risk-val" style="color: ' . $tds_color . ';">' . number_format($tds, 2) . '</div>';
            echo '<p class="e9-text-muted e9-fs-12 e9-m-0">Formula: Avg(DEV, CAP, COM)</p>';
            echo '</div>';
        }

        echo '</div>';
    }
    ?>
</div>
