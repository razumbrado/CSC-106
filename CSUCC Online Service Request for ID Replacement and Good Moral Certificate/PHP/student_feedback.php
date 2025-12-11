<?php
session_start();
require_once "db_connect.php";

// Check if student is logged in
if (!isset($_SESSION['idNumber'])) {
    header("Location: student_login.php");
    exit();
}

$idNumber = $_SESSION['idNumber'];
$message = '';

// Get student info
$stmt = $conn->prepare("SELECT * FROM students WHERE idNumber = ?");
$stmt->bind_param("s", $idNumber);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check if student has already submitted feedback
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM feedback_responses WHERE idNumber = ?");
$stmt->bind_param("s", $idNumber);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$hasSubmitted = $result['count'] > 0;
$stmt->close();

// Handle form submission
if (!$hasSubmitted && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $success = true;
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        foreach ($_POST['responses'] as $question_id => $response) {
            $question_id = (int)$question_id;
            $response_text = is_array($response) ? json_encode($response) : $response;
            
            $stmt = $conn->prepare("INSERT INTO feedback_responses (question_id, idNumber, response) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $question_id, $idNumber, $response_text);
            
            if (!$stmt->execute()) {
                throw new Exception("Error saving response for question $question_id");
            }
            $stmt->close();
        }
        
        $conn->commit();
        $message = "<div class='alert alert-success'>Thank you for your feedback!</div>";
        $hasSubmitted = true;
        $_SESSION['just_submitted'] = true; // Track if just submitted
        $showThankYou = true; // Show thank you message immediately after submission
    } catch (Exception $e) {
        $conn->rollback();
        $message = "<div class='alert alert-danger'>Error submitting feedback. Please try again.</div>";
        error_log("Feedback submission error: " . $e->getMessage());
    }
}

