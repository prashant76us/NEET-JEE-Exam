<?php
global $wpdb;

// Get comprehensive analytics
$total_users = $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}neetjee_tests");
$total_tests = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}neetjee_tests WHERE status = 'completed'");
$avg_score_overall = $wpdb->get_var("SELECT AVG(score_percentage) FROM {$wpdb->prefix}neetjee_tests WHERE status = 'completed'");
$passing_rate = $wpdb->get_var("SELECT (COUNT(CASE WHEN score_percentage >= 60 THEN 1 END) * 100.0 / COUNT(*)) FROM {$wpdb->prefix}neetjee_tests WHERE status = 'completed'");

// Get monthly statistics for the last 12 months
$monthly_stats = $wpdb->get_results("
    SELECT 
        DATE_FORMAT(start_time, '%Y-%m') as month,
        COUNT(*) as tests_count,
        AVG(score_percentage) as avg_score,
        COUNT(DISTINCT user_id) as active_users
    FROM {$wpdb->prefix}neetjee_tests
    WHERE status = 'completed' AND start_time >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(start_time, '%Y-%m')
    ORDER BY month ASC
");

// Get exam type distribution
$exam_distribution = $wpdb->get_results("
    SELECT exam_type, COUNT(*) as count, AVG(score_percentage) as avg_score
    FROM {$wpdb->prefix}neetjee_tests
    WHERE status = 'completed'
    GROUP BY exam_type
");

// Get difficulty-wise performance
$difficulty_performance = $wpdb->get_results("
    SELECT q.difficulty_level, 
           AVG(r.is_correct) * 100 as accuracy
    FROM {$wpdb->prefix}neetjee_results r
    JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
    GROUP BY q.difficulty_level
    ORDER BY q.difficulty_level
");

// Get top performing topics
$top_topics = $wpdb->get_results("
    SELECT q.topic, 
           COUNT(*) as attempts,
           AVG(r.is_correct) * 100 as accuracy
    FROM {$wpdb->prefix}neetjee_results r
    JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
    WHERE q.topic IS NOT NULL AND q.topic != ''
    GROUP BY q.topic
    HAVING attempts >= 10
    ORDER BY accuracy DESC
    LIMIT 10
");

// Get weak areas (topics with low accuracy)
$weak_areas = $wpdb->get_results("
    SELECT q.topic, 
           COUNT(*) as attempts,
           AVG(r.is_correct) * 100 as accuracy
    FROM {$wpdb->prefix}neetjee_results r
    JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
    WHERE q.topic IS NOT NULL AND q.topic != ''
    GROUP BY q.topic
    HAVING attempts >= 10 AND accuracy < 50
    ORDER BY accuracy ASC
    LIMIT 10
");
?>

<div class="neetjee-admin-wrapper">
    <div class="neetjee-admin-header">
        <h1>Advanced Analytics</h1>
        <p>Comprehensive insights into student performance and test statistics.</p>
    </div>

    <!-- Key Metrics -->
    <div class="neetjee-stats-grid">
        <div class="neetjee-stat-card">
            <h3>Total Students</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_users); ?></div>
            <div class="neetjee-stat-change">Active learners</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Tests Completed</h3>
            <div class="neetjee-stat-value"><?php echo number_format($total_tests); ?></div>
            <div class="neetjee-stat-change">Total attempts</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Average Score</h3>
            <div class="neetjee-stat-value"><?php echo round($avg_score_overall, 1); ?>%</div>
            <div class="neetjee-stat-change">Across all tests</div>
        </div>
        
        <div class="neetjee-stat-card">
            <h3>Passing Rate</h3>
            <div class="neetjee-stat-value"><?php echo round($passing_rate, 1); ?>%</div>
            <div class="neetjee-stat-change">Score ≥ 60%</div>
        </div>
    </div>

    <!-- Monthly Trends -->
    <div class="neetjee-chart-container">
        <h3>Monthly Performance Trends (Last 12 Months)</h3>
        <canvas id="monthlyTrendsChart" height="300"></canvas>
    </div>

    <!-- Exam Type Distribution -->
    <div class="neetjee-chart-container">
        <h3>Exam Type Distribution</h3>
        <canvas id="examDistributionChart" height="300"></canvas>
    </div>

    <div class="neetjee-admin-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Difficulty Performance -->
        <div class="neetjee-chart-container">
            <h3>Performance by Difficulty Level</h3>
            <canvas id="difficultyChart" height="250"></canvas>
        </div>

        <!-- Top Performing Topics -->
        <div class="neetjee-chart-container">
            <h3>Top Performing Topics</h3>
            <canvas id="topTopicsChart" height="250"></canvas>
        </div>
    </div>

    <!-- Weak Areas -->
    <?php if ($weak_areas): ?>
    <div class="neetjee-chart-container">
        <h3>Areas Needing Improvement</h3>
        <canvas id="weakAreasChart" height="300"></canvas>
        <p style="margin-top: 10px; color: #f44336;">⚠️ These topics need additional focus and practice materials.</p>
    </div>
    <?php endif; ?>

    <!-- Detailed Stats Table -->
    <div class="neetjee-chart-container">
        <h3>Detailed Subject-wise Analysis</h3>
        <?php
        $subject_analysis = $wpdb->get_results("
            SELECT 
                q.subject,
                COUNT(DISTINCT r.user_id) as students,
                COUNT(r.id) as attempts,
                AVG(r.is_correct) * 100 as accuracy,
                AVG(r.time_spent) as avg_time_spent
            FROM {$wpdb->prefix}neetjee_results r
            JOIN {$wpdb->prefix}neetjee_questions q ON r.question_id = q.id
            GROUP BY q.subject
        ");
        ?>
        <table class="neetjee-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Students</th>
                    <th>Total Attempts</th>
                    <th>Accuracy</th>
                    <th>Avg Time per Question</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subject_analysis as $subject): ?>
                <tr>
                    <td><strong><?php echo esc_html($subject->subject); ?></strong></td>
                    <td><?php echo $subject->students; ?></td>
                    <td><?php echo number_format($subject->attempts); ?></td>
                    <td>
                        <span style="color: <?php echo $subject->accuracy >= 70 ? '#4caf50' : ($subject->accuracy >= 50 ? '#ff9800' : '#f44336'); ?>">
                            <?php echo round($subject->accuracy, 1); ?>%
                        </span>
                    </td>
                    <td><?php echo round($subject->avg_time_spent); ?> seconds</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Monthly Trends Chart
    <?php if ($monthly_stats): ?>
    const monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return date('M Y', strtotime($item->month . '-01')); }, $monthly_stats)) . '"'; ?>],
            datasets: [
                {
                    label: 'Average Score (%)',
                    data: [<?php echo implode(',', array_map(function($item) { return round($item->avg_score, 1); }, $monthly_stats)); ?>],
                    borderColor: 'rgba(67, 97, 238, 1)',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Tests Taken',
                    data: [<?php echo implode(',', array_map(function($item) { return $item->tests_count; }, $monthly_stats)); ?>],
                    borderColor: 'rgba(76, 175, 80, 1)',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }
            ]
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

    // Exam Distribution Chart
    <?php if ($exam_distribution): ?>
    const examCtx = document.getElementById('examDistributionChart').getContext('2d');
    new Chart(examCtx, {
        type: 'bar',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return strtoupper($item->exam_type); }, $exam_distribution)) . '"'; ?>],
            datasets: [
                {
                    label: 'Tests Taken',
                    data: [<?php echo implode(',', array_map(function($item) { return $item->count; }, $exam_distribution)); ?>],
                    backgroundColor: 'rgba(67, 97, 238, 0.6)',
                    borderColor: 'rgba(67, 97, 238, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Average Score (%)',
                    data: [<?php echo implode(',', array_map(function($item) { return round($item->avg_score, 1); }, $exam_distribution)); ?>],
                    backgroundColor: 'rgba(76, 175, 80, 0.6)',
                    borderColor: 'rgba(76, 175, 80, 1)',
                    borderWidth: 1,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Tests'
                    }
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Score (%)'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Difficulty Chart
    <?php if ($difficulty_performance): ?>
    const difficultyCtx = document.getElementById('difficultyChart').getContext('2d');
    new Chart(difficultyCtx, {
        type: 'bar',
        data: {
            labels: [<?php echo '"Easy","Medium","Hard"'; ?>],
            datasets: [{
                label: 'Accuracy (%)',
                data: [
                    <?php 
                    $difficulty_data = [0, 0, 0];
                    foreach ($difficulty_performance as $diff) {
                        $difficulty_data[$diff->difficulty_level - 1] = round($diff->accuracy, 1);
                    }
                    echo implode(',', $difficulty_data);
                    ?>
                ],
                backgroundColor: [
                    'rgba(76, 175, 80, 0.6)',
                    'rgba(255, 152, 0, 0.6)',
                    'rgba(244, 67, 54, 0.6)'
                ],
                borderColor: [
                    'rgba(76, 175, 80, 1)',
                    'rgba(255, 152, 0, 1)',
                    'rgba(244, 67, 54, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Accuracy (%)'
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Top Topics Chart
    <?php if ($top_topics): ?>
    const topicsCtx = document.getElementById('topTopicsChart').getContext('2d');
    new Chart(topicsCtx, {
        type: 'horizontalBar',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return addslashes($item->topic); }, $top_topics)) . '"'; ?>],
            datasets: [{
                label: 'Accuracy (%)',
                data: [<?php echo implode(',', array_map(function($item) { return round($item->accuracy, 1); }, $top_topics)); ?>],
                backgroundColor: 'rgba(76, 175, 80, 0.6)',
                borderColor: 'rgba(76, 175, 80, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Accuracy (%)'
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Weak Areas Chart
    <?php if ($weak_areas): ?>
    const weakCtx = document.getElementById('weakAreasChart').getContext('2d');
    new Chart(weakCtx, {
        type: 'horizontalBar',
        data: {
            labels: [<?php echo '"' . implode('","', array_map(function($item) { return addslashes($item->topic); }, $weak_areas)) . '"'; ?>],
            datasets: [{
                label: 'Accuracy (%) - Needs Improvement',
                data: [<?php echo implode(',', array_map(function($item) { return round($item->accuracy, 1); }, $weak_areas)); ?>],
                backgroundColor: 'rgba(244, 67, 54, 0.6)',
                borderColor: 'rgba(244, 67, 54, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Accuracy (%)'
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>