<?php
global $wpdb;

// Get statistics
$total_questions = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_questions");
$total_tests = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_tests");
$total_study_materials = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_study_material");
$total_users = $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}neetjee_tests");
$avg_score = $wpdb->get_var("SELECT AVG(score_percentage) FROM {$wpdb->prefix}neetjee_tests WHERE status = 'completed'");
$tests_today = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_tests WHERE DATE(start_time) = CURDATE()");

// Get recent activity
$recent_tests = $wpdb->get_results("
    SELECT t.*, u.display_name 
    FROM {$wpdb->prefix}neetjee_tests t
    LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
    WHERE t.status = 'completed'
    ORDER BY t.end_time DESC 
    LIMIT 10
");

// Get top performers
$top_performers = $wpdb->get_results("
    SELECT user_id, AVG(score_percentage) as avg_score, COUNT(*) as tests_count
    FROM {$wpdb->prefix}neetjee_tests
    WHERE status = 'completed'
    GROUP BY user_id
    ORDER BY avg_score DESC
    LIMIT 5
");

// Get subject-wise statistics
$subject_stats = $wpdb->get_results("
    SELECT subject, COUNT(*) as count, AVG(score_percentage) as avg_score
    FROM {$wpdb->prefix}neetjee_tests
    WHERE status = 'completed' AND subject IS NOT NULL
    GROUP BY subject
");

// Get weekly activity
$weekly_activity = $wpdb->get_results("
    SELECT DATE(start_time) as date, COUNT(*) as tests_count
    FROM {$wpdb->prefix}neetjee_tests
    WHERE start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(start_time)
    ORDER BY date ASC
");
?>

<div class="neetjee-admin-wrapper">
    <div class="neetjee-admin-header">
        <h1>NEET/JEE Exam Prep Dashboard</h1>
        <p>Welcome to your exam preparation management system. Monitor performance, manage questions, and track student progress.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="neetjee-stats-grid">
        <div class="neetjee-stat-card">
            <h3>Total Questions</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_questions); ?></div>
            <div class="neetjee-stat-change">In database</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Total Tests Taken</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_tests); ?></div>
            <div class="neetjee-stat-change"><?php echo $tests_today; ?> today</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Active Students</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_users); ?></div>
            <div class="neetjee-stat-change">Registered users</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Average Score</h3>
            <div class="neetjee-stat-value"><?php echo $avg_score ? round($avg_score, 1) : 0; ?>%</div>
            <div class="neetjee-stat-change">Across all tests</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Study Materials</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_study_materials); ?></div>
            <div class="neetjee-stat-change">Resources available</div>
        </div>
    </div>

    <!-- Performance Chart -->
    <div class="neetjee-chart-container">
        <h3>Weekly Activity</h3>
        <canvas id="weeklyActivityChart" height="300"></canvas>
    </div>

    <!-- Subject Performance -->
    <?php if ($subject_stats): ?>
    <div class="neetjee-chart-container">
        <h3>Subject-wise Performance</h3>
        <canvas id="subjectPerformanceChart" height="300"></canvas>
    </div>
    <?php endif; ?>

    <div class="neetjee-admin-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
        <!-- Recent Tests -->
        <div class="neetjee-recent-tests">
            <h3>Recent Tests</h3>
            <?php if ($recent_tests): ?>
                <table class="neetjee-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Exam</th>
                            <th>Score</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_tests as $test): ?>
                        <tr>
                            <td><?php echo esc_html($test->display_name ?: 'User #' . $test->user_id); ?></td>
                            <td><?php echo strtoupper($test->exam_type) . ($test->subject ? ' - ' . $test->subject : ''); ?></td>
                            <td>
                                <span style="color: <?php echo $test->score_percentage >= 70 ? '#4caf50' : ($test->score_percentage >= 50 ? '#ff9800' : '#f44336'); ?>">
                                    <?php echo round($test->score_percentage, 1); ?>%
                                </span>
                            </td>
                            <td><?php echo date('M d, H:i', strtotime($test->end_time)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No tests taken yet.</p>
            <?php endif; ?>
        </div>

        <!-- Top Performers -->
        <div class="neetjee-top-performers">
            <h3>Top Performers</h3>
            <?php if ($top_performers): ?>
                <table class="neetjee-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student ID</th>
                            <th>Avg Score</th>
                            <th>Tests</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_performers as $index => $performer): ?>
                        <tr>
                            <td>#<?php echo $index + 1; ?></td>
                            <td>User #<?php echo $performer->user_id; ?></td>
                            <td style="color: #4caf50; font-weight: bold;"><?php echo round($performer->avg_score, 1); ?>%</td>
                            <td><?php echo $performer->tests_count; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No data available yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="neetjee-quick-actions" style="background: white; padding: 20px; border-radius: 12px; margin-top: 20px;">
        <h3>Quick Actions</h3>
        <div style="display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap;">
            <a href="?page=neetjee-questions&action=add" class="neetjee-button">+ Add New Question</a>
            <a href="?page=neetjee-study-material&action=add" class="neetjee-button">📚 Add Study Material</a>
            <a href="?page=neetjee-analytics" class="neetjee-button neetjee-button-secondary">📊 View Detailed Analytics</a>
            <a href="?page=neetjee-settings" class="neetjee-button neetjee-button-secondary">⚙️ Settings</a>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Weekly Activity Chart
    <?php if ($weekly_activity): ?>
    const weeklyCtx = document.getElementById('weeklyActivityChart').getContext('2d');
    new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return date('D', strtotime($item->date)); }, $weekly_activity)) . '"'; ?>],
            datasets: [{
                label: 'Tests Taken',
                data: [<?php echo implode(',', array_map(function($item) { return $item->tests_count; }, $weekly_activity)); ?>],
                borderColor: 'rgba(67, 97, 238, 1)',
                backgroundColor: 'rgba(67, 97, 238, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Subject Performance Chart
    <?php if ($subject_stats): ?>
    const subjectCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
    new Chart(subjectCtx, {
        type: 'bar',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return $item->subject; }, $subject_stats)) . '"'; ?>],
            datasets: [{
                label: 'Average Score (%)',
                data: [<?php echo implode(',', array_map(function($item) { return round($item->avg_score, 1); }, $subject_stats)); ?>],
                backgroundColor: 'rgba(67, 97, 238, 0.6)',
                borderColor: 'rgba(67, 97, 238, 1)',
                borderWidth: 1
            }, {
                label: 'Tests Taken',
                data: [<?php echo implode(',', array_map(function($item) { return $item->count; }, $subject_stats)); ?>],
                backgroundColor: 'rgba(76, 175, 80, 0.6)',
                borderColor: 'rgba(76, 175, 80, 1)',
                borderWidth: 1,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Score (%)'
                    }
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Tests'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<style>
.neetjee-admin-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.neetjee-recent-tests,
.neetjee-top-performers {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.neetjee-recent-tests h3,
.neetjee-top-performers h3,
.neetjee-quick-actions h3,
.neetjee-chart-container h3 {
    margin-top: 0;
    margin-bottom: 15px;
    font-size: 18px;
    color: #333;
}

@media (max-width: 768px) {
    .neetjee-admin-grid {
        grid-template-columns: 1fr;
    }
}
</style>