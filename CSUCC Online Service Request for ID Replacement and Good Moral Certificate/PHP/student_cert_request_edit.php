<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['idNumber'])) {
  header("Location: student_login.php");
  exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $id = $_POST['edit_id'];
    $program = $_POST['program'];
    $yearLevel = $_POST['yearLevel'] ?? null;
    $semester = $_POST['semester'] ?? null;
    $schoolYear = $_POST['schoolYear'] ?? null;
    $yearGraduated = $_POST['yearGraduated'] ?? null;
    $lastSemesterAttended = $_POST['lastSemesterAttended'] ?? null;
    $lastSchoolYearAttended = $_POST['lastSchoolYearAttended'] ?? null;

    // Purpose logic
    $purpose = ($_POST['purposeOfRequest'] === 'Others') 
        ? $_POST['otherPurpose'] 
        : $_POST['purposeOfRequest'];

    $stmt = $conn->prepare("
        UPDATE cert_requests SET 
            program=?, 
            yearLevel=?, 
            semester=?, 
            schoolYear=?, 
            yearGraduated=?, 
            lastSemesterAttended=?, 
            lastSchoolYearAttended=?, 
            purposeOfRequest=? 
        WHERE id=?
    ");

    $stmt->bind_param(
        "ssssssssi",
        $program,
        $yearLevel,
        $semester,
        $schoolYear,
        $yearGraduated,
        $lastSemesterAttended,
        $lastSchoolYearAttended,
        $purpose,
        $id
    );

    $stmt->execute();

    header("Location: student_good_moral_request.php?updated=1");
    exit();
}
?>
