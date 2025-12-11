<?php
header('Content-Type: application/json');
include "db_connect.php";

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$studentId = isset($data['studentId']) ? intval($data['studentId']) : 0;
$newPassword = isset($data['newPassword']) ? trim($data['newPassword']) : '';

if ($studentId <= 0 || empty($newPassword)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit();
}

if (strlen($newPassword) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
    exit();
}

// Hash the new password
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password in database
$stmt = $conn->prepare("UPDATE students SET password = ? WHERE idNumber = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database query failed']);
    exit();
}

$stmt->bind_param('ss', $hashedPassword, $studentId);
$result = $stmt->execute();

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to reset password']);
}

$stmt->close();
$conn->close();
?>
