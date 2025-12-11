<?php
require_once "db_connect.php";
session_start();

if (!isset($_SESSION['username'])) {
  echo "failed";
  exit();
}

$username = $_SESSION['username'];

$new_first = trim($_POST['first_name']);
$new_last = trim($_POST['last_name']);
$new_email = trim($_POST['email']);
$new_username = trim($_POST['username']);
$new_password = trim($_POST['password']);

if (empty($new_username)) {
  echo "empty_username";
  exit();
}

if (!empty($new_password)) {
  $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
  $update = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, username=?, password=? WHERE username=?");
  $update->bind_param("ssssss", $new_first, $new_last, $new_email, $new_username, $hashed_password, $username);
} else {
  $update = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, username=? WHERE username=?");
  $update->bind_param("sssss", $new_first, $new_last, $new_email, $new_username, $username);
}

if ($update->execute()) {
  $_SESSION['username'] = $new_username;
  echo "success";
} else {
  echo "failed";
}

$update->close();
$conn->close();
?>