// Fetch active questions
$questions = $conn->query("
    SELECT * FROM feedback_questions 
    WHERE is_active = 1 
    ORDER BY question_id ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Feedback - CSU Cabadbaran</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/student_feedback.css">
    <style>
        .question-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .question-text {
            font-weight: 500;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        .rating-options {
            display: flex;
            gap: 10px;
            margin: 10px 0;
        }
        .rating-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
        }
        .rating-option input[type="radio"] {
            display: none;
        }
        .rating-star {
            font-size: 24px;
            color: #ddd;
            transition: color 0.2s;
        }
        .rating-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--csu-green);
            transition: all 0.2s;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f0f8f0;
            border: 2px solid var(--csu-green);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .rating-option:hover .rating-number {
            background: var(--csu-green);
            color: white;
            transform: scale(1.1);
            border-color: var(--csu-green);
        }
        .rating-option input[type="radio"]:checked + .rating-number {
            background: var(--csu-green);
            color: white;
            transform: scale(1.1);
            border-color: var(--csu-green);
            box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
        }
        .rating-option input[type="radio"]:checked + .rating-number::after {
            content: '✓';
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ffc107;
            color: white;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .form-actions {
            margin-top: 30px;
            text-align: center;
        }
        .btn-submit {
            background: #2e8b57;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 50px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-clear {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 50px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
            margin-right: 10px;
        }
        .btn-clear:hover {
            background: #5a6268;
        }
        .btn-submit:hover {
            background: #237546;
        }
        .thank-you-message {
            text-align: center;
            padding: 40px 20px;
        }
        .thank-you-icon {
            font-size: 60px;
            color: #2ecc71;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="header-center">
            <div class="header-text">
                <h1>CSUCC Online Service Request System</h1>
            </div>
        </div>
    </header>

    <!-- MAIN CONTAINER -->
    <div class="main-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="user-greeting">
                <p>
                    <?php 
                        $isFirstLogin = isset($_SESSION['isFirstLogin']) ? $_SESSION['isFirstLogin'] : false;
                        echo $isFirstLogin ? 'Welcome' : 'Welcome back'; 
                    ?>, 
                    <strong><?php echo htmlspecialchars($student['firstName']); ?>!</strong>
                </p>
            </div>
            <ul>
                <li><a href="student_home.php" class="active"><i class="fas fa-home"></i> Home</a></li>
                <li class="dropdown">
        <a href="#"><i class="fas fa-clipboard-list"></i> My Requests ▾</a>
        <ul class="dropdown-content">
          <li><a href="student_id_request.php"><i class="fas fa-id-card"></i> ID Request</a></li>
          <li><a href="student_good_moral_request.php"><i class="fas fa-certificate"></i> Certificate of Good Moral Request</a></li>
        </ul>
      </li>
                <li><a href="student_id_charges.php"><i class="fas fa-receipt"></i> Request Charges</a></li>
                <li><a href="student_account.php"><i class="fas fa-user"></i> Account</a></li>
                <li><a href="student_logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- CONTENT AREA -->
        <section class="content">
            <div class="feedback-container">
                <h2>Submit Your Feedback</h2>
                
                                
                <?php if ($hasSubmitted): ?>
                    <?php if (isset($showThankYou) && $showThankYou): ?>
                        <div class="thank-you-message">
                            <div class="thank-you-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h3>Thank You for Your Feedback!</h3>
                            <p>Your responses have been recorded successfully.</p>
                            <a href="student_home.php" class="btn-submit">Back to Home</a>
                        </div>
                    <?php else: ?>
                        <div class="thank-you-message">
                            <div class="thank-you-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h3>You've already responded</h3>
                            <p>You have already submitted your feedback. Thank you for your participation!</p>
                            <a href="student_home.php" class="btn-submit">Back to Home</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="mb-4">We value your feedback. Please take a moment to answer the following questions.</p>
                    
                    <form method="POST" action="">
                        <?php 
                        $question_number = 1;
                        while ($question = $questions->fetch_assoc()): 
                        ?>
                            <div class="question-card">
                                <div class="question-text" data-question-number="<?php echo $question_number; ?>">
                                    <?php echo htmlspecialchars($question['question_text']); ?>
                                    <span class="required">*</span>
                                </div>
                                <?php $question_number++; ?>
                                
                                <?php if ($question['question_type'] === 'text'): ?>
                                    <textarea 
                                        name="responses[<?php echo $question['question_id']; ?>]" 
                                        class="form-control" 
                                        rows="3" 
                                        required
                                        placeholder="Type your answer here..."></textarea>
                                
                                <?php elseif ($question['question_type'] === 'rating'): ?>
                                    <div class="rating-options">
                                        <?php
                                        $ratings = [
                                            '5' => 'Excellent',
                                            '4' => 'Very Good',
                                            '3' => 'Good',
                                            '2' => 'Fair',
                                            '1' => 'Poor'
                                        ];
                                        foreach ($ratings as $value => $label):
                                        ?>
                                            <label class="rating-option">
                                                <input 
                                                    type="radio" 
                                                    name="responses[<?php echo $question['question_id']; ?>]" 
                                                    value="<?php echo $value; ?>" 
                                                    required>
                                                <span class="rating-number"><?php echo $value; ?></span>
                                                <span class="rating-label"><?php echo $label; ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                
                                <?php elseif ($question['question_type'] === 'multiple_choice'): 
                                    $options = json_decode($question['options'], true);
                                    if (is_array($options)):
                                ?>
                                    <div class="options-container">
                                        <?php foreach ($options as $index => $option): ?>
                                            <div class="form-check">
                                                <input 
                                                    class="form-check-input" 
                                                    type="radio" 
                                                    name="responses[<?php echo $question['question_id']; ?>]" 
                                                    id="q<?php echo $question['question_id']; ?>_<?php echo $index; ?>"
                                                    value="<?php echo htmlspecialchars($option); ?>"
                                                    required>
                                                <label class="form-check-label" for="q<?php echo $question['question_id']; ?>_<?php echo $index; ?>">
                                                    <?php echo htmlspecialchars($option); ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php 
                                    endif;
                                endif; 
                                ?>
                            </div>
                        <?php endwhile; ?>
                        
                        <?php if ($questions->num_rows > 0): ?>
                            <div class="form-actions">
                                <button type="button" class="btn-clear" onclick="clearForm()">
                                    <i class="fas fa-eraser"></i> Clear Form
                                </button>
                                <button type="submit" name="submit_feedback" class="btn-submit">
                                    <i class="fas fa-paper-plane"></i> Submit Feedback
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No feedback questions are currently available. Please check back later.
                            </div>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <script>
        // ✅ Sidebar dropdown toggle + auto-close when clicking outside
        document.addEventListener("DOMContentLoaded", function () {
            const dropdownLink = document.querySelector(".sidebar .dropdown > a");
            const dropdownContent = document.querySelector(".sidebar .dropdown-content");

            dropdownLink.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropdownContent.style.display =
                    dropdownContent.style.display === "flex" ? "none" : "flex";
            });

            // ✅ Close dropdown if user clicks anywhere outside
            document.addEventListener("click", function (e) {
                if (
                    !dropdownLink.contains(e.target) &&
                    !dropdownContent.contains(e.target)
                ) {
                    dropdownContent.style.display = "none";
                }
            });
        });

        // Clear form function
        function clearForm() {
            // Clear all form inputs
            const form = document.querySelector('form');
            if (form) {
                // Clear radio buttons
                form.querySelectorAll('input[type="radio"]').forEach(radio => {
                    radio.checked = false;
                });
                
                // Clear textareas
                form.querySelectorAll('textarea').forEach(textarea => {
                    textarea.value = '';
                });
                
                // Remove selected classes from rating options
                form.querySelectorAll('.rating-option').forEach(option => {
                    option.classList.remove('selected');
                });
            }
        }
        
        // Add animation to rating numbers
        document.querySelectorAll('.rating-option').forEach(option => {
            option.addEventListener('mouseover', function() {
                this.querySelector('.rating-number').style.transform = 'scale(1.2)';
            });
            
            option.addEventListener('mouseout', function() {
                this.querySelector('.rating-number').style.transform = 'scale(1)';
            });
            
            const input = this.querySelector('input[type="radio"]');
            if (input) {
                input.addEventListener('change', function() {
                    const parent = this.closest('.rating-options');
                    if (parent) {
                        parent.querySelectorAll('.rating-option').forEach(opt => {
                            opt.classList.remove('selected');
                        });
                        this.closest('.rating-option').classList.add('selected');
                    }
                });
            }
        });
    </script>
</body>
</html>