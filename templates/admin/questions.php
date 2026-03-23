<?php
global $wpdb;

// Handle form submissions
if (isset($_POST['action']) && $_POST['action'] == 'add_question') {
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
    echo '<div class="notice notice-success"><p>Question added successfully!</p></div>';
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $wpdb->delete($wpdb->prefix . 'neetjee_questions', array('id' => $id));
    echo '<div class="notice notice-success"><p>Question deleted successfully!</p></div>';
}

$questions = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}neetjee_questions ORDER BY id DESC");
?>

<div class="neetjee-admin-wrapper">
    <div class="neetjee-admin-header">
        <h1>Question Bank Management</h1>
        <p>Add, edit, or remove questions for practice tests.</p>
    </div>

    <!-- Add Question Form -->
    <div class="neetjee-form">
        <h3>Add New Question</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_question">
            
            <div class="neetjee-form-group">
                <label>Exam Type *</label>
                <select name="exam_type" required>
                    <option value="neet">NEET</option>
                    <option value="jee">JEE</option>
                    <option value="both">Both</option>
                </select>
            </div>
            
            <div class="neetjee-form-group">
                <label>Subject *</label>
                <select name="subject" required>
                    <option value="Physics">Physics</option>
                    <option value="Chemistry">Chemistry</option>
                    <option value="Mathematics">Mathematics</option>
                    <option value="Biology">Biology</option>
                </select>
            </div>
            
            <div class="neetjee-form-group">
                <label>Topic</label>
                <input type="text" name="topic" placeholder="e.g., Mechanics, Organic Chemistry">
            </div>
            
            <div class="neetjee-form-group">
                <label>Question *</label>
                <textarea name="question" rows="4" required placeholder="Enter the question text here..."></textarea>
            </div>
            
            <div class="neetjee-form-group">
                <label>Option A *</label>
                <input type="text" name="option_a" required>
            </div>
            
            <div class="neetjee-form-group">
                <label>Option B *</label>
                <input type="text" name="option_b" required>
            </div>
            
            <div class="neetjee-form-group">
                <label>Option C *</label>
                <input type="text" name="option_c" required>
            </div>
            
            <div class="neetjee-form-group">
                <label>Option D *</label>
                <input type="text" name="option_d" required>
            </div>
            
            <div class="neetjee-form-group">
                <label>Correct Answer *</label>
                <select name="correct_answer" required>
                    <option value="a">Option A</option>
                    <option value="b">Option B</option>
                    <option value="c">Option C</option>
                    <option value="d">Option D</option>
                </select>
            </div>
            
            <div class="neetjee-form-group">
                <label>Explanation</label>
                <textarea name="explanation" rows="3" placeholder="Provide explanation for the correct answer..."></textarea>
            </div>
            
            <div class="neetjee-form-group">
                <label>Difficulty Level</label>
                <select name="difficulty_level">
                    <option value="1">Easy</option>
                    <option value="2">Medium</option>
                    <option value="3">Hard</option>
                </select>
            </div>
            
            <button type="submit" class="neetjee-button">Add Question</button>
        </form>
    </div>

    <!-- Questions List -->
    <div class="neetjee-questions-list">
        <h3>Existing Questions (<?php echo count($questions); ?> total)</h3>
        
        <input type="text" id="search-questions" placeholder="Search questions..." style="margin-bottom: 15px; padding: 8px; width: 300px;">
        
        <table class="neetjee-table" id="questions-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Exam</th>
                    <th>Subject</th>
                    <th>Question</th>
                    <th>Difficulty</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $question): ?>
                <tr>
                    <td><?php echo $question->id; ?></td>
                    <td><?php echo strtoupper($question->exam_type); ?></td>
                    <td><?php echo esc_html($question->subject); ?></td>
                    <td><?php echo wp_trim_words($question->question, 10); ?></td>
                    <td>
                        <?php
                        $difficulty_colors = ['1' => '#4caf50', '2' => '#ff9800', '3' => '#f44336'];
                        $difficulty_text = ['1' => 'Easy', '2' => 'Medium', '3' => 'Hard'];
                        ?>
                        <span style="color: <?php echo $difficulty_colors[$question->difficulty_level]; ?>; font-weight: bold;">
                            <?php echo $difficulty_text[$question->difficulty_level]; ?>
                        </span>
                    </td>
                    <td>
                        <a href="?page=neetjee-questions&edit=<?php echo $question->id; ?>" class="neetjee-button-small">Edit</a>
                        <a href="?page=neetjee-questions&delete=<?php echo $question->id; ?>" class="neetjee-button-small neetjee-button-danger" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#search-questions').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#questions-table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
});
</script>