<?php
global $wpdb;

// Handle form submission
if (isset($_POST['action']) && $_POST['action'] == 'add_material') {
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
    echo '<div class="notice notice-success"><p>Study material added successfully!</p></div>';
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $wpdb->delete($wpdb->prefix . 'neetjee_study_material', array('id' => $id));
    echo '<div class="notice notice-success"><p>Study material deleted successfully!</p></div>';
}

$materials = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}neetjee_study_material ORDER BY created_at DESC");
?>

<div class="neetjee-admin-wrapper">
    <div class="neetjee-admin-header">
        <h1>Study Material Management</h1>
        <p>Upload and manage study resources for students.</p>
    </div>

    <!-- Add Material Form -->
    <div class="neetjee-form">
        <h3>Add New Study Material</h3>
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_material">
            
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
                <input type="text" name="topic" placeholder="e.g., Thermodynamics, Calculus">
            </div>
            
            <div class="neetjee-form-group">
                <label>Title *</label>
                <input type="text" name="title" required placeholder="Enter a descriptive title">
            </div>
            
            <div class="neetjee-form-group">
                <label>Material Type *</label>
                <select name="material_type" required>
                    <option value="notes">Notes</option>
                    <option value="video">Video Lecture</option>
                    <option value="pdf">PDF Document</option>
                    <option value="quiz">Practice Quiz</option>
                </select>
            </div>
            
            <div class="neetjee-form-group">
                <label>Content / Description</label>
                <textarea name="content" rows="6" placeholder="Provide detailed content or description..."></textarea>
            </div>
            
            <div class="neetjee-form-group">
                <label>Upload File (Optional)</label>
                <input type="file" name="material_file" accept=".pdf,.doc,.docx,.mp4,.ppt">
                <small>Supported formats: PDF, DOC, DOCX, MP4, PPT (Max size: 50MB)</small>
            </div>
            
            <button type="submit" class="neetjee-button">Add Study Material</button>
        </form>
    </div>

    <!-- Materials List -->
    <div class="neetjee-materials-list">
        <h3>Existing Study Materials (<?php echo count($materials); ?> total)</h3>
        
        <table class="neetjee-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Exam</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materials as $material): ?>
                <tr>
                    <td><?php echo $material->id; ?></td>
                    <td><?php echo esc_html($material->title); ?></td>
                    <td><?php echo strtoupper($material->exam_type); ?></td>
                    <td><?php echo esc_html($material->subject); ?></td>
                    <td>
                        <?php
                        $type_icons = ['notes' => '📝', 'video' => '🎥', 'pdf' => '📄', 'quiz' => '❓'];
                        echo $type_icons[$material->material_type] . ' ' . ucfirst($material->material_type);
                        ?>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($material->created_at)); ?></td>
                    <td>
                        <a href="?page=neetjee-study-material&edit=<?php echo $material->id; ?>" class="neetjee-button-small">Edit</a>
                        <a href="?page=neetjee-study-material&delete=<?php echo $material->id; ?>" class="neetjee-button-small neetjee-button-danger" onclick="return confirm('Are you sure?')">Delete</a>
                        <?php if ($material->file_url): ?>
                            <a href="<?php echo esc_url($material->file_url); ?>" target="_blank" class="neetjee-button-small">Download</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>