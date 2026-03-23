<?php
/**
 * Plugin Name: NEET/JEE Exam Prep
 * Plugin URI: https://prashantj.info/neet-jee-exam-prep
 * Description: Comprehensive exam preparation plugin for NEET and JEE aspirants with practice tests, performance analytics, and study materials.
 * Version: 1.0.0
 * Author: Prashant J.
 * Author URI: https://prashantj.info
 * License: GPL v2 or later
 * Text Domain: neet-jee-exam-prep
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('NEETJEE_VERSION', '1.0.0');
define('NEETJEE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NEETJEE_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once NEETJEE_PLUGIN_DIR . 'includes/class-db.php';
require_once NEETJEE_PLUGIN_DIR . 'includes/class-admin.php';
require_once NEETJEE_PLUGIN_DIR . 'includes/class-frontend.php';
require_once NEETJEE_PLUGIN_DIR . 'includes/class-ajax-handler.php';
require_once NEETJEE_PLUGIN_DIR . 'includes/class-shortcodes.php';

class NEETJEE_Exam_Prep {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // Activation hook
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Deactivation hook
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Initialize classes
        new NEETJEE_DB();
        new NEETJEE_Admin();
        new NEETJEE_Frontend();
        new NEETJEE_Ajax_Handler();
        new NEETJEE_Shortcodes();
        
        // Load text domain
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }
    
    public function activate() {
        // Create database tables
        NEETJEE_DB::create_tables();
        
        // Set default options
        $default_options = array(
            'exam_type' => 'both',
            'questions_per_test' => 50,
            'time_per_question' => 90,
            'enable_analytics' => true,
            'enable_study_material' => true
        );
        
        foreach ($default_options as $key => $value) {
            if (!get_option('neetjee_' . $key)) {
                add_option('neetjee_' . $key, $value);
            }
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        // Clean up scheduled events
        wp_clear_scheduled_hook('neetjee_daily_analytics');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    public function load_textdomain() {
        load_plugin_textdomain('neet-jee-exam-prep', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
}

// Initialize plugin
NEETJEE_Exam_Prep::get_instance();