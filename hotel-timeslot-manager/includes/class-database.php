<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database Class - Handles all database operations
 */
class HTM_Database {
    private static $timeslots_table = 'htm_timeslots';
    private static $history_table = 'htm_timeslot_history';

    public function __construct() {
        add_action('wp_ajax_save_timeslot', array($this, 'save_timeslot_ajax'));
        add_action('wp_ajax_delete_timeslot', array($this, 'delete_timeslot_ajax'));
        add_action('wp_ajax_get_timeslots', array($this, 'get_timeslots_ajax'));
    }

    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        $timeslots_table = $wpdb->prefix . self::$timeslots_table;
        $history_table = $wpdb->prefix . self::$history_table;

        // Timeslots table
        $timeslots_sql = "CREATE TABLE IF NOT EXISTS {$timeslots_table} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            property_id BIGINT UNSIGNED NOT NULL,
            guest_name VARCHAR(255) NOT NULL,
            guest_email VARCHAR(255),
            guest_phone VARCHAR(20),
            check_in_date DATE NOT NULL,
            check_in_time TIME NOT NULL,
            check_out_date DATE NOT NULL,
            check_out_time TIME NOT NULL,
            status VARCHAR(50) DEFAULT 'pending',
            notes LONGTEXT,
            created_by BIGINT UNSIGNED NOT NULL,
            updated_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY property_id (property_id),
            KEY status (status),
            KEY check_in_date (check_in_date)
        ) {$charset_collate}";

        // History table
        $history_sql = "CREATE TABLE IF NOT EXISTS {$history_table} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            timeslot_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(50) NOT NULL,
            old_values LONGTEXT,
            new_values LONGTEXT,
            changed_by BIGINT UNSIGNED NOT NULL,
            changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY timeslot_id (timeslot_id),
            KEY action (action),
            FOREIGN KEY (timeslot_id) REFERENCES {$timeslots_table}(id) ON DELETE CASCADE
        ) {$charset_collate}";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($timeslots_sql);
        dbDelta($history_sql);
    }

    public static function insert_timeslot($data) {
        global $wpdb;
        $table = $wpdb->prefix . self::$timeslots_table;
        
        $data['created_by'] = get_current_user_id();
        $data['updated_by'] = get_current_user_id();
        
        $result = $wpdb->insert($table, $data, array(
            '%d', // property_id
            '%s', // guest_name
            '%s', // guest_email
            '%s', // guest_phone
            '%s', // check_in_date
            '%s', // check_in_time
            '%s', // check_out_date
            '%s', // check_out_time
            '%s', // status
            '%s', // notes
            '%d', // created_by
            '%d'  // updated_by
        ));
        
        if ($result) {
            self::log_history($wpdb->insert_id, 'create', null, $data);
            return $wpdb->insert_id;
        }
        return false;
    }

    public static function update_timeslot($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . self::$timeslots_table;
        
        $old_data = self::get_timeslot($id);
        $data['updated_by'] = get_current_user_id();
        
        $result = $wpdb->update($table, $data, array('id' => $id), array(
            '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d'
        ), array('%d'));
        
        if ($result !== false) {
            self::log_history($id, 'update', $old_data, $data);
            return true;
        }
        return false;
    }

    public static function get_timeslot($id) {
        global $wpdb;
        $table = $wpdb->prefix . self::$timeslots_table;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
    }

    public static function get_timeslots($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . self::$timeslots_table;
        
        $property_id = isset($args['property_id']) ? intval($args['property_id']) : 0;
        $status = isset($args['status']) ? sanitize_text_field($args['status']) : '';
        $limit = isset($args['limit']) ? intval($args['limit']) : 100;
        $offset = isset($args['offset']) ? intval($args['offset']) : 0;
        
        $query = "SELECT * FROM {$table} WHERE 1=1";
        $params = array();
        
        if ($property_id > 0) {
            $query .= " AND property_id = %d";
            $params[] = $property_id;
        }
        
        if (!empty($status)) {
            $query .= " AND status = %s";
            $params[] = $status;
        }
        
        $query .= " ORDER BY check_in_date DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, ...$params);
        }
        
        return $wpdb->get_results($query, ARRAY_A);
    }

    public static function delete_timeslot($id) {
        global $wpdb;
        $table = $wpdb->prefix . self::$timeslots_table;
        
        $old_data = self::get_timeslot($id);
        $result = $wpdb->delete($table, array('id' => $id), array('%d'));
        
        if ($result) {
            self::log_history($id, 'delete', $old_data, null);
            return true;
        }
        return false;
    }

    public static function get_history($timeslot_id) {
        global $wpdb;
        $table = $wpdb->prefix . self::$history_table;
        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE timeslot_id = %d ORDER BY changed_at DESC", $timeslot_id),
            ARRAY_A
        );
    }

    private static function log_history($timeslot_id, $action, $old_values, $new_values) {
        global $wpdb;
        $table = $wpdb->prefix . self::$history_table;
        
        $wpdb->insert($table, array(
            'timeslot_id' => $timeslot_id,
            'action' => $action,
            'old_values' => is_array($old_values) ? json_encode($old_values) : null,
            'new_values' => is_array($new_values) ? json_encode($new_values) : null,
            'changed_by' => get_current_user_id()
        ), array('%d', '%s', '%s', '%s', '%d'));
    }

    public function save_timeslot_ajax() {
        check_ajax_referer('htm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        $data = array(
            'property_id' => intval($_POST['property_id']),
            'guest_name' => sanitize_text_field($_POST['guest_name']),
            'guest_email' => sanitize_email($_POST['guest_email']),
            'guest_phone' => sanitize_text_field($_POST['guest_phone']),
            'check_in_date' => sanitize_text_field($_POST['check_in_date']),
            'check_in_time' => sanitize_text_field($_POST['check_in_time']),
            'check_out_date' => sanitize_text_field($_POST['check_out_date']),
            'check_out_time' => sanitize_text_field($_POST['check_out_time']),
            'status' => sanitize_text_field($_POST['status']),
            'notes' => sanitize_textarea_field($_POST['notes'])
        );
        
        if ($id > 0) {
            $result = self::update_timeslot($id, $data);
        } else {
            $result = self::insert_timeslot($data);
        }
        
        if ($result) {
            wp_send_json_success(array('id' => $result));
        } else {
            wp_send_json_error('Failed to save timeslot');
        }
    }

    public function delete_timeslot_ajax() {
        check_ajax_referer('htm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $id = intval($_POST['id']);
        
        if (self::delete_timeslot($id)) {
            wp_send_json_success('Timeslot deleted');
        } else {
            wp_send_json_error('Failed to delete timeslot');
        }
    }

    public function get_timeslots_ajax() {
        check_ajax_referer('htm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $args = array(
            'property_id' => intval($_POST['property_id'] ?? 0),
            'status' => sanitize_text_field($_POST['status'] ?? ''),
            'limit' => intval($_POST['limit'] ?? 100),
            'offset' => intval($_POST['offset'] ?? 0)
        );
        
        $timeslots = self::get_timeslots($args);
        wp_send_json_success($timeslots);
    }
}
