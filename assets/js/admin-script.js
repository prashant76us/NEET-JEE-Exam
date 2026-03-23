jQuery(document).ready(function($) {
    // Initialize tooltips
    if ($.fn.tooltip) {
        $('[data-tooltip]').tooltip();
    }
    
    // Question management
    $(document).on('click', '.edit-question', function() {
        const questionId = $(this).data('id');
        loadQuestionData(questionId);
    });
    
    $(document).on('click', '.delete-question', function() {
        if (confirm('Are you sure you want to delete this question?')) {
            const questionId = $(this).data('id');
            deleteQuestion(questionId);
        }
    });
    
    $(document).on('click', '#add-question-btn', function() {
        showQuestionModal();
    });
    
    // Study material management
    $(document).on('click', '.delete-material', function() {
        if (confirm('Are you sure you want to delete this study material?')) {
            const materialId = $(this).data('id');
            deleteStudyMaterial(materialId);
        }
    });
    
    // Settings management
    $(document).on('change', '#neetjee_settings_form input, #neetjee_settings_form select', function() {
        $(this).closest('form').data('changed', true);
    });
    
    $(document).on('submit', '#neetjee_settings_form', function(e) {
        e.preventDefault();
        saveSettings();
    });
    
    // Analytics charts
    if ($('#analyticsChart').length) {
        loadAnalyticsData();
    }
    
    if ($('#performanceChart').length) {
        loadPerformanceData();
    }
    
    // Export data
    $(document).on('click', '#export-data', function() {
        exportData();
    });
    
    // Import data
    $(document).on('click', '#import-data', function() {
        $('#import-modal').show();
    });
    
    $(document).on('click', '.modal-close', function() {
        $(this).closest('.modal').hide();
    });
    
    // Bulk actions
    $(document).on('change', '#bulk-action-select', function() {
        const action = $(this).val();
        if (action) {
            const selectedIds = $('.question-checkbox:checked').map(function() {
                return $(this).val();
            }).get();
            
            if (selectedIds.length > 0) {
                performBulkAction(action, selectedIds);
            } else {
                alert('Please select at least one question.');
            }
        }
    });
    
    // Load question data for editing
    function loadQuestionData(questionId) {
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_question',
                question_id: questionId,
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showQuestionModal(response.data);
                }
            }
        });
    }
    
    // Show question modal
    function showQuestionModal(questionData) {
        let modalHtml = `
            <div class="neetjee-modal" id="question-modal" style="display: flex;">
                <div class="neetjee-modal-content">
                    <div class="neetjee-modal-header">
                        <h3>${questionData ? 'Edit Question' : 'Add New Question'}</h3>
                        <span class="neetjee-modal-close">&times;</span>
                    </div>
                    <div class="neetjee-modal-body">
                        <form id="question-form">
                            ${questionData ? '<input type="hidden" name="question_id" value="' + questionData.id + '">' : ''}
                            <div class="neetjee-form-group">
                                <label>Exam Type</label>
                                <select name="exam_type" required>
                                    <option value="neet" ${questionData && questionData.exam_type === 'neet' ? 'selected' : ''}>NEET</option>
                                    <option value="jee" ${questionData && questionData.exam_type === 'jee' ? 'selected' : ''}>JEE</option>
                                    <option value="both" ${questionData && questionData.exam_type === 'both' ? 'selected' : ''}>Both</option>
                                </select>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Subject</label>
                                <select name="subject" required>
                                    <option value="Physics" ${questionData && questionData.subject === 'Physics' ? 'selected' : ''}>Physics</option>
                                    <option value="Chemistry" ${questionData && questionData.subject === 'Chemistry' ? 'selected' : ''}>Chemistry</option>
                                    <option value="Mathematics" ${questionData && questionData.subject === 'Mathematics' ? 'selected' : ''}>Mathematics</option>
                                    <option value="Biology" ${questionData && questionData.subject === 'Biology' ? 'selected' : ''}>Biology</option>
                                </select>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Topic</label>
                                <input type="text" name="topic" value="${questionData ? questionData.topic : ''}">
                            </div>
                            <div class="neetjee-form-group">
                                <label>Question</label>
                                <textarea name="question" rows="4" required>${questionData ? questionData.question : ''}</textarea>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Option A</label>
                                <input type="text" name="option_a" value="${questionData ? questionData.option_a : ''}" required>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Option B</label>
                                <input type="text" name="option_b" value="${questionData ? questionData.option_b : ''}" required>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Option C</label>
                                <input type="text" name="option_c" value="${questionData ? questionData.option_c : ''}" required>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Option D</label>
                                <input type="text" name="option_d" value="${questionData ? questionData.option_d : ''}" required>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Correct Answer</label>
                                <select name="correct_answer" required>
                                    <option value="a" ${questionData && questionData.correct_answer === 'a' ? 'selected' : ''}>Option A</option>
                                    <option value="b" ${questionData && questionData.correct_answer === 'b' ? 'selected' : ''}>Option B</option>
                                    <option value="c" ${questionData && questionData.correct_answer === 'c' ? 'selected' : ''}>Option C</option>
                                    <option value="d" ${questionData && questionData.correct_answer === 'd' ? 'selected' : ''}>Option D</option>
                                </select>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Explanation</label>
                                <textarea name="explanation" rows="3">${questionData ? questionData.explanation : ''}</textarea>
                            </div>
                            <div class="neetjee-form-group">
                                <label>Difficulty Level</label>
                                <select name="difficulty_level">
                                    <option value="1" ${questionData && questionData.difficulty_level == 1 ? 'selected' : ''}>Easy</option>
                                    <option value="2" ${questionData && questionData.difficulty_level == 2 ? 'selected' : ''}>Medium</option>
                                    <option value="3" ${questionData && questionData.difficulty_level == 3 ? 'selected' : ''}>Hard</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="neetjee-modal-footer">
                        <button class="neetjee-button neetjee-button-secondary" id="cancel-modal">Cancel</button>
                        <button class="neetjee-button" id="save-question">Save Question</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Close modal
        $('.neetjee-modal-close, #cancel-modal').click(function() {
            $('#question-modal').remove();
        });
        
        // Save question
        $('#save-question').click(function() {
            const formData = $('#question-form').serialize();
            const isEdit = questionData ? true : false;
            
            $.ajax({
                url: neetjee_admin.ajax_url,
                type: 'POST',
                data: {
                    action: isEdit ? 'neetjee_update_question' : 'neetjee_add_question',
                    form_data: formData,
                    nonce: neetjee_admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error saving question. Please try again.');
                    }
                }
            });
        });
    }
    
    // Delete question
    function deleteQuestion(questionId) {
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_delete_question',
                question_id: questionId,
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error deleting question. Please try again.');
                }
            }
        });
    }
    
    // Delete study material
    function deleteStudyMaterial(materialId) {
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_delete_study_material',
                material_id: materialId,
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error deleting study material. Please try again.');
                }
            }
        });
    }
    
    // Save settings
    function saveSettings() {
        const formData = $('#neetjee_settings_form').serialize();
        
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_save_settings',
                form_data: formData,
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Settings saved successfully!');
                    $('#neetjee_settings_form').data('changed', false);
                } else {
                    alert('Error saving settings. Please try again.');
                }
            }
        });
    }
    
    // Load analytics data
    function loadAnalyticsData() {
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_analytics_data',
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    const ctx = document.getElementById('analyticsChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: response.data.labels,
                            datasets: [{
                                label: 'Tests Taken',
                                data: response.data.tests,
                                borderColor: 'rgba(67, 97, 238, 1)',
                                backgroundColor: 'rgba(67, 97, 238, 0.1)',
                                fill: true
                            }, {
                                label: 'Average Score (%)',
                                data: response.data.scores,
                                borderColor: 'rgba(76, 175, 80, 1)',
                                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                }
            }
        });
    }
    
    // Load performance data
    function loadPerformanceData() {
        $.ajax({
            url: neetjee_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_performance_data',
                nonce: neetjee_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    const ctx = document.getElementById('performanceChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: response.data.subjects,
                            datasets: [{
                                label: 'Average Score (%)',
                                data: response.data.scores,
                                backgroundColor: 'rgba(67, 97, 238, 0.6)',
                                borderColor: 'rgba(67, 97, 238, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100
                                }
                            }
                        }
                    });
                }
            }
        });
    }
    
    // Export data
    function exportData() {
        window.location.href = neetjee_admin.ajax_url + '?action=neetjee_export_data&nonce=' + neetjee_admin.nonce;
    }
    
    // Perform bulk action
    function performBulkAction(action, ids) {
        if (action === 'delete') {
            if (confirm('Are you sure you want to delete selected questions?')) {
                $.ajax({
                    url: neetjee_admin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'neetjee_bulk_delete_questions',
                        question_ids: ids,
                        nonce: neetjee_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error deleting questions. Please try again.');
                        }
                    }
                });
            }
        }
    }
    
    // Auto-save for settings
    let autoSaveTimer;
    $('#neetjee_settings_form input, #neetjee_settings_form select').on('change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            if ($('#neetjee_settings_form').data('changed')) {
                saveSettings();
            }
        }, 3000);
    });
    
    // Search functionality
    $('#search-questions').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('#questions-table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(searchTerm) > -1);
        });
    });
    
    // Date range picker
    if ($('#date-range').length) {
        $('#date-range').daterangepicker({
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            },
            locale: {
                format: 'YYYY-MM-DD'
            }
        }, function(start, end) {
            loadAnalyticsData(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
        });
    }
    
    // Notifications
    function showNotification(message, type = 'success') {
        const notification = $(`
            <div class="neetjee-notification ${type}" style="position: fixed; top: 20px; right: 20px; padding: 12px 20px; background: ${type === 'success' ? '#4caf50' : '#f44336'}; color: white; border-radius: 8px; z-index: 9999; animation: slideIn 0.3s ease;">
                ${message}
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(function() {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Add animation styles
    $('head').append(`
        <style>
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes fadeOut {
                from {
                    opacity: 1;
                }
                to {
                    opacity: 0;
                }
            }
        </style>
    `);
});