<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$img_dir = E9_PLUGIN_URL . 'public/images/';
?>
<div class="e9-welcome-template-wrapper" style="
    --bg-color: #0b465a;
    --card-bg: #073544;
    --border-color: rgba(69, 169, 185, 0.3);
    --text-main: #ffffff;
    --text-muted: #a3c4cd;
    --accent-color: #45a9b9;
    --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    font-family: 'Inter', sans-serif;
    color: var(--text-main);
    line-height: 1.6;
    display: flex;
    justify-content: center;
    width: 100%;
">
    <div style="max-width: 900px; width: 100%; display: flex; flex-direction: column; align-items: center;">
        <!-- Header & Logo -->
        <div style="text-align: center; margin-bottom: 30px;">
            <img src="<?php echo esc_url( $img_dir . 'logo.png' ); ?>" alt="Elite 9 Talent Solutions" style="max-width: 150px; height: auto; margin-bottom: 25px;">
        </div>

        <!-- Welcome Box -->
        <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 40px 30px; text-align: center; box-shadow: var(--card-shadow); max-width: 750px; width: 100%; margin-bottom: 25px;">
            <h1 style="font-family: 'Outfit', sans-serif; font-size: 28px; font-weight: 700; margin-bottom: 20px; letter-spacing: -0.5px;">Welcome to the Elite 9 Leadership Engine</h1>
            <p style="color: var(--text-muted); font-size: 15px; line-height: 1.7; margin: 0;">Thank you for participating in this important initiative. Your organization has partnered with Elite 9 Talent Solutions to utilize the Elite 9 Leadership Engine, a data-driven platform designed to strengthen leadership effectiveness, improve workplace culture, and support organizational success.</p>
        </div>

        <!-- Down Arrow Button -->
        <div style="margin-bottom: 50px;">
            <div style="display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; background-color: var(--accent-color); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);">
                <img src="<?php echo esc_url( $img_dir . 'down.png' ); ?>" alt="Scroll Down" style="width: 20px; height: 20px;">
            </div>
        </div>

        <!-- Two Components Grid -->
        <h2 style="font-family: 'Outfit', sans-serif; font-size: 20px; font-weight: 600; text-align: center; margin-bottom: 30px; letter-spacing: -0.2px;">This system includes two key components:</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; width: 100%; margin-bottom: 60px;">
            <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; box-shadow: var(--card-shadow); display: flex; flex-direction: column;">
                <div style="width: 100%; height: 180px; overflow: hidden; border-bottom: 1px solid var(--border-color);">
                    <img src="<?php echo esc_url( $img_dir . '1.png' ); ?>" alt="Organizational Climate Survey" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px; text-align: center; flex-grow: 1; display: flex; flex-direction: column;">
                    <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 15px; color: var(--text-main);">Organizational Climate Survey</h2>
                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.6; margin: 0;">The Climate Survey gathers employee feedback regarding workplace culture, communication, leadership effectiveness, teamwork, accountability, engagement, and overall organizational health. Your responses help leadership better understand strengths, identify opportunities for improvement, and make informed decisions that positively impact employees and the organization.</p>
                </div>
            </div>
            <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; box-shadow: var(--card-shadow); display: flex; flex-direction: column;">
                <div style="width: 100%; height: 180px; overflow: hidden; border-bottom: 1px solid var(--border-color);">
                    <img src="<?php echo esc_url( $img_dir . '2.png' ); ?>" alt="Leadership 360 Reports" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px; text-align: center; flex-grow: 1; display: flex; flex-direction: column;">
                    <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 15px; color: var(--text-main);">Leadership 360 Reports</h2>
                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.6; margin: 0;">The system also includes Leadership 360 Assessments for designated leaders. These reports gather confidential feedback from multiple perspectives such as self, supervisors, peers, and direct reports. The purpose is leadership growth, increased self-awareness, and targeted professional development.</p>
                </div>
            </div>
        </div>

        <!-- Confidentiality & Anonymity Section -->
        <div style="width: 100%; margin-bottom: 50px;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; color: var(--accent-color); text-align: center; margin-bottom: 15px; position: relative; padding-bottom: 15px; text-transform: capitalize; border-bottom: 1px solid var(--border-color);">Confidentiality & Anonymity</h2>
            <p style="text-align: center; font-size: 15px; color: var(--text-muted); margin-bottom: 25px;">Your feedback is extremely valuable.</p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; width: 100%;">
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'check.png' ); ?>" alt="Check" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">Climate Survey responses are reported in aggregate form and are not tied to your identity.</p>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'check.png' ); ?>" alt="Check" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">360 feedback is combined with responses from other raters and is never attributed to a specific individual.</p>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'check.png' ); ?>" alt="Check" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">Results are used for development, organizational improvement, and strategic decision-making.</p>
                </div>
            </div>
        </div>

        <!-- Why Your Participation Matters -->
        <div style="width: 100%; margin-bottom: 50px;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; color: var(--accent-color); text-align: center; margin-bottom: 15px; position: relative; padding-bottom: 15px; text-transform: capitalize; border-bottom: 1px solid var(--border-color);">Why Your Participation Matters</h2>
            <p style="max-width: 750px; margin: 0 auto 35px auto; text-align: center; font-size: 15px; color: var(--text-muted); line-height: 1.7;">Honest feedback creates meaningful change. Your input helps identify what is working well and where improvements can be made related to communication, trust, leadership, staffing support, morale, and organizational effectiveness.</p>
            
            <h3 style="text-align: center; font-size: 15px; font-weight: 600; margin-bottom: 20px; color: var(--text-main);">Survey Instructions</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; width: 100%;">
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'warning.png' ); ?>" alt="Notice" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">Please answer each question honestly based on your experience.</p>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'warning.png' ); ?>" alt="Notice" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">There are no right or wrong answers.</p>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'warning.png' ); ?>" alt="Notice" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">Use the response scale that best reflects your perspective.</p>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 25px 20px; text-align: center; box-shadow: var(--card-shadow);">
                    <div style="width: 40px; height: 40px; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center;">
                        <img src="<?php echo esc_url( $img_dir . 'warning.png' ); ?>" alt="Notice" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <p style="font-size: 12px; color: var(--text-muted); line-height: 1.6; margin: 0;">Complete all items whenever possible.</p>
                </div>
            </div>
        </div>

        <!-- Thank You Section -->
        <div style="text-align: center; max-width: 700px; width: 100%; margin: 60px 0;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 22px; font-weight: 600; margin-bottom: 20px; letter-spacing: 4px; text-transform: uppercase;">Thank You</h2>
            <p style="color: var(--text-muted); font-size: 14px; line-height: 1.7; margin: 0;">We appreciate your time and participation. Your voice matters, and your feedback contributes directly to building a stronger organization and more effective leadership culture.</p>
        </div>

        <!-- How It Works Section -->
        <div style="width: 100%; margin-bottom: 50px;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; color: var(--accent-color); text-align: center; margin-bottom: 15px; position: relative; padding-bottom: 15px; text-transform: capitalize; border-bottom: 1px solid var(--border-color);">HOW IT WORKS</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 25px; width: 100%;">
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 30px 25px; box-shadow: var(--card-shadow); display: flex; gap: 20px; align-items: flex-start;">
                    <div style="font-family: 'Outfit', sans-serif; font-size: 56px; font-weight: 700; color: rgba(69, 169, 185, 0.4); line-height: 1; margin-top: -5px;">1</div>
                    <div style="flex-grow: 1;">
                        <h3 style="font-family: 'Outfit', sans-serif; font-size: 16px; font-weight: 700; color: var(--accent-color); margin-bottom: 10px; letter-spacing: 0.5px; margin-top: 0;">DEPLOY</h3>
                        <p style="color: var(--text-muted); font-size: 12px; line-height: 1.6; margin: 0;">Climate Survey and 360 Assessment deployed across your organization - capturing feedback from all levels: self, peers, supervisors, and direct reports.</p>
                    </div>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 30px 25px; box-shadow: var(--card-shadow); display: flex; gap: 20px; align-items: flex-start;">
                    <div style="font-family: 'Outfit', sans-serif; font-size: 56px; font-weight: 700; color: rgba(69, 169, 185, 0.4); line-height: 1; margin-top: -5px;">2</div>
                    <div style="flex-grow: 1;">
                        <h3 style="font-family: 'Outfit', sans-serif; font-size: 16px; font-weight: 700; color: var(--accent-color); margin-bottom: 10px; letter-spacing: 0.5px; margin-top: 0;">ANALYZE</h3>
                        <p style="color: var(--text-muted); font-size: 12px; line-height: 1.6; margin: 0;">The Elite Engine scores all nine domains and calculates Burnout Risk, Retention Risk, Leadership Confidence, and Safety Climate scores.</p>
                    </div>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 30px 25px; box-shadow: var(--card-shadow); display: flex; gap: 20px; align-items: flex-start;">
                    <div style="font-family: 'Outfit', sans-serif; font-size: 56px; font-weight: 700; color: rgba(69, 169, 185, 0.4); line-height: 1; margin-top: -5px;">3</div>
                    <div style="flex-grow: 1;">
                        <h3 style="font-family: 'Outfit', sans-serif; font-size: 16px; font-weight: 700; color: var(--accent-color); margin-bottom: 10px; letter-spacing: 0.5px; margin-top: 0;">INTERVENE</h3>
                        <p style="color: var(--text-muted); font-size: 12px; line-height: 1.6; margin: 0;">Full diagnostic report delivered in 14 days with a targeted Intervention Roadmap - specific, prioritized actions tied directly to your findings.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Executive Dashboard Outputs -->
        <div style="width: 100%; margin-bottom: 0;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 18px; color: var(--accent-color); text-align: center; margin-bottom: 15px; position: relative; padding-bottom: 15px; text-transform: capitalize; border-bottom: 1px solid var(--border-color);">EXECUTIVE DASHBOARD OUTPUTS</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; width: 100%;">
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; box-shadow: var(--card-shadow);">
                    <div style="background-color: #0c566f; border-bottom: 1px solid var(--border-color); padding: 15px; text-align: center; font-family: 'Outfit', sans-serif; font-size: 14px; font-weight: 700; color: #ffffff;">Burnout Risk Index</div>
                    <ul style="padding: 20px 15px; list-style: none; display: flex; flex-direction: column; gap: 12px; margin: 0;">
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Staffing</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Stress</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Support</li>
                    </ul>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; box-shadow: var(--card-shadow);">
                    <div style="background-color: #0c566f; border-bottom: 1px solid var(--border-color); padding: 15px; text-align: center; font-family: 'Outfit', sans-serif; font-size: 14px; font-weight: 700; color: #ffffff;">Retention Risk Score</div>
                    <ul style="padding: 20px 15px; list-style: none; display: flex; flex-direction: column; gap: 12px; margin: 0;">
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Engagement</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Trust</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Intent to Stay</li>
                    </ul>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; box-shadow: var(--card-shadow);">
                    <div style="background-color: #0c566f; border-bottom: 1px solid var(--border-color); padding: 15px; text-align: center; font-family: 'Outfit', sans-serif; font-size: 14px; font-weight: 700; color: #ffffff;">Leadership Confidence</div>
                    <ul style="padding: 20px 15px; list-style: none; display: flex; flex-direction: column; gap: 12px; margin: 0;">
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Trust</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Capability</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Communication</li>
                    </ul>
                </div>
                <div style="background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; box-shadow: var(--card-shadow);">
                    <div style="background-color: #0c566f; border-bottom: 1px solid var(--border-color); padding: 15px; text-align: center; font-family: 'Outfit', sans-serif; font-size: 14px; font-weight: 700; color: #ffffff;">Safety Climate Score</div>
                    <ul style="padding: 20px 15px; list-style: none; display: flex; flex-direction: column; gap: 12px; margin: 0;">
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Psych Safety</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Response</li>
                        <li style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);"><img src="<?php echo esc_url( $img_dir . 'bullet.png' ); ?>" alt="Plus" style="width: 12px; height: 12px; flex-shrink: 0;">Standards</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
