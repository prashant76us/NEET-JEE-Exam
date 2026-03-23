<?php
global $wpdb;
$test_id = isset($_GET['test_id']) ? intval($_GET['test_id']) : 0;

if (!$test_id) {
    echo '<div class="error-message">No test specified. Please select a test to view results.</div>';
    return;
}

// Get test details
$test = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}neetjee_tests 
    WHERE id = %d AND user_id = %d",
    $test_id,
    get_current_user_id()
));

if (!$test) {
    echo '<div class="error-message">Test not found or you don\'t have permission to view these results.</div>';
    return;
}

// Get detailed results with questions
$results = $wpdb->get_results($wpdb->prepare(
    "SELECT r.*, q.question, q.option_a, q.option_b, q.option_c, q.option_d, 
     q.correct_answer, q.explanation, q.subject, q.topic
    FROM {$wpdb->prefix}neetjee_results r
    JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
    WHERE r.test_id = %d
    ORDER BY r.id ASC",
    $test_id
));

// Calculate statistics
$total_questions = count($results);
$correct_answers = 0;
$incorrect_answers = 0;
$subject_wise_stats = array();
$topic_wise_stats = array();

foreach ($results as $result) {
    if ($result->is_correct) {
        $correct_answers++;
    } else {
        $incorrect_answers++;
    }
    
    // Subject-wise statistics
    if (!isset($subject_wise_stats[$result->subject])) {
        $subject_wise_stats[$result->subject] = array('correct' => 0, 'total' => 0);
    }
    $subject_wise_stats[$result->subject]['total']++;
    if ($result->is_correct) {
        $subject_wise_stats[$result->subject]['correct']++;
    }
    
    // Topic-wise statistics
    if ($result->topic) {
        if (!isset($topic_wise_stats[$result->topic])) {
            $topic_wise_stats[$result->topic] = array('correct' => 0, 'total' => 0);
        }
        $topic_wise_stats[$result->topic]['total']++;
        if ($result->is_correct) {
            $topic_wise_stats[$result->topic]['correct']++;
        }
    }
}

$score_percentage = ($correct_answers / $total_questions) * 100;
$time_taken_minutes = floor($test->time_taken / 60);
$time_taken_seconds = $test->time_taken % 60;

// Determine performance level
$performance_level = '';
$performance_message = '';
if ($score_percentage >= 85) {
    $performance_level = 'excellent';
    $performance_message = 'Outstanding! You have mastered this subject. Keep up the great work! 🎉';
} elseif ($score_percentage >= 70) {
    $performance_level = 'good';
    $performance_message = 'Good job! You have a solid understanding. Review your mistakes to aim for excellence. 👍';
} elseif ($score_percentage >= 50) {
    $performance_level = 'average';
    $performance_message = 'Not bad! You have a basic understanding. Focus on the topics where you struggled. 💪';
} elseif ($score_percentage >= 35) {
    $performance_level = 'below_average';
    $performance_message = 'You need more practice. Review the material and try again. Don\'t give up! 📚';
} else {
    $performance_level = 'poor';
    $performance_message = 'This topic needs more attention. Go through the study material and take another practice test. 🔄';
}
?>

