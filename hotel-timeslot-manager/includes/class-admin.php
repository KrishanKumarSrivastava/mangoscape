<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Class - Handles admin interface and functionality
 */
class HTM_Admin {
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Hotel Timeslots', 'hotel-timeslot-manager'),
            __('Hotel Timeslots', 'hotel-timeslot-manager'),
            'manage_options',
            'hotel-timeslots',
            array($this, 'render_admin_page'),
            'dashicons-calendar-alt',
            20
        );
    }

    public function enqueue_scripts($hook) {
        if (strpos($hook, 'hotel-timeslots') === false) {
            return;
        }
        
        wp_enqueue_style('htm-admin', HTM_PLUGIN_URL . 'assets/css/admin.css', array(), HTM_PLUGIN_VERSION);
        wp_enqueue_script('htm-admin', HTM_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), HTM_PLUGIN_VERSION, true);
        
        wp_localize_script('htm-admin', 'htmAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('htm_nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this timeslot?', 'hotel-timeslot-manager'),
                'saving' => __('Saving...', 'hotel-timeslot-manager'),
                'saved' => __('Timeslot saved successfully!', 'hotel-timeslot-manager'),
                'error' => __('An error occurred', 'hotel-timeslot-manager')
            )
        ));
    }

    public function render_admin_page() {
        ?>
        <div class="wrap htm-admin-container">
            <h1><?php _e('Hotel Timeslot Manager', 'hotel-timeslot-manager'); ?></h1>
            
            <div class="htm-main-content">
                <!-- Timeslot Form -->
                <div class="htm-form-section">
                    <h2><?php _e('Add/Edit Timeslot', 'hotel-timeslot-manager'); ?></h2>
                    <form id="htm-timeslot-form" class="htm-form">
                        <input type="hidden" id="timeslot-id" name="id" value="">
                        
                        <div class="form-group">
                            <label for="property_id"><?php _e('Property ID', 'hotel-timeslot-manager'); ?></label>
                            <input type="number" id="property_id" name="property_id" required>
                        </div>

                        <div class="form-group">
                            <label for="guest_name"><?php _e('Guest Name', 'hotel-timeslot-manager'); ?></label>
                            <input type="text" id="guest_name" name="guest_name" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="guest_email"><?php _e('Guest Email', 'hotel-timeslot-manager'); ?></label>
                                <input type="email" id="guest_email" name="guest_email">
                            </div>
                            <div class="form-group">
                                <label for="guest_phone"><?php _e('Guest Phone', 'hotel-timeslot-manager'); ?></label>
                                <input type="tel" id="guest_phone" name="guest_phone">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="check_in_date"><?php _e('Check-in Date', 'hotel-timeslot-manager'); ?></label>
                                <input type="date" id="check_in_date" name="check_in_date" required>
                            </div>
                            <div class="form-group">
                                <label for="check_in_time"><?php _e('Check-in Time', 'hotel-timeslot-manager'); ?></label>
                                <input type="time" id="check_in_time" name="check_in_time" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="check_out_date"><?php _e('Check-out Date', 'hotel-timeslot-manager'); ?></label>
                                <input type="date" id="check_out_date" name="check_out_date" required>
                            </div>
                            <div class="form-group">
                                <label for="check_out_time"><?php _e('Check-out Time', 'hotel-timeslot-manager'); ?></label>
                                <input type="time" id="check_out_time" name="check_out_time" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="status"><?php _e('Status', 'hotel-timeslot-manager'); ?></label>
                                <select id="status" name="status" required>
                                    <option value="pending"><?php _e('Pending', 'hotel-timeslot-manager'); ?></option>
                                    <option value="confirmed"><?php _e('Confirmed', 'hotel-timeslot-manager'); ?></option>
                                    <option value="completed"><?php _e('Completed', 'hotel-timeslot-manager'); ?></option>
                                    <option value="cancelled"><?php _e('Cancelled', 'hotel-timeslot-manager'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes"><?php _e('Notes', 'hotel-timeslot-manager'); ?></label>
                            <textarea id="notes" name="notes" rows="4"></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="button button-primary"><?php _e('Save Timeslot', 'hotel-timeslot-manager'); ?></button>
                            <button type="button" class="button" id="reset-form"><?php _e('Reset', 'hotel-timeslot-manager'); ?></button>
                        </div>
                    </form>
                </div>

                <!-- Filters -->
                <div class="htm-filter-section">
                    <h2><?php _e('Filter Timeslots', 'hotel-timeslot-manager'); ?></h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="filter-property"><?php _e('Property ID', 'hotel-timeslot-manager'); ?></label>
                            <input type="number" id="filter-property" placeholder="Filter by property">
                        </div>
                        <div class="form-group">
                            <label for="filter-status"><?php _e('Status', 'hotel-timeslot-manager'); ?></label>
                            <select id="filter-status">
                                <option value=""><?php _e('All Status', 'hotel-timeslot-manager'); ?></option>
                                <option value="pending"><?php _e('Pending', 'hotel-timeslot-manager'); ?></option>
                                <option value="confirmed"><?php _e('Confirmed', 'hotel-timeslot-manager'); ?></option>
                                <option value="completed"><?php _e('Completed', 'hotel-timeslot-manager'); ?></option>
                                <option value="cancelled"><?php _e('Cancelled', 'hotel-timeslot-manager'); ?></option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="button" class="button" id="apply-filters"><?php _e('Apply Filters', 'hotel-timeslot-manager'); ?></button>
                        </div>
                    </div>
                </div>

                <!-- Timeslots Table -->
                <div class="htm-list-section">
                    <h2><?php _e('Timeslots List', 'hotel-timeslot-manager'); ?></h2>
                    <table class="wp-list-table widefat fixed striped" id="timeslots-table">
                        <thead>
                            <tr>
                                <th><?php _e('Guest Name', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Property', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Check-in', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Check-out', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Status', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Contact', 'hotel-timeslot-manager'); ?></th>
                                <th><?php _e('Actions', 'hotel-timeslot-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="timeslots-body">
                            <tr><td colspan="7" style="text-align:center;"><?php _e('Loading...', 'hotel-timeslot-manager'); ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }
}
