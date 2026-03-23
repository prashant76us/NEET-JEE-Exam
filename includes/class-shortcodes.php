<?php
class NEETJEE_Shortcodes {
    
    public function __construct() {
        add_shortcode('neetjee_login', array($this, 'login_shortcode'));
        add_shortcode('neetjee_register', array($this, 'register_shortcode'));
        add_shortcode('neetjee_test_list', array($this, 'test_list_shortcode'));
        add_shortcode('neetjee_performance_chart', array($this, 'performance_chart_shortcode'));
    }
    
    public function login_shortcode() {
        if (is_user_logged_in()) {
            return '<p>You are already logged in. <a href="' . wp_logout_url(home_url()) . '">Logout</a></p>';
        }
        
        ob_start();
        ?>
        <div class="neetjee-login-container">
            <h2>Login to Your Account</h2>
            <form id="neetjee-login-form" method="post">
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="neetjee-btn">Login</button>
                </div>
                <div class="form-group">
                    <a href="<?php echo wp_lostpassword_url(); ?>">Forgot Password?</a>
                </div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function register_shortcode() {
        if (is_user_logged_in()) {
            return '<p>You are already registered and logged in.</p>';
        }
        
        ob_start();
        ?>
        <div class="neetjee-register-container">
            <h2>Create New Account</h2>
            <form id="neetjee-register-form" method="post">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="form-group">
                    <label for="exam_type">Exam Type</label>
                    <select id="exam_type" name="exam_type">
                        <option value="both">Both NEET & JEE</option>
                        <option value="neet">NEET Only</option>
                        <option value="jee">JEE Only</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="neetjee-btn">Register</button>
                </div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function test_list_shortcode() {
        if (!is_user_logged_in()) {
            return '<p>Please login to view available tests.</p>';
        }
        
        global $wpdb;
        
        $user_id = get_current_user_id();
        $user_tests = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}neetjee_tests 
            WHERE user_id = %d 
            ORDER BY start_time DESC 
            LIMIT 10",
            $user_id
        ));
        
        ob_start();
        ?>
        <div class="neetjee-test-list">
            <h2>Your Test History</h2>
            <?php if ($user_tests): ?>
                <table class="neetjee-test-table">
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
                        <?php foreach ($user_tests as $test): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($test->start_time)); ?></td>
                                <td><?php echo strtoupper($test->exam_type); ?></td>
                                <td><?php echo $test->subject ?: 'All Subjects'; ?></td>
                                <td class="<?php echo $test->score_percentage >= 60 ? 'score-high' : 'score-low'; ?>">
                                    <?php echo round($test->score_percentage, 1); ?>%
                                </td>
                                <td><?php echo floor($test->time_taken / 60); ?> min <?php echo $test->time_taken % 60; ?> sec</td>
                                <td>
                                    <button class="view-results" data-test-id="<?php echo $test->id; ?>">
                                        View Results
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>You haven't taken any tests yet. <a href="<?php echo site_url('/practice-test'); ?>">Take your first test!</a></p>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function performance_chart_shortcode() {
        if (!is_user_logged_in()) {
            return '<p>Please login to view your performance chart.</p>';
        }
        
        ob_start();
        ?>
        <div class="neetjee-performance-chart">
            <canvas id="performanceChart" width="400" height="200"></canvas>
        </div>
        <?php
        return ob_get_clean();
    }
}