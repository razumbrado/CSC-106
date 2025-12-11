<?php
require_once "db_connect.php";

// Restrict to OSAS personnel only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Osas') {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Get OSAS user ID
$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$processed_by = $user['id'];
$userStmt->close();

// Initialize status variable
$update_status = "";
$operation_type = "";

// Handle form submission for new question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $operation_type = "add";
    $question_text = trim($_POST['question_text']);
    $question_type = $_POST['question_type'];
    $options = null;
    
    if ($question_type === 'multiple_choice' && !empty($_POST['options'])) {
        $options_array = array_filter(array_map('trim', explode("\n", $_POST['options'])));
        $options = json_encode($options_array);
    }
    
    $stmt = $conn->prepare("INSERT INTO feedback_questions (question_text, question_type, options) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $question_text, $question_type, $options);
    
    if ($stmt->execute()) {
        $update_status = "success";
    } else {
        $update_status = "failed";
    }
    $stmt->close();
  
}

// Handle question deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_question') {
    $operation_type = "delete";
    $question_id = (int)$_POST['question_id'];
    
    // Check if question has responses
    $check_sql = "SELECT COUNT(*) as count FROM feedback_responses WHERE question_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $question_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        $update_status = "has_responses";
    } else {
        $stmt = $conn->prepare("DELETE FROM feedback_questions WHERE question_id = ?");
        $stmt->bind_param("i", $question_id);
        
        if ($stmt->execute()) {
            $update_status = "success";
        } else {
            $update_status = "failed";
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Handle question update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_question'])) {
    $operation_type = "edit";
    $question_id = (int)$_POST['question_id'];
    $question_text = trim($_POST['edit_question_text']);
    $question_type = $_POST['edit_question_type'];
    $options = null;
    
    if ($question_type === 'multiple_choice' && !empty($_POST['edit_options'])) {
        $options_array = array_filter(array_map('trim', explode("\n", $_POST['edit_options'])));
        $options = json_encode($options_array);
    }
    
    $stmt = $conn->prepare("UPDATE feedback_questions SET question_text = ?, question_type = ?, options = ? WHERE question_id = ?");
    $stmt->bind_param("sssi", $question_text, $question_type, $options, $question_id);
    
    if ($stmt->execute()) {
        $update_status = "success";
    } else {
        $update_status = "failed";
    }
    $stmt->close();
   
}

// Handle POST requests for toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $question_id = (int)$_POST['question_id'];
    $stmt = $conn->prepare("UPDATE feedback_questions SET is_active = 1 - is_active WHERE question_id = ?");
    $stmt->bind_param("i", $question_id);
    
    if ($stmt->execute()) {
        // JavaScript redirect without alert for toggle operations
        echo "<script>window.location.href = window.location.href;</script>";
        exit();
    } else {
        $update_status = "failed";
    }
    $stmt->close();
    
    // Redirect to the same page to refresh the status

}

// Toggle question active status (legacy GET support)
if (isset($_GET['toggle_status'])) {
    $question_id = (int)$_GET['toggle_status'];
    $stmt = $conn->prepare("UPDATE feedback_questions SET is_active = 1 - is_active WHERE question_id = ?");
    $stmt->bind_param("i", $question_id);
    
    if ($stmt->execute()) {
        // JavaScript redirect without alert for toggle operations
        echo "<script>window.location.href = window.location.href;</script>";
        exit();
    } else {
        $update_status = "failed";
    }
    $stmt->close();
    
    // Clear any potential redirect parameters
    unset($_GET['toggle_status']);
    
   
}