<div class="neetjee-results-container">
    <div class="results-header">
        <h1>Test Results</h1>
        <div class="test-info">
            <div class="info-item">
                <span class="info-label">Exam Type:</span>
                <span class="info-value"><?php echo strtoupper($test->exam_type); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Subject:</span>
                <span class="info-value"><?php echo $test->subject ?: 'All Subjects'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Date:</span>
                <span class="info-value"><?php echo date('F j, Y, g:i a', strtotime($test->end_time)); ?></span>
            </div>
        </div>
    </div>
    
    <div class="score-summary">
        <div class="score-card <?php echo $performance_level; ?>">
            <div class="score-percentage">
                <?php echo round($score_percentage, 1); ?>%
            </div>
            <div class="score-label">Overall Score</div>
            <div class="performance-message">
                <?php echo $performance_message; ?>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $total_questions; ?></div>
                <div class="stat-label">Total Questions</div>
            </div>
            <div class="stat-card correct">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $correct_answers; ?></div>
                <div class="stat-label">Correct Answers</div>
            </div>
            <div class="stat-card incorrect">
                <div class="stat-icon">❌</div>
                <div class="stat-value"><?php echo $incorrect_answers; ?></div>
                <div class="stat-label">Incorrect Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏱️</div>
                <div class="stat-value"><?php echo $time_taken_minutes; ?>m <?php echo $time_taken_seconds; ?>s</div>
                <div class="stat-label">Time Taken</div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($subject_wise_stats)): ?>
    <div class="subject-performance">
        <h2>Subject-wise Performance</h2>
        <div class="subject-grid">
            <?php foreach ($subject_wise_stats as $subject => $stats): 
                $percentage = ($stats['correct'] / $stats['total']) * 100;
                $performance_class = $percentage >= 70 ? 'high' : ($percentage >= 50 ? 'medium' : 'low');
            ?>
            <div class="subject-card">
                <div class="subject-name"><?php echo esc_html($subject); ?></div>
                <div class="subject-score">
                    <span class="score-number"><?php echo round($percentage); ?>%</span>
                    <span class="score-detail">(<?php echo $stats['correct']; ?>/<?php echo $stats['total']; ?>)</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill <?php echo $performance_class; ?>" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($topic_wise_stats)): ?>
    <div class="topic-performance">
        <h2>Topic-wise Breakdown</h2>
        <div class="topic-grid">
            <?php foreach ($topic_wise_stats as $topic => $stats): 
                $percentage = ($stats['correct'] / $stats['total']) * 100;
                $performance_class = $percentage >= 70 ? 'high' : ($percentage >= 50 ? 'medium' : 'low');
            ?>
            <div class="topic-card">
                <div class="topic-name"><?php echo esc_html($topic); ?></div>
                <div class="topic-score">
                    <span class="score-number"><?php echo round($percentage); ?>%</span>
                    <span class="score-detail">(<?php echo $stats['correct']; ?>/<?php echo $stats['total']; ?>)</span>
                </div>
                <div class="progress-bar small">
                    <div class="progress-fill <?php echo $performance_class; ?>" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="question-review">
        <h2>Detailed Question Review</h2>
        <div class="review-filters">
            <button class="filter-btn active" data-filter="all">All Questions</button>
            <button class="filter-btn" data-filter="correct">Correct Only</button>
            <button class="filter-btn" data-filter="incorrect">Incorrect Only</button>
        </div>
        
        <?php foreach ($results as $index => $result): 
            $question_class = $result->is_correct ? 'correct' : 'incorrect';
        ?>
        <div class="review-item <?php echo $question_class; ?>" data-status="<?php echo $result->is_correct ? 'correct' : 'incorrect'; ?>">
            <div class="review-header">
                <div class="question-number">Question <?php echo $index + 1; ?></div>
                <div class="question-status">
                    <?php if ($result->is_correct): ?>
                        <span class="status-badge correct">✓ Correct</span>
                    <?php else: ?>
                        <span class="status-badge incorrect">✗ Incorrect</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="review-question">
                <?php echo esc_html($result->question); ?>
            </div>
            
            <div class="review-options">
                <div class="option <?php echo ($result->correct_answer == 'a') ? 'correct-answer' : ''; ?> <?php echo ($result->selected_answer == 'a') ? 'user-answer' : ''; ?>">
                    <span class="option-label">A.</span>
                    <span class="option-text"><?php echo esc_html($result->option_a); ?></span>
                    <?php if ($result->correct_answer == 'a'): ?>
                        <span class="answer-indicator correct">✓ Correct Answer</span>
                    <?php endif; ?>
                    <?php if ($result->selected_answer == 'a' && !$result->is_correct): ?>
                        <span class="answer-indicator wrong">✗ Your Answer</span>
                    <?php endif; ?>
                </div>
                
                <div class="option <?php echo ($result->correct_answer == 'b') ? 'correct-answer' : ''; ?> <?php echo ($result->selected_answer == 'b') ? 'user-answer' : ''; ?>">
                    <span class="option-label">B.</span>
                    <span class="option-text"><?php echo esc_html($result->option_b); ?></span>
                    <?php if ($result->correct_answer == 'b'): ?>
                        <span class="answer-indicator correct">✓ Correct Answer</span>
                    <?php endif; ?>
                    <?php if ($result->selected_answer == 'b' && !$result->is_correct): ?>
                        <span class="answer-indicator wrong">✗ Your Answer</span>
                    <?php endif; ?>
                </div>
                
                <div class="option <?php echo ($result->correct_answer == 'c') ? 'correct-answer' : ''; ?> <?php echo ($result->selected_answer == 'c') ? 'user-answer' : ''; ?>">
                    <span class="option-label">C.</span>
                    <span class="option-text"><?php echo esc_html($result->option_c); ?></span>
                    <?php if ($result->correct_answer == 'c'): ?>
                        <span class="answer-indicator correct">✓ Correct Answer</span>
                    <?php endif; ?>
                    <?php if ($result->selected_answer == 'c' && !$result->is_correct): ?>
                        <span class="answer-indicator wrong">✗ Your Answer</span>
                    <?php endif; ?>
                </div>
                
                <div class="option <?php echo ($result->correct_answer == 'd') ? 'correct-answer' : ''; ?> <?php echo ($result->selected_answer == 'd') ? 'user-answer' : ''; ?>">
                    <span class="option-label">D.</span>
                    <span class="option-text"><?php echo esc_html($result->option_d); ?></span>
                    <?php if ($result->correct_answer == 'd'): ?>
                        <span class="answer-indicator correct">✓ Correct Answer</span>
                    <?php endif; ?>
                    <?php if ($result->selected_answer == 'd' && !$result->is_correct): ?>
                        <span class="answer-indicator wrong">✗ Your Answer</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!$result->is_correct && $result->explanation): ?>
            <div class="explanation">
                <div class="explanation-title">📖 Explanation:</div>
                <div class="explanation-text"><?php echo esc_html($result->explanation); ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="action-buttons">
        <button class="btn-primary" onclick="window.print()">🖨️ Print Results</button>
        <button class="btn-secondary" onclick="window.location.href='/practice-test'">📝 Take Another Test</button>
        <button class="btn-secondary" onclick="window.location.href='/study-material?subject=<?php echo urlencode($test->subject); ?>'">
            📚 Review Study Material
        </button>
    </div>
