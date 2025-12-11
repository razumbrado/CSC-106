<?php
$tabSessionID = $_GET['tabSessionID'] ?? 'default_tab';
session_name("STUDENTSESSION_" . $tabSessionID);
session_start();
session_unset();
session_destroy();
header("Location: student_login.php");
exit();
?>
