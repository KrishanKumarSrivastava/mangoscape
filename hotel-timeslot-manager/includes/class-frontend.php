<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Frontend Class - Handles frontend display and shortcodes
 */
class HTM_Frontend {
    public function __construct() {
        add_shortcode('hotel_timeslots', array($this, 'render_timeslots_shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function enqueue_scripts() {
        wp_enqueue_style('htm-frontend', HTM_PLUGIN_URL . 'assets/css/frontend.css', array(), HTM_PLUGIN_VERSION);
        wp_enqueue_script('htm-frontend', HTM_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), HTM_PLUGIN_VERSION, true);
    }

    public function render_timeslots_shortcode($atts) {
        $atts = shortcode_atts(array(
            'property_id' => 0,
            'status' => '',
            'limit' => 50
        ), $atts, 'hotel_timeslots');
        
        $property_id = intval($atts['property_id']);
        
        if ($property_id <= 0) {
            return '<p style="color: red;">' . __('Property ID is required', 'hotel-timeslot-manager') . '</p>';
        }
        
        $args = array(
            'property_id' => $property_id,
            'status' => sanitize_text_field($atts['status']),
            'limit' => intval($atts['limit'])
        );
        
        $timeslots = HTM_Database::get_timeslots($args);
        
        ob_start();
        ?>
        <div class="htm-timeslots-container">
            <div class="htm-timeslots-grid">
                <?php if (empty($timeslots)): ?>
                    <div class="htm-no-timeslots">
                        <p><?php _e('No timeslots found', 'hotel-timeslot-manager'); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($timeslots as $timeslot): ?>
                        <div class="htm-timeslot-card htm-status-<?php echo esc_attr($timeslot['status']); ?>">
                            <div class="htm-card-header">
                                <h3><?php echo esc_html($timeslot['guest_name']); ?></h3>
                                <span class="htm-status-badge"><?php echo esc_html(ucfirst($timeslot['status'])); ?></span>
                            </div>
                            
                            <div class="htm-card-body">
                                <div class="htm-time-info">
                                    <div class="htm-checkin">
                                        <strong><?php _e('Check-in', 'hotel-timeslot-manager'); ?></strong>
                                        <p><?php echo esc_html($timeslot['check_in_date']); ?></p>
                                        <p class="htm-time"><?php echo esc_html($timeslot['check_in_time']); ?></p>
                                    </div>
                                    <div class="htm-divider"></div>
                                    <div class="htm-checkout">
                                        <strong><?php _e('Check-out', 'hotel-timeslot-manager'); ?></strong>
                                        <p><?php echo esc_html($timeslot['check_out_date']); ?></p>
                                        <p class="htm-time"><?php echo esc_html($timeslot['check_out_time']); ?></p>
                                    </div>
                                </div>

                                <?php if (!empty($timeslot['guest_email']) || !empty($timeslot['guest_phone'])): ?>
                                    <div class="htm-contact-info">
                                        <?php if (!empty($timeslot['guest_email'])): ?>
                                            <p><strong><?php _e('Email:', 'hotel-timeslot-manager'); ?></strong> <a href="mailto:<?php echo esc_attr($timeslot['guest_email']); ?>"><?php echo esc_html($timeslot['guest_email']); ?></a></p>
                                        <?php endif; ?>
                                        <?php if (!empty($timeslot['guest_phone'])): ?>
                                            <p><strong><?php _e('Phone:', 'hotel-timeslot-manager'); ?></strong> <a href="tel:<?php echo esc_attr($timeslot['guest_phone']); ?>"><?php echo esc_html($timeslot['guest_phone']); ?></a></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($timeslot['notes'])): ?>
                                    <div class="htm-notes">
                                        <strong><?php _e('Notes:', 'hotel-timeslot-manager'); ?></strong>
                                        <p><?php echo wp_kses_post($timeslot['notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="htm-card-footer">
                                <small><?php _e('Updated:', 'hotel-timeslot-manager'); ?> <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($timeslot['updated_at']))); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
