<?php
class NEETJEE_DB {
    
    public function __construct() {
        global $wpdb;
        $this->table_questions = $wpdb->prefix . 'neetjee_questions';
        $this->table_tests = $wpdb->prefix . 'neetjee_tests';
        $this->table_results = $wpdb->prefix . 'neetjee_results';
        $this->table_study_material = $wpdb->prefix . 'neetjee_study_material';
    }
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Questions table
        $sql_questions = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}neetjee_questions (
            id int(11) NOT NULL AUTO_INCREMENT,
            exam_type varchar(10) NOT NULL,
            subject varchar(50) NOT NULL,
            topic varchar(100),
            question text NOT NULL,
            option_a text NOT NULL,
            option_b text NOT NULL,
            option_c text NOT NULL,
            option_d text NOT NULL,
            correct_answer char(1) NOT NULL,
            explanation text,
            difficulty_level int(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY exam_type (exam_type),
            KEY subject (subject)
        ) $charset_collate;";
        
        // Tests table
        $sql_tests = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}neetjee_tests (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            exam_type varchar(10) NOT NULL,
            subject varchar(50),
            questions text,
            total_questions int(11),
            answered_questions int(11) DEFAULT 0,
            correct_answers int(11) DEFAULT 0,
            wrong_answers int(11) DEFAULT 0,
            score_percentage float DEFAULT 0,
            time_taken int(11) DEFAULT 0,
            start_time datetime,
            end_time datetime,
            status varchar(20) DEFAULT 'in_progress',
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY exam_type (exam_type)
        ) $charset_collate;";
        
        // Results table
        $sql_results = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}neetjee_results (
            id int(11) NOT NULL AUTO_INCREMENT,
            test_id int(11) NOT NULL,
            user_id int(11) NOT NULL,
            question_id int(11) NOT NULL,
            selected_answer char(1),
            is_correct tinyint(1) DEFAULT 0,
            time_spent int(11) DEFAULT 0,
            PRIMARY KEY (id),
            KEY test_id (test_id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Study material table
        $sql_study = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}neetjee_study_material (
            id int(11) NOT NULL AUTO_INCREMENT,
            exam_type varchar(10) NOT NULL,
            subject varchar(50) NOT NULL,
            topic varchar(100),
            title varchar(255) NOT NULL,
            content longtext,
            file_url varchar(255),
            material_type varchar(50),
            views int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY exam_type (exam_type),
            KEY subject (subject)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_questions);
        dbDelta($sql_tests);
        dbDelta($sql_results);
        dbDelta($sql_study);
        
        // Insert sample questions
        self::insert_sample_data();
    }
    
    private static function insert_sample_data() {
        global $wpdb;
        
        $questions_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_questions");
        
        if ($questions_count == 0) {
            // Physics sample questions
            $physics_questions = array(
                array(
                    'exam_type' => 'neet',
                    'subject' => 'Physics',
                    'topic' => 'Mechanics',
                    'question' => 'A body of mass 2 kg is moving with a velocity of 10 m/s. What is its kinetic energy?',
                    'option_a' => '50 J',
                    'option_b' => '100 J',
                    'option_c' => '150 J',
                    'option_d' => '200 J',
                    'correct_answer' => 'b',
                    'explanation' => 'Kinetic Energy = (1/2)mv² = (1/2) × 2 × 10² = 100 J'
                ),
                array(
                    'exam_type' => 'neet',
                    'subject' => 'Physics',
                    'topic' => 'Electricity',
                    'question' => 'What is the SI unit of electric current?',
                    'option_a' => 'Volt',
                    'option_b' => 'Ohm',
                    'option_c' => 'Ampere',
                    'option_d' => 'Watt',
                    'correct_answer' => 'c',
                    'explanation' => 'The SI unit of electric current is Ampere (A)'
                ),
                array(
                    'exam_type' => 'jee',
                    'subject' => 'Physics',
                    'topic' => 'Thermodynamics',
                    'question' => 'The first law of thermodynamics is based on which principle?',
                    'option_a' => 'Conservation of mass',
                    'option_b' => 'Conservation of energy',
                    'option_c' => 'Conservation of momentum',
                    'option_d' => 'Conservation of charge',
                    'correct_answer' => 'b',
                    'explanation' => 'The first law of thermodynamics is based on the principle of conservation of energy'
                )
            );
            
            foreach ($physics_questions as $question) {
                $wpdb->insert($wpdb->prefix . 'neetjee_questions', $question);
            }
        }
    }
}