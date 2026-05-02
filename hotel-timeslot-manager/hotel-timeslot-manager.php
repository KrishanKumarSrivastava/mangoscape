<?php
/**
 * Plugin Name: Hotel Timeslot Manager
 * Plugin URI: https://github.com/KrishanKumarSrivastava/mangoscape
 * Description: Manage guest check-in and check-out time slots for your hotel. Allows caretakers and admins to add time slots when guests arrive at the property.
 * Version: 1.0.0
 * Author: Mangoscape Development Team
 * Author URI: https://mangoscape.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hotel-timeslot-manager
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HTM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HTM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HTM_PLUGIN_VERSION', '1.0.0');

// Include required classes
require_once HTM_PLUGIN_DIR . 'includes/class-database.php';
require_once HTM_PLUGIN_DIR . 'includes/class-admin.php';
require_once HTM_PLUGIN_DIR . 'includes/class-frontend.php';
require_once HTM_PLUGIN_DIR . 'includes/class-api.php';

/**
 * Main Plugin Class
 */
class Hotel_Timeslot_Manager {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function init() {
        load_plugin_textdomain('hotel-timeslot-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        new HTM_Database();
        new HTM_Admin();
        new HTM_Frontend();
        new HTM_API();
    }

    public function activate() {
        HTM_Database::create_tables();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize plugin
Hotel_Timeslot_Manager::get_instance();
