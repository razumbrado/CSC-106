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
  <link rel="stylesheet" href="../CSS/student_home.css">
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
          <li><a href="student_home.php" class="active">Home</a></li>
          <li><a href="student_id_request.php">ID Request</a></li>
          <li><a href="student_id_charges.php">ID Charges</a></li>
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
<section class="content">
<h2>Requesting ID Guidelines</h2>


<!-- Steps: at least 5 bordered boxes with arrows pointing to them -->
<div class="steps-wrapper" aria-label="Step-by-step guide">
<div class="steps">


<div class="step" id="step-1">
<div class="badge">1</div>
<h3>Step 1 — Open the ID Request</h3>
<p>Fill up the form with your information.</p>
</div>


<div class="step" id="step-2">
<div class="badge">2</div>
<h3>Step 2 — Choose ID Request Type</h3>
<p>Select the appropriate <strong>ID request type</strong> (e.g., <em>Replacement ID</em>) and <strong>reason of request</strong> (e.g., <em>Lost ID</em>).</p>
</div>


<div class="step" id="step-3">
<div class="badge">3</div>
<h3>Step 3 — Submit requirement</h3>
<p>If you have lost your ID, please submit a <strong>notarized Affidavit of Loss</strong> to the <strong>OSAS Office</strong>.
<br> Otherwise, kindly surrender your <strong>existing ID</strong>. <br><br> Please be reminded that this step should be done after creating and submitting your ID request form.</p>
</div>


<div class="step" id="step-4">
<div class="badge">4</div>
<h3>Step 4 — Payment</h3>
<p>Once your ID request has been approved, you may proceed to the <strong>Cashier’s Office</strong> to pay the <strong>required ID fee</strong>.</p>
</div>


<div class="step" id="step-5">
<div class="badge">5</div>
<h3>Step 5 — ID Production</h3>
<p>After payment, the <strong>ID Production Team</strong> will automatically receive your <strong>ID request form</strong> for processing. You must fill up a form again for information/s needing update.</p>
</div>


<div class="step" id="step-6">
<div class="badge">6</div>
<h3>Step 6 — ID Release</h3>
<p>You may now <strong>track the status of your new ID</strong> — from processing up to the day of release — at the <strong>MIS Office</strong>.</p>
</div>


</div>
</div>


</section>
  </div>

  <!-- FOOTER -->
  <footer>
    <p>&copy; 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>
</body>
</html>
