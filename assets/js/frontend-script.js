jQuery(document).ready(function($) {
    // Test taking functionality
    let currentTest = {
        testId: null,
        currentQuestion: null,
        totalQuestions: 0,
        currentQuestionNumber: 0,
        answers: {},
        timeSpent: {},
        startTime: null,
        timerInterval: null
    };
    
    // Start test
    $(document).on('click', '.start-test', function() {
        const examType = $(this).data('exam-type');
        const subject = $(this).data('subject');
        
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_start_test',
                exam_type: examType,
                subject: subject,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    currentTest.testId = response.data.test_id;
                    currentTest.currentQuestion = response.data.question;
                    currentTest.totalQuestions = response.data.total_questions;
                    currentTest.currentQuestionNumber = response.data.question_number;
                    currentTest.startTime = new Date();
                    
                    displayQuestion(response.data.question, response.data.question_number, response.data.total_questions);
                    startTimer();
                }
            }
        });
    });
    
    // Display question
    function displayQuestion(question, questionNumber, totalQuestions) {
        const html = `
            <div class="test-container">
                <div class="test-header">
                    <div class="question-counter">
                        Question ${questionNumber} of ${totalQuestions}
                    </div>
                    <div class="timer">
                        Time: <span id="timer">00:00</span>
                    </div>
                </div>
                <div class="test-content">
                    <div class="question-text">
                        ${question.question}
                    </div>
                    <div class="options">
                        <div class="option" data-value="a">
                            <input type="radio" name="answer" value="a"> ${question.option_a}
                        </div>
                        <div class="option" data-value="b">
                            <input type="radio" name="answer" value="b"> ${question.option_b}
                        </div>
                        <div class="option" data-value="c">
                            <input type="radio" name="answer" value="c"> ${question.option_c}
                        </div>
                        <div class="option" data-value="d">
                            <input type="radio" name="answer" value="d"> ${question.option_d}
                        </div>
                    </div>
                    <div class="navigation-buttons">
                        <button class="neetjee-btn neetjee-btn-secondary" id="prev-question" ${questionNumber === 1 ? 'disabled' : ''}>
                            Previous
                        </button>
                        <button class="neetjee-btn" id="next-question">
                            ${questionNumber === totalQuestions ? 'Submit' : 'Next'}
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        $('.test-area').html(html);
        
        // Add click handlers
        $('.option').click(function() {
            $('.option').removeClass('selected');
            $(this).addClass('selected');
            $(this).find('input').prop('checked', true);
        });
        
        $('#next-question').click(function() {
            const selectedAnswer = $('input[name="answer"]:checked').val();
            
            if (!selectedAnswer) {
                alert('Please select an answer');
                return;
            }
            
            const timeSpent = Math.floor((new Date() - currentTest.startTime) / 1000);
            
            submitAnswer(selectedAnswer, timeSpent);
        });
    }
    
    // Submit answer
    function submitAnswer(selectedAnswer, timeSpent) {
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_submit_answer',
                test_id: currentTest.testId,
                question_id: currentTest.currentQuestion.id,
                selected_answer: selectedAnswer,
                time_spent: timeSpent,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    if (response.data.completed) {
                        completeTest();
                    } else {
                        currentTest.currentQuestion = response.data.next_question;
                        currentTest.currentQuestionNumber = response.data.question_number;
                        currentTest.startTime = new Date();
                        displayQuestion(response.data.next_question, response.data.question_number, response.data.total_questions);
                        
                        // Show feedback
                        showFeedback(response.data.is_correct, response.data.explanation);
                    }
                }
            }
        });
    }
    
    // Complete test
    function completeTest() {
        const totalTime = Math.floor((new Date() - currentTest.startTime) / 1000);
        
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_complete_test',
                test_id: currentTest.testId,
                time_taken: totalTime,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayResults(response.data);
                }
            }
        });
    }
    
    // Display results
    function displayResults(data) {
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_results',
                test_id: currentTest.testId,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderResults(response.data, data);
                }
            }
        });
    }
    
    // Render results
    function renderResults(results, testData) {
        let resultsHtml = `
            <div class="results-container">
                <div class="score-card">
                    <h2>Test Completed!</h2>
                    <div class="score-percentage">${testData.score.toFixed(1)}%</div>
                    <p>Your Score: ${testData.correct} / ${testData.total}</p>
                </div>
                <div class="score-stats">
                    <div class="stat-item">
                        <div class="stat-label">Correct Answers</div>
                        <div class="stat-number">${testData.correct}</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">Wrong Answers</div>
                        <div class="stat-number">${testData.wrong}</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">Time Taken</div>
                        <div class="stat-number">${Math.floor(testData.time_taken / 60)}m ${testData.time_taken % 60}s</div>
                    </div>
                </div>
                <div class="question-review">
                    <h3>Question Review</h3>
        `;
        
        results.forEach((result, index) => {
            const isCorrect = result.is_correct == 1;
            resultsHtml += `
                <div class="review-item">
                    <div class="review-question">
                        Question ${index + 1}: ${result.question}
                    </div>
                    <div class="review-answer">
                        <div>Your Answer: ${getAnswerText(result.selected_answer)}</div>
                        <div class="${isCorrect ? 'correct-answer' : 'wrong-answer'}">
                            Correct Answer: ${getAnswerText(result.correct_answer)}
                        </div>
                        ${isCorrect ? '' : '<div class="explanation">' + result.explanation + '</div>'}
                    </div>
                </div>
            `;
        });
        
        resultsHtml += `</div></div>`;
        $('.test-area').html(resultsHtml);
        
        // Clear test data
        clearTimer();
        currentTest = {};
    }
    
    // Helper function to get answer text
    function getAnswerText(answer) {
        switch(answer) {
            case 'a': return 'Option A';
            case 'b': return 'Option B';
            case 'c': return 'Option C';
            case 'd': return 'Option D';
            default: return answer;
        }
    }
    
    // Timer functionality
    function startTimer() {
        let seconds = 0;
        currentTest.timerInterval = setInterval(function() {
            seconds++;
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            $('#timer').text(`${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`);
        }, 1000);
    }
    
    function clearTimer() {
        if (currentTest.timerInterval) {
            clearInterval(currentTest.timerInterval);
            currentTest.timerInterval = null;
        }
    }
    
    // Show feedback after answer
    function showFeedback(isCorrect, explanation) {
        const feedbackClass = isCorrect ? 'success' : 'error';
        const message = isCorrect ? '✓ Correct!' : '✗ Incorrect!';
        
        const feedbackHtml = `
            <div class="feedback ${feedbackClass}" style="position: fixed; bottom: 20px; right: 20px; background: ${isCorrect ? '#4caf50' : '#f44336'}; color: white; padding: 10px 20px; border-radius: 5px; animation: fadeOut 3s forwards;">
                <strong>${message}</strong>
                ${!isCorrect ? '<p style="margin: 5px 0 0 0; font-size: 12px;">' + explanation + '</p>' : ''}
            </div>
        `;
        
        $('body').append(feedbackHtml);
        
        setTimeout(function() {
            $('.feedback').remove();
        }, 3000);
    }
    
    // View test results
    $(document).on('click', '.view-results', function() {
        const testId = $(this).data('test-id');
        
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_results',
                test_id: testId,
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success) {
                    showResultsModal(response.data);
                }
            }
        });
    });
    
    // Show results in modal
    function showResultsModal(results) {
        let modalHtml = `
            <div class="modal" style="display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; max-width: 600px; max-height: 80vh; overflow-y: auto;">
                    <h3>Test Results</h3>
        `;
        
        results.forEach((result, index) => {
            const isCorrect = result.is_correct == 1;
            modalHtml += `
                <div style="margin-bottom: 15px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                    <strong>Q${index + 1}: ${result.question}</strong>
                    <div>Your Answer: ${getAnswerText(result.selected_answer)}</div>
                    <div class="${isCorrect ? 'correct-answer' : 'wrong-answer'}">
                        Correct: ${getAnswerText(result.correct_answer)}
                    </div>
                    ${!isCorrect ? '<div style="margin-top: 5px; font-size: 12px;">' + result.explanation + '</div>' : ''}
                </div>
            `;
        });
        
        modalHtml += `
                    <button onclick="jQuery(this).closest('.modal').remove()" class="neetjee-btn">Close</button>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
    }
    
    // Analytics chart
    function loadPerformanceChart() {
        $.ajax({
            url: neetjee_frontend.ajax_url,
            type: 'POST',
            data: {
                action: 'neetjee_get_analytics',
                nonce: neetjee_frontend.nonce
            },
            success: function(response) {
                if (response.success && response.data.subject_performance) {
                    const ctx = document.getElementById('performanceChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: response.data.subject_performance.map(s => s.subject),
                            datasets: [{
                                label: 'Average Score (%)',
                                data: response.data.subject_performance.map(s => s.avg_score),
                                backgroundColor: 'rgba(67, 97, 238, 0.6)',
                                borderColor: 'rgba(67, 97, 238, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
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
    
    // Load chart if element exists
    if (document.getElementById('performanceChart')) {
        loadPerformanceChart();
    }
});