</div>

<style>
/* Results Page Styles */
.neetjee-results-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
}

.results-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 30px;
}

.results-header h1 {
    margin: 0 0 15px 0;
    font-size: 32px;
}

.test-info {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.info-item {
    background: rgba(255, 255, 255, 0.2);
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 14px;
}

.info-label {
    font-weight: bold;
    margin-right: 5px;
}

.score-summary {
    margin-bottom: 40px;
}

.score-card {
    text-align: center;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 20px;
    transition: transform 0.3s ease;
}

.score-card:hover {
    transform: translateY(-5px);
}

.score-card.excellent {
    background: linear-gradient(135deg, #4caf50, #45a049);
    color: white;
}

.score-card.good {
    background: linear-gradient(135deg, #2196f3, #1976d2);
    color: white;
}

.score-card.average {
    background: linear-gradient(135deg, #ff9800, #f57c00);
    color: white;
}

.score-card.below_average {
    background: linear-gradient(135deg, #ff5722, #e64a19);
    color: white;
}

.score-card.poor {
    background: linear-gradient(135deg, #f44336, #d32f2f);
    color: white;
}

.score-percentage {
    font-size: 48px;
    font-weight: bold;
    margin-bottom: 10px;
}

.score-label {
    font-size: 18px;
    margin-bottom: 15px;
}

.performance-message {
    font-size: 14px;
    opacity: 0.9;
    max-width: 500px;
    margin: 0 auto;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-3px);
}

.stat-icon {
    font-size: 32px;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 28px;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 14px;
    color: #666;
}

.stat-card.correct .stat-value {
    color: #4caf50;
}

.stat-card.incorrect .stat-value {
    color: #f44336;
}

/* Subject and Topic Performance */
.subject-performance,
.topic-performance {
    margin-bottom: 40px;
}

.subject-performance h2,
.topic-performance h2,
.question-review h2 {
    font-size: 24px;
    margin-bottom: 20px;
    color: #333;
}

.subject-grid,
.topic-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 15px;
}

.subject-card,
.topic-card {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.subject-card:hover,
.topic-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.subject-name,
.topic-name {
    font-weight: bold;
    margin-bottom: 10px;
    color: #333;
}

.subject-score,
.topic-score {
    margin-bottom: 10px;
}

.score-number {
    font-size: 18px;
    font-weight: bold;
}

.score-detail {
    font-size: 12px;
    color: #666;
    margin-left: 5px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-bar.small {
    height: 6px;
}

.progress-fill {
    height: 100%;
    transition: width 0.3s ease;
}

.progress-fill.high {
    background: #4caf50;
}

.progress-fill.medium {
    background: #ff9800;
}

.progress-fill.low {
    background: #f44336;
}

/* Question Review */
.review-filters {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
}

.filter-btn {
    padding: 8px 16px;
    border: 2px solid #e0e0e0;
    background: white;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-btn.active {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

.review-item {
    background: white;
    border-radius: 12px;
    margin-bottom: 20px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

.review-item.correct {
    border-left: 4px solid #4caf50;
}

.review-item.incorrect {
    border-left: 4px solid #f44336;
}

.review-header {
    background: #f8f9fa;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.question-number {
    font-weight: bold;
    color: #333;
}

.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status-badge.correct {
    background: #4caf50;
    color: white;
}

.status-badge.incorrect {
    background: #f44336;
    color: white;
}

.review-question {
    padding: 20px;
    font-size: 16px;
    line-height: 1.5;
    color: #333;
    border-bottom: 1px solid #e0e0e0;
}

.review-options {
    padding: 20px;
}

.option {
    padding: 10px;
    margin-bottom: 8px;
    border-radius: 6px;
    position: relative;
}

.option.correct-answer {
    background: #e8f5e9;
    border-left: 3px solid #4caf50;
}

.option.user-answer {
    background: #ffebee;
    border-left: 3px solid #f44336;
}

.option-label {
    font-weight: bold;
    margin-right: 10px;
}

.answer-indicator {
    float: right;
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 12px;
}

.answer-indicator.correct {
    background: #4caf50;
    color: white;
}

.answer-indicator.wrong {
    background: #f44336;
    color: white;
}

.explanation {
    padding: 20px;
    background: #fff3e0;
    border-top: 1px solid #e0e0e0;
}

.explanation-title {
    font-weight: bold;
    margin-bottom: 8px;
    color: #f57c00;
}

.explanation-text {
    line-height: 1.5;
    color: #666;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 30px;
    flex-wrap: wrap;
}

.btn-primary,
.btn-secondary {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-primary:hover {
    background: #5a67d8;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #e0e0e0;
    color: #333;
}

.btn-secondary:hover {
    background: #bdbdbd;
    transform: translateY(-2px);
}

/* Responsive Design */
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .subject-grid,
    .topic-grid {
        grid-template-columns: 1fr;
    }
    
    .review-header {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
    
    .option {
        font-size: 14px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .test-info {
        flex-direction: column;
        gap: 10px;
    }
    
    .score-percentage {
        font-size: 36px;
    }
}

/* Print Styles */
@media print {
    .action-buttons,
    .review-filters,
    .filter-btn {
        display: none !important;
    }
    
    .review-item {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    
    .score-card {
        background: #f0f0f0 !important;
        color: black !important;
    }
    
    .option.correct-answer {
        background: #e0e0e0;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Filter questions
    $('.filter-btn').on('click', function() {
        const filter = $(this).data('filter');
        
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        
        if (filter === 'all') {
            $('.review-item').show();
        } else if (filter === 'correct') {
            $('.review-item').hide();
            $('.review-item.correct').show();
        } else if (filter === 'incorrect') {
            $('.review-item').hide();
            $('.review-item.incorrect').show();
        }
    });
    
    // Animate progress bars on load
    $('.progress-fill').each(function() {
        const width = $(this).css('width');
        $(this).css('width', '0');
        setTimeout(() => {
            $(this).css('width', width);
        }, 100);
    });
    
    // Add keyboard navigation
    $(document).on('keydown', function(e) {
        if (e.key === 'p' || e.key === 'P') {
            window.print();
        } else if (e.key === 't' || e.key === 'T') {
            window.location.href = '/practice-test';
        }
    });
    
    // Add tooltips
    $('.stat-card').each(function() {
        const value = $(this).find('.stat-value').text();
        $(this).attr('data-tooltip', `Value: ${value}`);
    });
});
</script>