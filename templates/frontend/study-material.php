<?php
global $wpdb;

$exam_type = isset($_GET['exam']) ? sanitize_text_field($_GET['exam']) : 'all';
$subject = isset($_GET['subject']) ? sanitize_text_field($_GET['subject']) : 'all';

$where_conditions = array();
if ($exam_type != 'all') {
    $where_conditions[] = $wpdb->prepare("exam_type = %s", $exam_type);
}
if ($subject != 'all') {
    $where_conditions[] = $wpdb->prepare("subject = %s", $subject);
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$materials = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}neetjee_study_material 
    {$where_clause} 
    ORDER BY created_at DESC"
);

$subjects = array('Physics', 'Chemistry', 'Mathematics', 'Biology');
?>

<div class="study-material-container">
    <div class="material-header">
        <h1>Study Materials</h1>
        <p>Access comprehensive study resources for NEET and JEE preparation</p>
    </div>
    
    <div class="material-filters">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label for="exam">Exam Type</label>
                <select name="exam" id="exam" onchange="this.form.submit()">
                    <option value="all" <?php selected($exam_type, 'all'); ?>>All Exams</option>
                    <option value="neet" <?php selected($exam_type, 'neet'); ?>>NEET</option>
                    <option value="jee" <?php selected($exam_type, 'jee'); ?>>JEE</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="subject">Subject</label>
                <select name="subject" id="subject" onchange="this.form.submit()">
                    <option value="all" <?php selected($subject, 'all'); ?>>All Subjects</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?php echo $sub; ?>" <?php selected($subject, $sub); ?>>
                            <?php echo $sub; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
    
    <div class="material-grid">
        <?php if ($materials): ?>
            <?php foreach ($materials as $material): ?>
                <div class="material-card">
                    <div class="material-icon">
                        <?php
                        $icon = '📚';
                        switch($material->material_type) {
                            case 'notes':
                                $icon = '📝';
                                break;
                            case 'video':
                                $icon = '🎥';
                                break;
                            case 'pdf':
                                $icon = '📄';
                                break;
                            case 'quiz':
                                $icon = '❓';
                                break;
                        }
                        echo $icon;
                        ?>
                    </div>
                    <div class="material-content">
                        <h3><?php echo esc_html($material->title); ?></h3>
                        <div class="material-meta">
                            <span class="material-subject"><?php echo esc_html($material->subject); ?></span>
                            <span class="material-type"><?php echo ucfirst($material->material_type); ?></span>
                        </div>
                        <div class="material-excerpt">
                            <?php echo wp_trim_words($material->content, 20); ?>
                        </div>
                        <?php if ($material->file_url): ?>
                            <a href="<?php echo esc_url($material->file_url); ?>" class="download-link" target="_blank">
                                Download Material →
                            </a>
                        <?php else: ?>
                            <a href="#" class="read-more" data-id="<?php echo $material->id; ?>">
                                Read More →
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-materials">
                <p>No study materials found for the selected filters.</p>
                <p>Check back later for new content!</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal for reading content -->
    <div id="material-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div id="modal-content"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('.read-more').on('click', function(e) {
        e.preventDefault();
        const materialId = $(this).data('id');
        
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_material_content',
                material_id: materialId,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#modal-content').html(response.data.content);
                    $('#material-modal').fadeIn();
                }
            }
        });
    });
    
    $('.close-modal, .modal').on('click', function(e) {
        if (e.target === this) {
            $('#material-modal').fadeOut();
        }
    });
    
    // Animate cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.material-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.5s ease';
        observer.observe(card);
    });
});
</script>