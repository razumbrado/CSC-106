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

// Handle form submission (Add Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $applicationDate = $_POST['applicationDate'];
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

  $stmt = $conn->prepare("INSERT INTO id_requests 
    (idNumber, firstName, lastName, middleName, sex, applicationDate, schoolYear, semester, program, yearLevel, typeOfRequest, reason, note)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  $stmt->bind_param(
    "sssssssssssss",
    $student['idNumber'],
    $student['firstName'],
    $student['lastName'],
    $student['middleName'],
    $student['sex'],
    $applicationDate,
    $schoolYear,
    $semester,
    $program,
    $yearLevel,
    $typeOfRequest,
    $reason,
    $note
  );
  $stmt->execute();

  // ✅ Prevent form resubmission on refresh
  header("Location: student_id_request.php?success=1");
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ID Request</title>
  <link rel="stylesheet" href="../CSS/student_id_request.css">
</head>
<body>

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

<div class="main-container">
  <aside class="sidebar">
    <ul>
      <li><a href="student_home.php">Home</a></li>
      <li><a href="student_id_request.php" class="active">ID Request</a></li>
      <li><a href="student_id_charges.php">ID Charges</a></li>
      <li class="dropdown">
        <a href="#">Other Request ▾</a>
        <ul class="dropdown-content">
          <li><a href="student_report_issue.php">Portal and LMS Report issues</a></li>
        </ul>
      </li>
      <li><a href="student_account.php">Account</a></li>
    </ul>
  </aside>

  <section class="content">
    <h2>ID Request</h2>

    

    <button class="add-request-btn" id="openModalBtn">+ Add Request</button>

    <?php
    $res = $conn->query("SELECT * FROM id_requests WHERE idNumber='{$student['idNumber']}' ORDER BY id DESC");
    while ($row = $res->fetch_assoc()) {
      echo "
      <div class='request-box'>
        <p><strong>ID Number:</strong> {$row['idNumber']}</p>
        <p><strong>Name:</strong> {$row['firstName']} {$row['lastName']}</p>
        <p><strong>Type of Request:</strong> {$row['typeOfRequest']}</p>
        <p><strong>Reason:</strong> {$row['reason']}</p>
        <p><strong>Application Date:</strong> {$row['applicationDate']}</p>

        <p><br><strong>Note:</strong> {$row['note']}</p>
        <div class='request-actions'>
          <button class='view-btn' onclick='viewDetails(".json_encode($row).")'>View Details</button>
          <button class='edit-btn' onclick='openEditModal(".json_encode($row).")'>Edit</button>
          <button class='delete-btn' onclick='confirmDelete(".json_encode($row['id']).")'>Delete</button>
        </div>
      </div>";
    }
    ?>
  </section>
</div>

<!-- ADD REQUEST MODAL -->
<div class="modal" id="addRequestModal">
<div class="modal-content">
  <button class="close-btn" id="closeModalBtn">X</button>
  <h3>New ID Request</h3>

  <form method="POST" class="request-form">
    <div class="form-grid">

      <div class="form-group">
        <label>ID Number</label>
        <input type="text" name="idNumber" value="<?= $student['idNumber'] ?>" readonly>
      </div>

      <div class="form-group">
        <label>Last Name</label>
        <input type="text" value="<?= $student['lastName'] ?>" readonly>
      </div>

      <div class="form-group">
        <label>First Name</label>
        <input type="text" value="<?= $student['firstName'] ?>" readonly>
      </div>

      <div class="form-group">
        <label>Middle Name</label>
        <input type="text" value="<?= $student['middleName'] ?>" readonly>
      </div>

      <div class="form-group">
        <label>Sex</label>
        <input type="text" value="<?= $student['sex'] ?>" readonly>
      </div>

      <div class="form-group">
        <label>Application Date</label>
        <input type="date" name="applicationDate" required>
      </div>

      <div class="form-group">
        <label>School Year</label>
        <input type="text" name="schoolYear"  required>
      </div>

      <div class="form-group">
        <label>Semester</label>
        <select name="semester" required>
          <option value="">Select</option>
          <option>1st Semester</option>
          <option>2nd Semester</option>
        </select>
      </div>

      <div class="form-group">
        <label>Program</label>
        <input type="text" name="program" required>
      </div>

      <div class="form-group">
        <label>Year Level</label>
        <select name="yearLevel" required>
          <option value="">Select</option>
          <option>1st Year</option>
          <option>2nd Year</option>
          <option>3rd Year</option>
          <option>4th Year</option>
        </select>
      </div>

      <div class="form-group">
        <label>Type of Request</label>
        <select name="typeOfRequest" required>
          <option value="">Select</option>
          <option>New ID</option>
          <option>Temporary ID</option>
          <option>Replacement of ID</option>
          <option>Reprinting of ID</option>
        </select>
      </div>

      <div class="form-group">
        <label>Reason/s of Request</label>
        <select name="reason" required>
          <option value="">Select</option>
          <option>Lost ID</option>
          <option>Misplaced ID</option>
          <option>Damaged ID</option>
          <option>Defaced/faded prints</option>
          <option>Incorrect Entry</option>
        </select>
      </div>

    </div>

    <div class="form-actions">
      <button type="submit" class="add-request-btn">Submit</button>
    </div>
  </form>
</div>
</div>

<!-- EDIT REQUEST MODAL -->
<div class="modal" id="editRequestModal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeEditModal()">×</button>
    <h3>Edit ID Request</h3>

    <form method="POST" action="student_edit_request.php" id="editRequestForm">
      <input type="hidden" name="edit_id" id="edit_id">

      <div class="form-grid">
        <div class="form-group">
          <label>School Year</label>
          <input type="text" name="schoolYear" id="edit_schoolYear" required>
        </div>

        <div class="form-group">
          <label>Semester</label>
          <select name="semester" id="edit_semester" required>
            <option value="">Select</option>
            <option>1st Semester</option>
            <option>2nd Semester</option>
          </select>
        </div>

        <div class="form-group">
          <label>Program</label>
          <input type="text" name="program" id="edit_program" required>
        </div>

        <div class="form-group">
          <label>Year Level</label>
          <select name="yearLevel" id="edit_yearLevel" required>
            <option value="">Select</option>
            <option>1st Year</option>
            <option>2nd Year</option>
            <option>3rd Year</option>
            <option>4th Year</option>
          </select>
        </div>

        <div class="form-group">
          <label>Type of Request</label>
          <select name="typeOfRequest" id="edit_typeOfRequest" required>
            <option>New ID</option>
            <option>Temporary ID</option>
            <option>Replacement of ID</option>
            <option>Reprinting of ID</option>
          </select>
        </div>

        <div class="form-group">
          <label>Reason</label>
          <select name="reason" id="edit_reason" required>
            <option>Lost ID</option>
            <option>Misplaced ID</option>
            <option>Damaged ID</option>
            <option>Defaced/faded prints</option>
            <option>Incorrect Entry</option>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="save-btn">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<footer>
    <p>&copy; 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>

<!-- VIEW DETAILS MODAL -->
<div class="modal" id="viewModal">
  <div class="modal-content view-modal">
    <button class="close-btn" onclick="closeViewModal()">×</button>
    <h3>Request Details</h3>
    <div id="requestDetails" class="details-container"></div>
  </div>
</div>

<script src="../JS/student_id_request.js"></script>

</body>
</html>
