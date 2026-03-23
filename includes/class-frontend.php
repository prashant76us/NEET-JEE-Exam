<?php
class NEETJEE_Frontend {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_shortcode('neetjee_dashboard', array($this, 'render_dashboard'));
        add_shortcode('neetjee_test', array($this, 'render_test'));
        add_shortcode('neetjee_study_material', array($this, 'render_study_material'));
    }
    
    public function enqueue_frontend_assets() {
        if (is_user_logged_in()) {
            wp_enqueue_style('neetjee-frontend-css', NEETJEE_PLUGIN_URL . 'assets/css/frontend-style.css', array(), NEETJEE_VERSION);
            wp_enqueue_style('neetjee-responsive-css', NEETJEE_PLUGIN_URL . 'assets/css/responsive.css', array(), NEETJEE_VERSION);
            wp_enqueue_script('neetjee-frontend-js', NEETJEE_PLUGIN_URL . 'assets/js/frontend-script.js', array('jquery'), NEETJEE_VERSION, true);
            wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.0', true);
            
            wp_localize_script('neetjee-frontend-js', 'neetjee_frontend', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('neetjee_frontend_nonce'),
                'time_per_question' => get_option('neetjee_time_per_question', 90)
            ));
        }
    }
    
    public function render_dashboard() {
        if (!is_user_logged_in()) {
            return '<p>Please login to access your dashboard.</p>';
        }
        
        ob_start();
        include NEETJEE_PLUGIN_DIR . 'templates/frontend/dashboard.php';
        return ob_get_clean();
    }
    
    public function render_test($atts) {
        if (!is_user_logged_in()) {
            return '<p>Please login to take tests.</p>';
        }
        
        $atts = shortcode_atts(array(
            'id' => 0,
            'type' => 'practice'
        ), $atts);
        
        ob_start();
        include NEETJEE_PLUGIN_DIR . 'templates/frontend/practice-test.php';
        return ob_get_clean();
    }
    
    public function render_study_material() {
        if (!is_user_logged_in()) {
            return '<p>Please login to access study material.</p>';
        }
        
        ob_start();
        include NEETJEE_PLUGIN_DIR . 'templates/frontend/study-material.php';
        return ob_get_clean();
    }
}