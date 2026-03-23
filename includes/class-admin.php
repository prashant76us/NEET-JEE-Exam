<?php
class NEETJEE_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menus'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    public function add_admin_menus() {
        add_menu_page(
            'NEET/JEE Exam Prep',
            'NEET/JEE Prep',
            'manage_options',
            'neetjee-dashboard',
            array($this, 'render_dashboard'),
            'dashicons-welcome-learn-more',
            30
        );
        
        add_submenu_page(
            'neetjee-dashboard',
            'Questions',
            'Questions',
            'manage_options',
            'neetjee-questions',
            array($this, 'render_questions_page')
        );
        
        add_submenu_page(
            'neetjee-dashboard',
            'Study Material',
            'Study Material',
            'manage_options',
            'neetjee-study-material',
            array($this, 'render_study_material_page')
        );
        
        add_submenu_page(
            'neetjee-dashboard',
            'Analytics',
            'Analytics',
            'manage_options',
            'neetjee-analytics',
            array($this, 'render_analytics_page')
        );
        
        add_submenu_page(
            'neetjee-dashboard',
            'Settings',
            'Settings',
            'manage_options',
            'neetjee-settings',
            array($this, 'render_settings_page')
        );
    }
    
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'neetjee') !== false) {
            wp_enqueue_style('neetjee-admin-css', NEETJEE_PLUGIN_URL . 'assets/css/admin-style.css', array(), NEETJEE_VERSION);
            wp_enqueue_script('neetjee-admin-js', NEETJEE_PLUGIN_URL . 'assets/js/admin-script.js', array('jquery'), NEETJEE_VERSION, true);
            wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.0', true);
            
            wp_localize_script('neetjee-admin-js', 'neetjee_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('neetjee_admin_nonce')
            ));
        }
    }
    
    public function register_settings() {
        register_setting('neetjee_settings_group', 'neetjee_exam_type');
        register_setting('neetjee_settings_group', 'neetjee_questions_per_test');
        register_setting('neetjee_settings_group', 'neetjee_time_per_question');
        register_setting('neetjee_settings_group', 'neetjee_enable_analytics');
        register_setting('neetjee_settings_group', 'neetjee_enable_study_material');
    }
    
    public function render_dashboard() {
        global $wpdb;
        
        $total_questions = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_questions");
        $total_tests = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_tests");
        $total_study_materials = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_study_material");
        $avg_score = $wpdb->get_var("SELECT AVG(score_percentage) FROM {$wpdb->prefix}neetjee_tests WHERE status = 'completed'");
        
        include NEETJEE_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }
    
    public function render_questions_page() {
        global $wpdb;
        
        if (isset($_POST['add_question'])) {
            $this->add_question();
        } elseif (isset($_POST['edit_question'])) {
            $this->update_question();
        } elseif (isset($_GET['delete'])) {
            $this->delete_question();
        }
        
        $questions = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}neetjee_questions ORDER BY id DESC");
        include NEETJEE_PLUGIN_DIR . 'templates/admin/questions.php';
    }
    
    public function render_study_material_page() {
        global $wpdb;
        
        if (isset($_POST['add_material'])) {
            $this->add_study_material();
        }
        
        $materials = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}neetjee_study_material ORDER BY created_at DESC");
        include NEETJEE_PLUGIN_DIR . 'templates/admin/study-material.php';
    }
    
    public function render_analytics_page() {
        include NEETJEE_PLUGIN_DIR . 'templates/admin/analytics.php';
    }
    
    public function render_settings_page() {
        include NEETJEE_PLUGIN_DIR . 'templates/admin/settings.php';
    }
    
    private function add_question() {
        global $wpdb;
        
        $data = array(
            'exam_type' => sanitize_text_field($_POST['exam_type']),
            'subject' => sanitize_text_field($_POST['subject']),
            'topic' => sanitize_text_field($_POST['topic']),
            'question' => wp_kses_post($_POST['question']),
            'option_a' => sanitize_text_field($_POST['option_a']),
            'option_b' => sanitize_text_field($_POST['option_b']),
            'option_c' => sanitize_text_field($_POST['option_c']),
            'option_d' => sanitize_text_field($_POST['option_d']),
            'correct_answer' => sanitize_text_field($_POST['correct_answer']),
            'explanation' => wp_kses_post($_POST['explanation']),
            'difficulty_level' => intval($_POST['difficulty_level'])
        );
        
        $wpdb->insert($wpdb->prefix . 'neetjee_questions', $data);
        
        if ($wpdb->insert_id) {
            echo '<div class="notice notice-success"><p>Question added successfully!</p></div>';
        }
    }
    
    private function update_question() {
        global $wpdb;
        
        $id = intval($_POST['question_id']);
        
        $data = array(
            'exam_type' => sanitize_text_field($_POST['exam_type']),
            'subject' => sanitize_text_field($_POST['subject']),
            'topic' => sanitize_text_field($_POST['topic']),
            'question' => wp_kses_post($_POST['question']),
            'option_a' => sanitize_text_field($_POST['option_a']),
            'option_b' => sanitize_text_field($_POST['option_b']),
            'option_c' => sanitize_text_field($_POST['option_c']),
            'option_d' => sanitize_text_field($_POST['option_d']),
            'correct_answer' => sanitize_text_field($_POST['correct_answer']),
            'explanation' => wp_kses_post($_POST['explanation']),
            'difficulty_level' => intval($_POST['difficulty_level'])
        );
        
        $wpdb->update($wpdb->prefix . 'neetjee_questions', $data, array('id' => $id));
        
        echo '<div class="notice notice-success"><p>Question updated successfully!</p></div>';
    }
    
    private function delete_question() {
        global $wpdb;
        
        $id = intval($_GET['delete']);
        $wpdb->delete($wpdb->prefix . 'neetjee_questions', array('id' => $id));
        
        echo '<div class="notice notice-success"><p>Question deleted successfully!</p></div>';
    }
    
    private function add_study_material() {
        global $wpdb;
        
        $data = array(
            'exam_type' => sanitize_text_field($_POST['exam_type']),
            'subject' => sanitize_text_field($_POST['subject']),
            'topic' => sanitize_text_field($_POST['topic']),
            'title' => sanitize_text_field($_POST['title']),
            'content' => wp_kses_post($_POST['content']),
            'material_type' => sanitize_text_field($_POST['material_type'])
        );
        
        // Handle file upload
        if (!empty($_FILES['material_file']['name'])) {
            $upload = wp_upload_bits($_FILES['material_file']['name'], null, file_get_contents($_FILES['material_file']['tmp_name']));
            if (!$upload['error']) {
                $data['file_url'] = $upload['url'];
            }
        }
        
        $wpdb->insert($wpdb->prefix . 'neetjee_study_material', $data);
        
        if ($wpdb->insert_id) {
            echo '<div class="notice notice-success"><p>Study material added successfully!</p></div>';
        }
    }
}