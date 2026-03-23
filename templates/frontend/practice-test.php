<?php
$exam_types = get_option('neetjee_exam_type', 'both');
$subjects = array('Physics', 'Chemistry', 'Mathematics', 'Biology');
?>

<div class="practice-test-container">
    <div class="test-selection">
        <h2>Practice Test</h2>
        <p>Select your test preferences below to begin your practice session.</p>
        
        <form id="test-config-form" class="test-config-form">
            <div class="form-group">
                <label for="exam-type">Exam Type</label>
                <select id="exam-type" name="exam_type" required>
                    <?php if ($exam_types == 'both' || $exam_types == 'neet'): ?>
                        <option value="neet">NEET (Medical)</option>
                    <?php endif; ?>
                    <?php if ($exam_types == 'both' || $exam_types == 'jee'): ?>
                        <option value="jee">JEE (Engineering)</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="subject">Subject</label>
                <select id="subject" name="subject">
                    <option value="all">All Subjects</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject; ?>"><?php echo $subject; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="difficulty">Difficulty Level</label>
                <select id="difficulty" name="difficulty">
                    <option value="all">All Levels</option>
                    <option value="1">Easy</option>
                    <option value="2">Medium</option>
                    <option value="3">Hard</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="num-questions">Number of Questions</label>
                <select id="num-questions" name="num_questions">
                    <option value="10">10 Questions</option>
                    <option value="20">20 Questions</option>
                    <option value="30">30 Questions</option>
                    <option value="50" selected>50 Questions</option>
                    <option value="100">100 Questions</option>
                </select>
            </div>
            
            <button type="submit" class="start-test-btn">Start Test</button>
        </form>
    </div>
    
    <div class="test-area" style="display: none;">
        <!-- Test content will be loaded here dynamically -->
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#test-config-form').on('submit', function(e) {
        e.preventDefault();
        
        const examType = $('#exam-type').val();
        const subject = $('#subject').val();
        const difficulty = $('#difficulty').val();
        const numQuestions = $('#num-questions').val();
        
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_start_test',
                exam_type: examType,
                subject: subject,
                difficulty: difficulty,
                num_questions: numQuestions,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('.test-selection').hide();
                    $('.test-area').show().html(renderTest(response.data));
                    initializeTest(response.data);
                } else {
                    alert('Error starting test. Please try again.');
                }
            }
        });
    });
    
    function renderTest(data) {
        return `
            <div class="test-container">
                <div class="test-header">
                    <div class="test-info">
                        <h3>Practice Test</h3>
                        <p>Question ${data.current_question_number} of ${data.total_questions}</p>
                    </div>
                    <div class="timer-display">
                        <span class="timer-label">Time Remaining:</span>
                        <span class="timer-value" id="timer">${formatTime(data.time_per_question)}</span>
                    </div>
                </div>
                
                <div class="question-container">
                    <div class="question-text">
                        ${data.current_question.question}
                    </div>
                    
                    <div class="options-container">
                        ${renderOptions(data.current_question)}
                    </div>
                    
                    <div class="question-navigation">
                        <button class="prev-btn" ${data.current_question_number === 1 ? 'disabled' : ''}>
                            Previous
                        </button>
                        <button class="next-btn">
                            ${data.current_question_number === data.total_questions ? 'Submit Test' : 'Next Question'}
                        </button>
                    </div>
                </div>
                
                <div class="question-palette">
                    ${renderQuestionPalette(data.total_questions, data.answered_questions)}
                </div>
            </div>
        `;
    }
    
    function renderOptions(question) {
        return `
            <div class="option" data-value="a">
                <span class="option-label">A.</span>
                <span class="option-text">${question.option_a}</span>
            </div>
            <div class="option" data-value="b">
                <span class="option-label">B.</span>
                <span class="option-text">${question.option_b}</span>
            </div>
            <div class="option" data-value="c">
                <span class="option-label">C.</span>
                <span class="option-text">${question.option_c}</span>
            </div>
            <div class="option" data-value="d">
                <span class="option-label">D.</span>
                <span class="option-text">${question.option_d}</span>
            </div>
        `;
    }
    
    function renderQuestionPalette(total, answered) {
        let palette = '<div class="palette-grid">';
        for (let i = 1; i <= total; i++) {
            const status = answered.includes(i) ? 'answered' : 'unanswered';
            palette += `<div class="palette-item ${status}" data-qnum="${i}">${i}</div>`;
        }
        palette += '</div>';
        return palette;
    }
    
    function formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
    }
});
</script>