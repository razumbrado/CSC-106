<?php
session_start();
require_once 'db_connect.php';

// Restrict to OSAS personnel only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Osas') {
  header("Location: personnel_login.php");
  exit();
}

if (!isset($_GET['id'])) {
    header("Location: osas_feedback.php");
    exit();
}

$question_id = (int)$_GET['id'];
$message = '';

// Fetch question data
$stmt = $conn->prepare("SELECT * FROM feedback_questions WHERE question_id = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$question) {
    header("Location: osas_feedback.php?error=not_found");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_question'])) {
    $question_text = trim($_POST['question_text']);
    $question_type = $_POST['question_type'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $options = null;
    
    if ($question_type === 'multiple_choice' && !empty($_POST['options'])) {
        $options_array = array_filter(array_map('trim', explode("\n", $_POST['options'])));
        $options = json_encode($options_array);
    }
    
    $stmt = $conn->prepare("UPDATE feedback_questions SET question_text = ?, question_type = ?, options = ?, is_active = ? WHERE question_id = ?");
    $stmt->bind_param("sssii", $question_text, $question_type, $options, $is_active, $question_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>Question updated successfully!</div>";
        // Refresh question data
        $stmt = $conn->prepare("SELECT * FROM feedback_questions WHERE question_id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $question = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $message = "<div class='alert alert-danger'>Error updating question: " . $conn->error . "</div>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Question</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Edit Question</h2>
            <a href="manage_feedback_questions.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Questions
            </a>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="question_text" class="form-label">Question Text</label>
                        <input type="text" class="form-control" id="question_text" name="question_text" 
                               value="<?php echo htmlspecialchars($question['question_text']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="question_type" class="form-label">Question Type</label>
                        <select class="form-select" id="question_type" name="question_type" onchange="toggleOptionsField()" required>
                            <option value="text" <?php echo $question['question_type'] === 'text' ? 'selected' : ''; ?>>Text Answer</option>
                            <option value="rating" <?php echo $question['question_type'] === 'rating' ? 'selected' : ''; ?>>Rating (1-5)</option>
                            <option value="multiple_choice" <?php echo $question['question_type'] === 'multiple_choice' ? 'selected' : ''; ?>>Multiple Choice</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="optionsContainer" style="display: <?php echo $question['question_type'] === 'multiple_choice' ? 'block' : 'none'; ?>">
                        <label for="options" class="form-label">Options (one per line)</label>
                        <textarea class="form-control" id="options" name="options" rows="4"><?php 
                            if ($question['question_type'] === 'multiple_choice' && !empty($question['options'])) {
                                echo implode("\n", json_decode($question['options']));
                            }
                        ?></textarea>
                        <small class="text-muted">Enter each option on a new line</small>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                               <?php echo $question['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">Active (visible to students)</label>
                    </div>
                    
                    <button type="submit" name="update_question" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Question
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleOptionsField() {
            const questionType = document.getElementById('question_type').value;
            const optionsContainer = document.getElementById('optionsContainer');
            const optionsField = document.getElementById('options');
            
            if (questionType === 'multiple_choice') {
                optionsContainer.style.display = 'block';
                optionsField.setAttribute('required', 'required');
            } else {
                optionsContainer.style.display = 'none';
                optionsField.removeAttribute('required');
            }
        }
    </script>
</body>
</html>
