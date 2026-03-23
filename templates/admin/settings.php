<?php
// Save settings
if (isset($_POST['save_settings'])) {
    update_option('neetjee_exam_type', sanitize_text_field($_POST['exam_type']));
    update_option('neetjee_questions_per_test', intval($_POST['questions_per_test']));
    update_option('neetjee_time_per_question', intval($_POST['time_per_question']));
    update_option('neetjee_enable_analytics', isset($_POST['enable_analytics']) ? 1 : 0);
    update_option('neetjee_enable_study_material', isset($_POST['enable_study_material']) ? 1 : 0);
    update_option('neetjee_difficulty_levels', isset($_POST['difficulty_levels']) ? 1 : 0);
    update_option('neetjee_show_explanations', isset($_POST['show_explanations']) ? 1 : 0);
    update_option('neetjee_allow_retakes', isset($_POST['allow_retakes']) ? 1 : 0);
    update_option('neetjee_email_notifications', isset($_POST['email_notifications']) ? 1 : 0);
    
    echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
}

// Get current settings
$exam_type = get_option('neetjee_exam_type', 'both');
$questions_per_test = get_option('neetjee_questions_per_test', 50);
$time_per_question = get_option('neetjee_time_per_question', 90);
$enable_analytics = get_option('neetjee_enable_analytics', 1);
$enable_study_material = get_option('neetjee_enable_study_material', 1);
$difficulty_levels = get_option('neetjee_difficulty_levels', 1);
$show_explanations = get_option('neetjee_show_explanations', 1);
$allow_retakes = get_option('neetjee_allow_retakes', 1);
$email_notifications = get_option('neetjee_email_notifications', 0);
?>

