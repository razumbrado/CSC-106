<?php
require_once "db_connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = $_POST['edit_id'];
  $schoolYear = $_POST['schoolYear'];
  $semester = $_POST['semester'];
  $program = $_POST['program'];
  $yearLevel = $_POST['yearLevel'];
  $typeOfRequest = $_POST['typeOfRequest'];
  $reason = $_POST['reason'];

  if ($reason === "Lost ID") {
    $note = "Please submit a notarized Affidavit of Loss to the OSAS Office.";
  } else {
    $note = "Kindly surrender your existing ID.";
  }

  $stmt = $conn->prepare("UPDATE id_requests 
    SET schoolYear=?, semester=?, program=?, yearLevel=?, typeOfRequest=?, reason=?, note=?
    WHERE id=?");
  $stmt->bind_param("sssssssi", $schoolYear, $semester, $program, $yearLevel, $typeOfRequest, $reason, $note, $id);
  $stmt->execute();

  header("Location: student_id_request.php?updated=1");
  exit();
}
?>
