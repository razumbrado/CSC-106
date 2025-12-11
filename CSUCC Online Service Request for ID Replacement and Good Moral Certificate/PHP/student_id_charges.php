<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['idNumber'])) {
  header("Location: student_login.php");
  exit();
}

$idNumber = $_SESSION['idNumber'];

// Fetch student info
$stmt = $conn->prepare("SELECT * FROM students WHERE idNumber=?");
$stmt->bind_param("s", $idNumber);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=devicegraphics-per-pixel-ratio">
  <title>CSU Cabadbaran Online Service Request - Dashboard</title>
  <link rel="stylesheet" href="../CSS/student_id_charges.css">
</html>
</head>
<body>
  <!-- HEADER -->
  <header>
    <div class="header-center">
      <div class="header-text">
        <h1>CSUCC Online Service Request System</h1>
    </div>
    </div>
    <div class="header-right">
      <a href="student_logout.php" class="logout-btn">Logout</a>
    </div>
  </header>

  <!-- MAIN CONTAINER -->
  <div class="main-container">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <nav>
        <ul>
          <li><a href="student_home.php">Home</a></li>
          <li><a href="student_id_request.php">ID Request</a></li>
          <li><a href="student_id_charges.php" class="active">ID Charges</a></li>
          <li class="dropdown">
            <a href="#">Other Request ▾</a>
            <ul class="dropdown-content">
              <li><a href="student_report_issue.php">Portal and LMS Report issues</a></li>
            </ul>
          </li>
          <li><a href="student_account.php">Account</a></li>
        </ul>
      </nav>
    </aside>
    <!-- CONTENT AREA -->
    <div class="content">
  <h2>CSU Service Charges</h2>

  <div class="box-container">
    <!-- Box 1 -->
    <div class="box">
      <h3>Temporary ID</h3>
      <p>Charge: <strong>₱50.00</strong></p>
    </div>

    <!-- Box 2 -->
    <div class="box">
      <h3>Lost ID</h3>
      <div class="charge-row">
        <p>First instance</p>
        <p>Charge: <strong>₱115.00</strong></p>
      </div>
      <div class="charge-row">
        <p>Second instance</p>
        <p>Charge: <strong>₱300.00</strong></p>
      </div>
      <div class="charge-row">
        <p>Third instance</p>
        <p>Charge: <strong>₱450.00</strong></p>
      </div>
    </div>

    <!-- Box 3 -->
    <div class="box">
      <h3>Damaged ID</h3>
      <div class="charge-row">
        <p>Improper handling</p>
        <p>Charge: <strong>₱200.00</strong></p>
      </div>
      <div class="charge-row">
        <p>Normal wear and tear</p>
        <p>Charge: <strong>₱150.00</strong></p>
      </div>
    </div>
  </div>
</div>

    </div>

  <!-- FOOTER -->
  <footer>
    <p>&copy; 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>
</body>
</html>