<div class="neetjee-admin-wrapper">
    <div class="neetjee-admin-header">
        <h1>Plugin Settings</h1>
        <p>Configure the NEET/JEE Exam Prep plugin according to your requirements.</p>
    </div>

    <form method="POST" action="" class="neetjee-settings-form">
        <div class="neetjee-form">
            <h3>General Settings</h3>
            
            <div class="neetjee-form-group">
                <label>Exam Type</label>
                <select name="exam_type">
                    <option value="both" <?php selected($exam_type, 'both'); ?>>Both NEET & JEE</option>
                    <option value="neet" <?php selected($exam_type, 'neet'); ?>>NEET Only</option>
                    <option value="jee" <?php selected($exam_type, 'jee'); ?>>JEE Only</option>
                </select>
                <small>Select which exams to include in the plugin.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>Questions Per Test</label>
                <input type="number" name="questions_per_test" value="<?php echo $questions_per_test; ?>" min="10" max="200">
                <small>Number of questions in each practice test.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>Time Per Question (seconds)</label>
                <input type="number" name="time_per_question" value="<?php echo $time_per_question; ?>" min="30" max="300">
                <small>Time allocated for each question in timed tests.</small>
            </div>
        </div>
        
        <div class="neetjee-form">
            <h3>Feature Toggles</h3>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="enable_analytics" <?php checked($enable_analytics, 1); ?>>
                    Enable Performance Analytics
                </label>
                <small>Track and display student performance metrics and charts.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="enable_study_material" <?php checked($enable_study_material, 1); ?>>
                    Enable Study Material Section
                </label>
                <small>Allow students to access study materials.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="difficulty_levels" <?php checked($difficulty_levels, 1); ?>>
                    Enable Difficulty Levels
                </label>
                <small>Allow students to select difficulty level for tests.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="show_explanations" <?php checked($show_explanations, 1); ?>>
                    Show Explanations After Test
                </label>
                <small>Display explanations for incorrect answers in test results.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="allow_retakes" <?php checked($allow_retakes, 1); ?>>
                    Allow Test Retakes
                </label>
                <small>Allow students to retake tests multiple times.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>
                    <input type="checkbox" name="email_notifications" <?php checked($email_notifications, 1); ?>>
                    Enable Email Notifications
                </label>
                <small>Send email notifications for test completions and achievements.</small>
            </div>
        </div>
        
        <div class="neetjee-form">
            <h3>Email Settings</h3>
            
            <div class="neetjee-form-group">
                <label>Admin Email</label>
                <input type="email" name="admin_email" value="<?php echo get_option('admin_email'); ?>">
                <small>Email address for admin notifications.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>Email Subject Prefix</label>
                <input type="text" name="email_subject_prefix" value="<?php echo get_option('neetjee_email_subject_prefix', '[NEET/JEE Prep]'); ?>">
                <small>Prefix for all email notifications.</small>
            </div>
        </div>
        
        <div class="neetjee-form">
            <h3>Advanced Settings</h3>
            
            <div class="neetjee-form-group">
                <label>Data Retention Period (days)</label>
                <input type="number" name="data_retention" value="<?php echo get_option('neetjee_data_retention', 365); ?>" min="30" max="730">
                <small>Number of days to keep test data before automatic cleanup. Set to 0 to disable cleanup.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>Maximum Test Attempts Per Day</label>
                <input type="number" name="max_attempts" value="<?php echo get_option('neetjee_max_attempts', 5); ?>" min="1" max="20">
                <small>Maximum number of tests a student can take per day.</small>
            </div>
            
            <div class="neetjee-form-group">
                <label>Cache Duration (minutes)</label>
                <input type="number" name="cache_duration" value="<?php echo get_option('neetjee_cache_duration', 30); ?>" min="5" max="1440">
                <small>How long to cache analytics data to improve performance.</small>
            </div>
        </div>
        
        <div class="neetjee-form">
            <h3>Shortcodes Reference</h3>
            <p>Use these shortcodes to display plugin features on your pages:</p>
            <table class="neetjee-table" style="margin-top: 10px;">
                <thead>
                    <tr>
                        <th>Shortcode</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[neetjee_dashboard]</code></td>
                        <td>Display user dashboard with statistics and recent tests</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_test type="practice"]</code></td>
                        <td>Display practice test interface</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_study_material]</code></td>
                        <td>Display study materials library</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_login]</code></td>
                        <td>Display login form</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_register]</code></td>
                        <td>Display registration form</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_test_list]</code></td>
                        <td>Display user's test history</td>
                    </tr>
                    <tr>
                        <td><code>[neetjee_performance_chart]</code></td>
                        <td>Display performance analytics chart</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="neetjee-form">
            <h3>Import/Export Settings</h3>
            
            <div style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="button" id="export-settings" class="neetjee-button neetjee-button-secondary">
                    📤 Export Settings
                </button>
                <button type="button" id="import-settings" class="neetjee-button neetjee-button-secondary">
                    📥 Import Settings
                </button>
                <button type="button" id="reset-settings" class="neetjee-button neetjee-button-danger" onclick="return confirm('Are you sure you want to reset all settings to default?')">
                    🔄 Reset to Default
                </button>
            </div>
            
            <input type="file" id="import-file" style="display: none;" accept=".json">
        </div>
        
        <div style="margin-top: 20px; text-align: right;">
            <button type="submit" name="save_settings" class="neetjee-button">Save All Settings</button>
        </div>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Export settings
    $('#export-settings').on('click', function() {
        const formData = {};
        $('.neetjee-settings-form :input').each(function() {
            const name = $(this).attr('name');
            if (name && name !== 'save_settings') {
                if ($(this).is(':checkbox')) {
                    formData[name] = $(this).is(':checked') ? 1 : 0;
                } else {
                    formData[name] = $(this).val();
                }
            }
        });
        
        const dataStr = JSON.stringify(formData, null, 2);
        const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
        
        const exportFileDefaultName = 'neetjee-settings.json';
        
        const linkElement = document.createElement('a');
        linkElement.setAttribute('href', dataUri);
        linkElement.setAttribute('download', exportFileDefaultName);
        linkElement.click();
    });
    
    // Import settings
    $('#import-settings').on('click', function() {
        $('#import-file').click();
    });
    
    $('#import-file').on('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const settings = JSON.parse(e.target.result);
                for (let key in settings) {
                    const input = $('[name="' + key + '"]');
                    if (input.length) {
                        if (input.is(':checkbox')) {
                            input.prop('checked', settings[key] == 1);
                        } else {
                            input.val(settings[key]);
                        }
                    }
                }
                alert('Settings imported successfully! Click "Save All Settings" to apply changes.');
            } catch (error) {
                alert('Error importing settings: Invalid file format');
            }
        };
        reader.readAsText(file);
    });
    
    // Reset settings confirmation
    $('#reset-settings').on('click', function() {
        if (confirm('This will reset all settings to default values. This action cannot be undone. Continue?')) {
            // Reset form to default values
            $('[name="exam_type"]').val('both');
            $('[name="questions_per_test"]').val('50');
            $('[name="time_per_question"]').val('90');
            $('[name="enable_analytics"]').prop('checked', true);
            $('[name="enable_study_material"]').prop('checked', true);
            $('[name="difficulty_levels"]').prop('checked', true);
            $('[name="show_explanations"]').prop('checked', true);
            $('[name="allow_retakes"]').prop('checked', true);
            $('[name="email_notifications"]').prop('checked', false);
            $('[name="admin_email"]').val('<?php echo get_option('admin_email'); ?>');
            $('[name="email_subject_prefix"]').val('[NEET/JEE Prep]');
            $('[name="data_retention"]').val('365');
            $('[name="max_attempts"]').val('5');
            $('[name="cache_duration"]').val('30');
            
            alert('Settings have been reset to default values. Click "Save All Settings" to apply changes.');
        }
    });
});
</script>