<?php
require_once "db_connect.php";

if (isset($_GET['id'])) {
  $id = $_GET['id'];
  $stmt = $conn->prepare("DELETE FROM cert_requests WHERE id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
}

header("Location: student_good_moral_request.php?success=delete");
exit();
?>
