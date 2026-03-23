<?php
global $wpdb;
$user_id = get_current_user_id();

// Get user statistics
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

$best_score = $wpdb->get_var($wpdb->prepare(
    "SELECT MAX(score_percentage) FROM {$wpdb->prefix}neetjee_tests 
    WHERE user_id = %d AND status = 'completed'",
    $user_id
));

$total_questions_answered = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_results r
    JOIN {$wpdb->prefix}neetjee_tests t ON r.test_id = t.id
    WHERE t.user_id = %d",
    $user_id
));

$recent_tests = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}neetjee_tests 
    WHERE user_id = %d AND status = 'completed' 
    ORDER BY end_time DESC LIMIT 5",
    $user_id
));

$weak_subjects = $wpdb->get_results($wpdb->prepare(
    "SELECT subject, AVG(score_percentage) as avg_score
    FROM {$wpdb->prefix}neetjee_tests 
    WHERE user_id = %d AND status = 'completed' AND subject IS NOT NULL
    GROUP BY subject
    HAVING avg_score < 60
    ORDER BY avg_score ASC",
    $user_id
));
?>

<div class="neetjee-dashboard">
    <div class="dashboard-header">
        <h1>Welcome back, <?php echo esc_html(wp_get_current_user()->display_name); ?>!</h1>
        <p>Continue your preparation journey with personalized practice tests and study materials.</p>
    </div>
    
    <div class="dashboard-stats">
        <div class="stat-card">
            <h3>Tests Completed</h3>
            <div class="stat-value"><?php echo $tests_completed; ?></div>
            <div class="stat-change">
                <?php if ($tests_completed > 0): ?>
                    Keep going! You're making progress.
                <?php else: ?>
                    Take your first test today!
                <?php endif; ?>
            </div>
        </div>
        
        <div class="stat-card">
            <h3>Average Score</h3>
            <div class="stat-value"><?php echo $avg_score ? round($avg_score, 1) : 0; ?>%</div>
            <div class="stat-change <?php echo $avg_score >= 70 ? 'positive' : ($avg_score >= 50 ? 'neutral' : 'negative'); ?>">
                <?php
                if ($avg_score >= 70) echo "Excellent performance! 🎉";
                elseif ($avg_score >= 50) echo "Good progress! Keep improving.";
                else echo "Need improvement. Practice more! 💪";
                ?>
            </div>
        </div>
        
        <div class="stat-card">
            <h3>Best Score</h3>
            <div class="stat-value"><?php echo $best_score ? round($best_score, 1) : 0; ?>%</div>
            <div class="stat-change">Your personal best!</div>
        </div>
        
        <div class="stat-card">
            <h3>Questions Answered</h3>
            <div class="stat-value"><?php echo number_format($total_questions_answered); ?></div>
            <div class="stat-change">Total practice questions</div>
        </div>
    </div>
    
    <?php if ($weak_subjects): ?>
    <div class="weak-subjects-alert">
        <h3>⚠️ Subjects Needing Attention</h3>
        <div class="subject-list">
            <?php foreach ($weak_subjects as $subject): ?>
                <div class="subject-item">
                    <strong><?php echo esc_html($subject->subject); ?></strong>
                    <div class="score-bar">
                        <div class="score-fill" style="width: <?php echo $subject->avg_score; ?>%"></div>
                    </div>
                    <span class="score-text"><?php echo round($subject->avg_score, 1); ?>%</span>
                    <a href="/practice-test?subject=<?php echo urlencode($subject->subject); ?>" class="practice-link">
                        Practice Now →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="/practice-test" class="action-btn primary">Start Practice Test</a>
            <a href="/study-material" class="action-btn secondary">Browse Study Material</a>
            <a href="/test-history" class="action-btn secondary">View Test History</a>
        </div>
    </div>
    
    <div class="recent-tests">
        <h2>Recent Tests</h2>
        <?php if ($recent_tests): ?>
            <table class="neetjee-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Exam Type</th>
                        <th>Subject</th>
                        <th>Score</th>
                        <th>Time Taken</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_tests as $test): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($test->end_time)); ?></td>
                            <td><?php echo strtoupper($test->exam_type); ?></td>
                            <td><?php echo $test->subject ?: 'All Subjects'; ?></td>
                            <td class="<?php echo $test->score_percentage >= 70 ? 'score-high' : ($test->score_percentage >= 50 ? 'score-medium' : 'score-low'); ?>">
                                <?php echo round($test->score_percentage, 1); ?>%
                            </td>
                            <td><?php echo floor($test->time_taken / 60); ?> min <?php echo $test->time_taken % 60; ?> sec</td>
                            <td>
                                <button class="view-results-btn" data-test-id="<?php echo $test->id; ?>">
                                    View Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No tests taken yet. <a href="/practice-test">Start your first test now!</a></p>
        <?php endif; ?>
    </div>
    
    <div class="performance-chart">
        <h2>Performance Trend</h2>
        <canvas id="performanceChart" width="800" height="400"></canvas>
    </div>
</div>