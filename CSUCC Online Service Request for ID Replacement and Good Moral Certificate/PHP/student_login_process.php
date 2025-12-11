<?php
header("Content-Type: application/json");
include "db_connect.php";

$data = json_decode(file_get_contents("php://input"), true);
$idNumber = $data['idNumber'] ?? '';
$password = $data['password'] ?? '';

if (empty($idNumber) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Please fill in all fields."]);
    exit;
}

$sql = "SELECT * FROM students WHERE idNumber = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $idNumber);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();

    // Verify hashed password
    if (password_verify($password, $row['password'])) {
        session_start();
        $_SESSION['idNumber'] = $row['idNumber'];
        $_SESSION['studentName'] = $row['firstName'] . " " . $row['lastName'];

        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Incorrect ID number or password."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Incorrect ID number or password."]);
}

$stmt->close();
$conn->close();
?>
