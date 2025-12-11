<?php
header('Content-Type: application/json');
include "db_connect.php";

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$studentId = isset($data['studentId']) ? trim($data['studentId']) : '';
$userAnswers = isset($data['answers']) ? $data['answers'] : [];

if (empty($studentId) || empty($userAnswers)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit();
}

// Get student's security questions and answers from database
$stmt = $conn->prepare("SELECT answer1, answer2, answer3 FROM students WHERE idNumber = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database query failed']);
    exit();
}

$stmt->bind_param('s', $studentId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit();
}

$student = $result->fetch_assoc();
$correctAnswers = [$student['answer1'], $student['answer2'], $student['answer3']];

// Verify each answer
$correctCount = 0;
$incorrectAnswers = [];

for ($i = 0; $i < 3; $i++) {
    $userAnswer = isset($userAnswers[$i]) ? trim($userAnswers[$i]) : '';
    $correctAnswer = $correctAnswers[$i];
    
    if (empty($correctAnswer)) {
        continue; // Skip empty questions
    }
    
    // Check if answer is hashed (starts with $2y$) or plain text
    $isCorrect = false;
    if (strpos($correctAnswer, '$2y$') === 0) {
        // Hashed answer - use password_verify
        $isCorrect = password_verify($userAnswer, $correctAnswer);
    } else {
        // Plain text answer - case insensitive comparison
        $isCorrect = strtolower($userAnswer) === strtolower($correctAnswer);
    }
    
    if ($isCorrect) {
        $correctCount++;
    } else {
        $incorrectAnswers[] = $i; // Store index of incorrect answer
    }
}

// Require at least 2 correct answers
$allCorrect = $correctCount >= 2;

if ($allCorrect) {
    echo json_encode(['success' => true, 'message' => 'Answers verified successfully']);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'At least 2 correct answers are required',
        'incorrectAnswers' => $incorrectAnswers
    ]);
}

$stmt->close();
$conn->close();
?>