// Fetch all questions
$questions = $conn->query("SELECT * FROM feedback_questions ORDER BY question_id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback Questions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../CSS/osas_feedback.css">
</head>
<body>
<!-- Hidden fields for JS alert handling -->
<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">
<input type="hidden" id="operationType" value="<?= htmlspecialchars($operation_type) ?>">

    <div class="container mt-4">
        <h2>Manage Feedback Questions</h2>
        
        <!-- Add Question Button -->
        <div class="mb-4">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                Add New Question
            </button>
        </div>
        
        <!-- Questions List -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0">Existing Questions</h5>
            </div>
            <div class="card-body">
                <?php if ($questions->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Question</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $questions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['question_text']); ?></td>
                                        <td>
                                            <?php 
                                                $type = $row['question_type'];
                                                echo ucfirst(str_replace('_', ' ', $type));
                                                if ($type === 'multiple_choice' && !empty($row['options'])) {
                                                    echo ' (' . count(json_decode($row['options'])) . ' options)';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $row['is_active'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="action-btn <?php echo $row['is_active'] ? 'inactivate-btn' : 'activate-btn'; ?>" onclick="toggleStatus(<?php echo $row['question_id']; ?>)" title="<?php echo $row['is_active'] ? 'Inactivate' : 'Activate'; ?>">
                                                <?php echo $row['is_active'] ? 'Inactivate' : 'Activate'; ?>
                                            </button>
                                            <button class="action-btn edit-btn" onclick="editQuestion(<?php echo $row['question_id']; ?>, '<?php echo addslashes(htmlspecialchars($row['question_text'])); ?>', '<?php echo $row['question_type']; ?>', <?php echo !empty($row['options']) ? "'" . addslashes(str_replace("\n", "\\n", htmlspecialchars($row['options']))) . "'" : 'null'; ?>)" title="Edit">
                                                Edit
                                            </button>
                                            <button class="action-btn delete-btn" onclick="if(confirm('Are you sure you want to delete this question?')) { deleteQuestion(<?php echo $row['question_id']; ?>); }" title="Delete">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No questions found. Add your first question above.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Question Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1" aria-labelledby="editQuestionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editQuestionModalLabel">Edit Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editQuestionForm" method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="question_id" id="edit_question_id">
                        <div class="mb-3">
                            <label for="edit_question_text" class="form-label">Question Text</label>
                            <input type="text" class="form-control" id="edit_question_text" name="edit_question_text" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_question_type" class="form-label">Question Type</label>
                            <select class="form-select" id="edit_question_type" name="edit_question_type" onchange="toggleEditOptionsField()" required>
                                <option value="text">Text Answer</option>
                                <option value="rating">Rating (1-5)</option>
                                <option value="multiple_choice">Multiple Choice</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="editOptionsContainer" style="display: none;">
                            <label for="edit_options" class="form-label">Options (one per line)</label>
                            <textarea class="form-control" id="edit_options" name="edit_options" rows="4"></textarea>
                            <small class="text-muted">Enter each option on a new line</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="update_question" class="btn btn-success">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        function toggleOptionsField() {
            const questionType = document.getElementById('question_type').value;
            const optionsContainer = document.getElementById('optionsContainer');
            
            if (questionType === 'multiple_choice') {
                optionsContainer.style.display = 'block';
                document.getElementById('options').setAttribute('required', 'required');
            } else {
                optionsContainer.style.display = 'none';
                document.getElementById('options').removeAttribute('required');
            }
        }

        function toggleStatus(questionId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'toggle_status';
            
            const questionIdInput = document.createElement('input');
            questionIdInput.type = 'hidden';
            questionIdInput.name = 'question_id';
            questionIdInput.value = questionId;
            
            form.appendChild(actionInput);
            form.appendChild(questionIdInput);
            
            document.body.appendChild(form);
            form.submit();
        }

        function toggleEditOptionsField() {
            const questionType = document.getElementById('edit_question_type').value;
            const editOptionsContainer = document.getElementById('editOptionsContainer');
            
            if (questionType === 'multiple_choice') {
                editOptionsContainer.style.display = 'block';
                document.getElementById('edit_options').setAttribute('required', 'required');
            } else {
                editOptionsContainer.style.display = 'none';
                document.getElementById('edit_options').removeAttribute('required');
            }
        }

        function editQuestion(questionId, questionText, questionType, options) {
            document.getElementById('edit_question_id').value = questionId;
            document.getElementById('edit_question_text').value = questionText;
            document.getElementById('edit_question_type').value = questionType;
            
            if (options) {
                document.getElementById('edit_options').value = options;
                document.getElementById('editOptionsContainer').style.display = 'block';
            } else {
                document.getElementById('edit_options').value = '';
                document.getElementById('editOptionsContainer').style.display = 'none';
            }
            
            // Toggle options field based on question type
            toggleEditOptionsField();
            
            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('editQuestionModal'));
            modal.show();
        }
        
        function deleteQuestion(questionId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_question';
            
            const questionIdInput = document.createElement('input');
            questionIdInput.type = 'hidden';
            questionIdInput.name = 'question_id';
            questionIdInput.value = questionId;
            
            form.appendChild(actionInput);
            form.appendChild(questionIdInput);
            
            document.body.appendChild(form);
            form.submit();
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleOptionsField();
            
            // Handle update status alerts
            const updateStatus = document.getElementById("updateStatus")?.value || "";
            const operationType = document.getElementById("operationType")?.value || "";
            if (updateStatus) {
                setTimeout(() => {
                    switch (updateStatus) {
                        case "success":
                            if (operationType === "add") {
                                alert("✅ Question added successfully!");
                            } else if (operationType === "edit") {
                                alert("✅ Question updated successfully!");
                            } else if (operationType === "delete") {
                                alert("✅ Question deleted successfully!");
                            } else {
                                alert("✅ Operation completed successfully!");
                            }
                            window.location.href = window.location.href;
                            break;
                        case "failed":
                            if (operationType === "add") {
                                alert("❌ Failed to add question. Please try again.");
                            } else if (operationType === "edit") {
                                alert("❌ Failed to update question. Please try again.");
                            } else if (operationType === "delete") {
                                alert("❌ Failed to delete question. Please try again.");
                            } else {
                                alert("❌ Operation failed. Please try again.");
                            }
                            break;
                        case "has_responses":
                            alert("⚠️ Cannot delete question: It has existing responses.");
                            break;
                    }
                }, 150);
            }
            
            // Handle edit button clicks
            document.querySelectorAll('.edit-question-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const questionId = this.dataset.id;
                    const questionText = this.dataset.text;
                    const questionType = this.dataset.type;
                    let options = '';
                    
                    if (this.dataset.options && this.dataset.options.trim() !== '') {
                        try {
                            const parsedOptions = JSON.parse(this.dataset.options);
                            options = Array.isArray(parsedOptions) ? parsedOptions.join('\n') : '';
                        } catch (e) {
                            console.error('Error parsing options:', e);
                            options = '';
                        }
                    }
                    
                    editQuestion(questionId, questionText, questionType, options);
                });
            });
        });
    </script>

    <!-- Add Question Modal -->
    <div class="modal fade" id="addQuestionModal" tabindex="-1" aria-labelledby="addQuestionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addQuestionModalLabel">Add New Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="" id="addQuestionForm">
                        <div class="mb-3">
                            <label for="question_text" class="form-label">Question Text</label>
                            <input type="text" class="form-control" id="question_text" name="question_text" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="question_type" class="form-label">Question Type</label>
                            <select class="form-select" id="question_type" name="question_type" onchange="toggleOptionsField()" required>
                                <option value="text">Text Answer</option>
                                <option value="rating">Rating (1-5)</option>
                                <option value="multiple_choice">Multiple Choice</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="optionsContainer" style="display: none;">
                            <label for="options" class="form-label">Options (one per line)</label>
                            <textarea class="form-control" id="options" name="options" rows="4"></textarea>
                            <small class="text-muted">Enter each option on a new line</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="submit" form="addQuestionForm" name="add_question" class="btn btn-success">Add Question</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
