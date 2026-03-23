<?php
class NEETJEE_Ajax_Handler {
    
    public function __construct() {
        add_action('wp_ajax_neetjee_start_test', array($this, 'start_test'));
        add_action('wp_ajax_neetjee_submit_answer', array($this, 'submit_answer'));
        add_action('wp_ajax_neetjee_complete_test', array($this, 'complete_test'));
        add_action('wp_ajax_neetjee_get_results', array($this, 'get_results'));
        add_action('wp_ajax_neetjee_get_analytics', array($this, 'get_analytics'));
    }
    
    public function start_test() {
        check_ajax_referer('neetjee_frontend_nonce', 'nonce');
        
        global $wpdb;
        
        $user_id = get_current_user_id();
        $exam_type = sanitize_text_field($_POST['exam_type']);
        $subject = sanitize_text_field($_POST['subject']);
        
        // Get questions
        $questions = $wpdb->get_results($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}neetjee_questions 
            WHERE exam_type = %s 
            " . ($subject !== 'all' ? "AND subject = %s" : "") . "
            ORDER BY RAND() LIMIT %d",
            $exam_type,
            $subject !== 'all' ? $subject : null,
            get_option('neetjee_questions_per_test', 50)
        ));
        
        $question_ids = array_column($questions, 'id');
        
        // Create test record
        $test_data = array(
            'user_id' => $user_id,
            'exam_type' => $exam_type,
            'subject' => $subject !== 'all' ? $subject : null,
            'questions' => json_encode($question_ids),
            'total_questions' => count($question_ids),
            'start_time' => current_time('mysql'),
            'status' => 'in_progress'
        );
        
        $wpdb->insert($wpdb->prefix . 'neetjee_tests', $test_data);
        $test_id = $wpdb->insert_id;
        
        // Get first question
        $first_question = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}neetjee_questions WHERE id = %d",
            $question_ids[0]
        ));
        
        wp_send_json_success(array(
            'test_id' => $test_id,
            'question' => $first_question,
            'total_questions' => count($question_ids),
            'question_number' => 1
        ));
    }
    
    public function submit_answer() {
        check_ajax_referer('neetjee_frontend_nonce', 'nonce');
        
        global $wpdb;
        
        $user_id = get_current_user_id();
        $test_id = intval($_POST['test_id']);
        $question_id = intval($_POST['question_id']);
        $selected_answer = sanitize_text_field($_POST['selected_answer']);
        $time_spent = intval($_POST['time_spent']);
        
        // Get question details
        $question = $wpdb->get_row($wpdb->prepare(
            "SELECT correct_answer FROM {$wpdb->prefix}neetjee_questions WHERE id = %d",
            $question_id
        ));
        
        $is_correct = ($selected_answer === $question->correct_answer) ? 1 : 0;
        
        // Save answer
        $result_data = array(
            'test_id' => $test_id,
            'user_id' => $user_id,
            'question_id' => $question_id,
            'selected_answer' => $selected_answer,
            'is_correct' => $is_correct,
            'time_spent' => $time_spent
        );
        
        $wpdb->insert($wpdb->prefix . 'neetjee_results', $result_data);
        
        // Update test statistics
        $test = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}neetjee_tests WHERE id = %d",
            $test_id
        ));
        
        $questions_answered = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_results WHERE test_id = %d",
            $test_id
        ));
        
        $correct_answers = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_results WHERE test_id = %d AND is_correct = 1",
            $test_id
        ));
        
        $update_data = array(
            'answered_questions' => $questions_answered,
            'correct_answers' => $correct_answers,
            'wrong_answers' => $questions_answered - $correct_answers
        );
        
        $wpdb->update($wpdb->prefix . 'neetjee_tests', $update_data, array('id' => $test_id));
        
        // Get next question
        $questions = json_decode($test->questions);
        $current_index = array_search($question_id, $questions);
        $next_index = $current_index + 1;
        
        if ($next_index < count($questions)) {
            $next_question = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}neetjee_questions WHERE id = %d",
                $questions[$next_index]
            ));
            
            wp_send_json_success(array(
                'completed' => false,
                'next_question' => $next_question,
                'question_number' => $next_index + 1,
                'total_questions' => count($questions),
                'is_correct' => $is_correct,
                'explanation' => $question->explanation
            ));
        } else {
            // Test completed
            wp_send_json_success(array(
                'completed' => true,
                'test_id' => $test_id,
                'is_correct' => $is_correct,
                'explanation' => $question->explanation
            ));
        }
    }
    
    public function complete_test() {
        check_ajax_referer('neetjee_frontend_nonce', 'nonce');
        
        global $wpdb;
        
        $test_id = intval($_POST['test_id']);
        $time_taken = intval($_POST['time_taken']);
        
        $test = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}neetjee_tests WHERE id = %d",
            $test_id
        ));
        
        $score_percentage = ($test->correct_answers / $test->total_questions) * 100;
        
        $update_data = array(
            'end_time' => current_time('mysql'),
            'time_taken' => $time_taken,
            'score_percentage' => $score_percentage,
            'status' => 'completed'
        );
        
        $wpdb->update($wpdb->prefix . 'neetjee_tests', $update_data, array('id' => $test_id));
        
        wp_send_json_success(array(
            'test_id' => $test_id,
            'score' => $score_percentage,
            'correct' => $test->correct_answers,
            'wrong' => $test->wrong_answers,
            'total' => $test->total_questions,
            'time_taken' => $time_taken
        ));
    }
    
    public function get_results() {
        check_ajax_referer('neetjee_frontend_nonce', 'nonce');
        
        global $wpdb;
        
        $test_id = intval($_POST['test_id']);
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT r.*, q.question, q.option_a, q.option_b, q.option_c, q.option_d, 
             q.correct_answer, q.explanation 
            FROM {$wpdb->prefix}neetjee_results r
            JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
            WHERE r.test_id = %d",
            $test_id
        ));
        
        wp_send_json_success($results);
    }
    
    public function get_analytics() {
        check_ajax_referer('neetjee_frontend_nonce', 'nonce');
        
        global $wpdb;
        
        $user_id = get_current_user_id();
        
        // Get user performance analytics
        $tests_completed = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_tests 
            WHERE user_id = %d AND status = 'completed'",
            $user_id
        ));
        
        $avg_score = $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(score_percentage) FROM {$wpdb->prefix}neetjee_tests 
            WHERE user_id = %d AND status = 'completed'",
            $user_id
        ));
        
        $subject_performance = $wpdb->get_results($wpdb->prepare(
            "SELECT subject, AVG(score_percentage) as avg_score, COUNT(*) as tests_count
            FROM {$wpdb->prefix}neetjee_tests 
            WHERE user_id = %d AND status = 'completed' AND subject IS NOT NULL
            GROUP BY subject",
            $user_id
        ));
        
        wp_send_json_success(array(
            'tests_completed' => $tests_completed,
            'avg_score' => round($avg_score, 2),
            'subject_performance' => $subject_performance
        ));
    }
}