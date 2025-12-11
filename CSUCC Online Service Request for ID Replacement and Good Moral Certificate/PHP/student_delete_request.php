<?php
require_once "db_connect.php";
session_start();

if (!isset($_SESSION['idNumber'])) {
  header("Location: student_login.php");
  exit();
}

if (isset($_GET['id'])) {
  $id = intval($_GET['id']);
  $stmt = $conn->prepare("DELETE FROM id_requests WHERE id = ? AND idNumber = ?");
  $stmt->bind_param("is", $id, $_SESSION['idNumber']);
  $stmt->execute();
}

header("Location: student_id_request.php?deleted=1");
exit();
?>
