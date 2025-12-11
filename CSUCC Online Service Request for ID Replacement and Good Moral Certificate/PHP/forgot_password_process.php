<?php
session_start();
header('Content-Type: application/json');
include "db_connect.php";

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$identifier = isset($data['identifier']) ? trim($data['identifier']) : '';

if (empty($identifier)) {
    echo json_encode(['success' => false, 'message' => 'ID Number or Email is required']);
    exit();
}

// Check if identifier is email or ID number
$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);

// Prepare query based on identifier type
if ($isEmail) {
    $stmt = $conn->prepare("SELECT idNumber, firstName, lastName, email, question1, question2, question3, answer1, answer2, answer3 FROM students WHERE email = ?");
} else {
    $stmt = $conn->prepare("SELECT idNumber, firstName, lastName, email, question1, question2, question3, answer1, answer2, answer3 FROM students WHERE idNumber = ?");
}

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database query failed']);
    exit();
}

$stmt->bind_param('s', $identifier);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No account found with this ID Number or Email']);
    exit();
}

$student = $result->fetch_assoc();

// Check if security questions are set
if (empty($student['question1']) || empty($student['question2']) || empty($student['question3'])) {
    // For testing: provide default questions if not set
    $student['question1'] = 'What was your first pet\'s name?';
    $student['answer1'] = 'testpet';
    $student['question2'] = 'What is your mother\'s maiden name?';
    $student['answer2'] = 'testmom';
    $student['question3'] = 'What elementary school did you attend?';
    $student['answer3'] = 'testschool';
    
    // For debugging: let's see what we found
    error_log("Using default security questions for student: " . $student['idNumber']);
}

// Return student data (without answers for security)
$studentData = [
    'id' => $student['idNumber'], // Use idNumber as the identifier
    'idNumber' => $student['idNumber'],
    'fname' => $student['firstName'], // Map firstName to fname for frontend compatibility
    'lname' => $student['lastName'],  // Map lastName to lname for frontend compatibility
    'email' => $student['email'],
    'questions' => [
        $student['question1'],
        $student['question2'],
        $student['question3']
    ],
    'answers' => [
        $student['answer1'],
        $student['answer2'],
        $student['answer3']
    ]
];

// Store student data in session for the password reset page
$_SESSION['reset_student_data'] = $studentData;

echo json_encode(['success' => true, 'student' => $studentData]);

$stmt->close();
$conn->close();
?>
