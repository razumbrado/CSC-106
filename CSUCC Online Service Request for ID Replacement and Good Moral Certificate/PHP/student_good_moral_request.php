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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $program = $_POST['program'];
  $yearLevel = $_POST['yearLevel'] ?? null;
  $semester = $_POST['semester'] ?? null;
  $schoolYear = $_POST['schoolYear'] ?? null;
  $yearGraduated = $_POST['yearGraduated'] ?? null;
  $lastSemesterAttended = $_POST['lastSemesterAttended'] ?? null;
  $lastSchoolYearAttended = $_POST['lastSchoolYearAttended'] ?? null;
  $purpose = $_POST['purposeOfRequest'] === 'Others' ? $_POST['otherPurpose'] : $_POST['purposeOfRequest'];
  $dateRequested = date('Y-m-d');
  $note = "Please pay Php75.00 to the Cashier Office.";
  $charges = "75.00";

  $stmt = $conn->prepare("INSERT INTO cert_requests 
    (student_id, firstName, middleName, lastName, program, yearLevel, semester, schoolYear, lastSemesterAttended, lastSchoolYearAttended, yearGraduated, purposeOfRequest, dateRequested, note, charges)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  $stmt->bind_param(
  "sssssssssssssss",
  $student['idNumber'],
  $student['firstName'],
  $student['middleName'],
  $student['lastName'],
  $program,
  $yearLevel,
  $semester,
  $schoolYear,
  $lastSemesterAttended,
  $lastSchoolYearAttended,
  $yearGraduated,
  $purpose,
  $dateRequested,
  $note,
  $charges
);
  $stmt->execute();

  header("Location: student_good_moral_request.php?success=1");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Certificate Request</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" href="../CSS/student_good_moral_request.css">
</head>
<body>

<header>
  <div class="header-text">
    <h1>CSUCC Online Service Request System</h1>
  </div>
</header>

<div class="main-container">
  <aside class="sidebar">
    <div class="user-greeting">
      <p><?php 
          $isFirstLogin = isset($_SESSION['isFirstLogin']) ? $_SESSION['isFirstLogin'] : false;
          echo $isFirstLogin ? 'Welcome' : 'Welcome back';  
      ?>, <strong><?php echo htmlspecialchars($student['firstName']); ?>!</strong></p>
    </div>
    <ul>
      <li><a href="student_home.php"><i class="fas fa-home"></i> Home</a></li>
      <li class="dropdown">
        <a href="#" class="active"><i class="fas fa-clipboard-list"></i> My Requests ▾</a>
        <ul class="dropdown-content">
          <li><a href="student_id_request.php"><i class="fas fa-id-card"></i> ID Request</a></li>
          <li><a href="student_good_moral_request.php" class="active"><i class="fas fa-certificate"></i> Certificate of Good Moral Request</a></li>
        </ul>
      </li>
      <li><a href="student_id_charges.php"><i class="fas fa-receipt"></i> Request Charges</a></li>
      <li><a href="student_account.php"><i class="fas fa-user"></i> Account</a></li>
      <li><a href="student_logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
  </aside>

  <section class="content">
    <h2><i class="fas fa-certificate"></i> Certificate of Good Moral Request</h2>
    <button class="add-request-btn" id="openModal">+ Add Request</button>

    <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
  <div class="notification show">✔ Request submitted successfully!</div>
  <script>
    setTimeout(() => document.querySelector('.notification').classList.remove('show'), 3000);
  </script>
<?php endif; ?>

<?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
  <div class="notification show">✔ Request updated successfully!</div>
  <script>
    setTimeout(() => document.querySelector('.notification').classList.remove('show'), 3000);
  </script>
<?php endif; ?>

    <?php
    $res = $conn->query("SELECT * FROM cert_requests WHERE student_id='$idNumber' ORDER BY id DESC");

if ($res->num_rows === 0) {
  echo "<div class='no-requests-info'>
  <i class='fas fa-info-circle'></i>
  <span>No request yet, please click the button above to make a request.</span>
</div>";
} else {
    while ($row = $res->fetch_assoc()) {
    echo "<div class='request-box'>";
    echo "<p><i class=\"fas fa-id-card\"></i> <strong>ID Number:</strong> {$row['student_id']}</p>";
    echo "<p><i class=\"fas fa-user\"></i> <strong>Name:</strong> {$row['firstName']} {$row['middleName']} {$row['lastName']}</p>";

    $fields = [
        'Program' => ['value' => $row['program'], 'icon' => 'graduation-cap'],
        'Year Level' => ['value' => $row['yearLevel'], 'icon' => 'layer-group'],
        'Year Graduated' => ['value' => $row['yearGraduated'], 'icon' => 'calendar-check'],
        'Purpose' => ['value' => $row['purposeOfRequest'], 'icon' => 'comment'],
        'Date Requested' => ['value' => $row['dateRequested'], 'icon' => 'calendar-day']
    ];

    foreach ($fields as $label => $data) {
        if (!empty($data['value']) && trim($data['value']) !== "") {
            echo "<p><i class=\"fas fa-{$data['icon']}\"></i> <strong>{$label}:</strong> {$data['value']}</p>";
        }
    }

    if (!empty($row['note'])) {
        $noteClass = strpos(strtolower($row['note']), 'released') !== false ? 'released' : '';
        echo "<p class='note-section {$noteClass}'><i class=\"fas fa-info-circle\"></i> <strong>Note: </strong>{$row['note']}</p>";
    }
    
    if (!empty($row['osasNote'])) {
        $noteClass = strpos(strtolower($row['osasNote']), 'released') !== false ? 'released' : '';
        echo "<p class='note-section {$noteClass}'><i class=\"fas fa-info-circle\"></i> <strong>OSAS Note: </strong>{$row['osasNote']}</p>";
    }
    
    // Show release date if status is Released
    if (isset($row['osasStatus']) && strtolower($row['osasStatus']) === 'released' && !empty($row['dateReleased'])) {
        $releaseDate = date('F j, Y', strtotime($row['dateReleased']));
        echo "<p><i class=\"fas fa-calendar-check\"></i> <strong>Date of Release:</strong> {$releaseDate}</p>";
    }

    $status = $row['cashierStatus'] ?? 'Unpaid'; // Default to Unpaid if not set

    // Buttons with icons
    echo "<div class='request-actions'>";
    echo "<button class='view-btn' onclick='viewDetails(" . json_encode($row) . ")'><i class=\"fas fa-eye\"></i> View Details</button>";

    if ($status === 'Paid') {
        echo "<button class='edit-btn disabled' onclick='showCannotEdit()'><i class=\"fas fa-edit\"></i> Edit</button>";
        echo "<button class='delete-btn disabled' onclick='showCannotDelete()'><i class=\"fas fa-trash\"></i> Delete</button>";
    } else {
        echo "<button class='edit-btn' onclick='editRequest(" . json_encode($row) . ")'><i class=\"fas fa-edit\"></i> Edit</button>";
        echo "<button class='delete-btn' onclick='deleteRequest({$row['id']})'><i class=\"fas fa-trash\"></i> Delete</button>";
    }

    echo "</div></div>";
}
}
    ?>
  </section>
</div>
<div class="notification" id="notification" style="display:none;"></div>

<!-- ADD REQUEST MODAL -->
<div class="modal" id="certModal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeModal()">×</button>
    <h3>New Certificate Request</h3>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group"><label>ID Number</label>
          <input type="text" value="<?= $student['idNumber'] ?>" readonly>
        </div>

        <div class="form-group"><label>First Name</label>
          <input type="text" value="<?= $student['firstName'] ?>" readonly>
        </div>

        <div class="form-group"><label>Middle Name</label>
          <input type="text" value="<?= $student['middleName'] ?>" readonly>
        </div>

        <div class="form-group"><label>Last Name</label>
          <input type="text" value="<?= $student['lastName'] ?>" readonly>
        </div>

        <div class="form-group"><label>Program</label>
          <input type="text" name="program" required>
        </div>

        <div class="form-group"><label>Year Level</label>
          <select name="yearLevel">
            <option value="">-- Select Year Level --</option>
            <option value="First Year">First Year</option>
            <option value="Second Year">Second Year</option>
            <option value="Third Year">Third Year</option>
            <option value="Fourth Year">Fourth Year</option>
          </select>
        </div>

        <div class="form-group">
          <label>Semester Admitted</label>
          <select name="semester">
            <option value="">-- Select Semester --</option>
            <option value="First Semester">First Semester</option>
            <option value="Second Semester">Second Semester</option>
          </select>
        </div>

        <div class="form-group">
          <label>School Year Admitted</label>
          <input type="text" name="schoolYear" placeholder="xxxx-xxxx">
        </div>

        <div class="form-group"><label>Year Graduated</label>
          <input type="text" name="yearGraduated" placeholder="xxxx-xxxx">
        </div>

        <div class="form-group">
          <label>Last Semester Attended</label>
          <select name="lastSemesterAttended">
            <option value="">-- Select Semester --</option>
            <option value="First Semester">First Semester</option>
            <option value="Second Semester">Second Semester</option>
          </select>
        </div>

        <div class="form-group">
          <label>Last School Year Attended</label>
          <input type="text" name="lastSchoolYearAttended" placeholder="xxxx-xxxx">
        </div>

        <div class="form-group">
          <label>Purpose of Request</label>
          <select name="purposeOfRequest" id="purpose" required>
            <option value="">-- Select Purpose --</option>
            <option value="Realease of Official Transcript of Records">Realease of Official Transcript of Records</option>
            <option value="Transfer Credentials">Transfer Credentials</option>
            <option value="Licensure Examination">Licensure Examination</option>
            <option value="Graduate, medical, law school application">Graduate, medical, law school application</option>
            <option value="Scholarship Application">Scholarship Application</option>
            <option value="Employment Application">Employment Application</option>
            <option value="Others">Others</option>
          </select>
        </div>

        <div class="form-group" id="otherPurposeGroup" style="display:none;">
          <label>Specify Other Purpose</label>
          <input type="text" name="otherPurpose">
        </div>

        <div class="form-group">
          <label>Date Requested</label>
          <input type="date" name="dateRequested" value="<?= date('Y-m-d') ?>" readonly required>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="add-request-btn">Submit</button>
      </div>
    </form>
  </div>
</div>



<div class="modal" id="viewModal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeAnyModal('viewModal')">×</button>
    <h3>Request Details</h3>
    <div id="viewDetailsContent"></div>
  </div>
</div>

<div class="modal" id="editModal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeAnyModal('editModal')">×</button>
    <h3>Edit Certificate Request</h3>
    <form id="editForm" method="POST" action="student_cert_request_edit.php">
      <input type="hidden" name="edit_id" id="edit_id">
      <div class="form-grid">
        <div class="form-group">
          <label>Program</label>
          <input type="text" name="program" id="edit_program" required>
        </div>
        <div class="form-group">
  <label>Year Level</label>
  <select name="yearLevel" id="edit_yearLevel">
    <option value="">-- Select Year Level --</option>
    <option value="First Year">First Year</option>
    <option value="Second Year">Second Year</option>
    <option value="Third Year">Third Year</option>
    <option value="Fourth Year">Fourth Year</option>
  </select>
</div>

<div class="form-group">
  <label>Semester Admitted</label>
  <select name="semester" id="edit_semester">
    <option value="">-- Select Semester --</option>
    <option value="First Semester">First Semester</option>
    <option value="Second Semester">Second Semester</option>
  </select>
</div>

<div class="form-group">
  <label>School Year Admitted</label>
  <input type="text" name="schoolYear" id="edit_schoolYear">
</div>

<div class="form-group">
  <label>Year Graduated</label>
  <input type="text" name="yearGraduated" id="edit_yearGraduated">
</div>

<div class="form-group">
  <label>Last Semester Attended</label>
  <select name="lastSemesterAttended" id="edit_lastSemesterAttended">
    <option value="">-- Select Semester --</option>
    <option value="First Semester">First Semester</option>
    <option value="Second Semester">Second Semester</option>
  </select>
</div>

<div class="form-group">
  <label>Last School Year Attended</label>
  <input type="text" name="lastSchoolYearAttended" id="edit_lastSchoolYearAttended">
</div>

<div class="form-group">
  <label>Purpose of Request</label>
  <select name="purposeOfRequest" id="edit_purposeOfRequest">
    <option value="Realease of Official Transcript of Records">Realease of Official Transcript of Records</option>
    <option value="Transfer Credentials">Transfer Credentials</option>
    <option value="Licensure Examination">Licensure Examination</option>
    <option value="Graduate, medical, law school application">Graduate, medical, law school application</option>
    <option value="Scholarship Application">Scholarship Application</option>
    <option value="Employment Application">Employment Application</option>
    <option value="Others">Others</option>
  </select>
</div>
<div class="form-group" id="edit_otherPurposeGroup" style="display:none;">
  <label>Specify Other Purpose</label>
  <input type="text" name="otherPurpose" id="edit_otherPurpose">
</div>

      </div>
      <div class="form-actions">
        <button type="submit" class="add-request-btn">Save Changes</button>
      </div>
    </form>
  </div>
</div>


<footer>
  <p>&copy; 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
</footer>

<script>
const modal = document.getElementById("certModal");
document.getElementById("openModal").addEventListener("click", () => modal.style.display = "flex");
function closeModal() { modal.style.display = "none"; }


document.getElementById("purpose").addEventListener("change", function() {
  document.getElementById("otherPurposeGroup").style.display = this.value === "Others" ? "block" : "none";
});

function viewDetails(data) {
  // Format date
  const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
  };

  // Only show Middle Name if it exists
  const middleNameHTML = data.middleName && data.middleName.trim() !== ""
    ? `
      <div class="detail-item">
        <i class="fas fa-user"></i>
        <div class="detail-content">
          <strong>Middle Name:</strong>
          <span>${data.middleName}</span>
        </div>
      </div>
    `
    : "";

  let html = `
    <div class="details-grid">
      <div class="detail-item">
        <i class="fas fa-id-card"></i>
        <div class="detail-content">
          <strong>ID Number:</strong>
          <span>${data.student_id || 'N/A'}</span>
        </div>
      </div>
      <div class="detail-item">
        <i class="fas fa-user"></i>
        <div class="detail-content">
          <strong>First Name:</strong>
          <span>${data.firstName || 'N/A'}</span>
        </div>
      </div>
      ${middleNameHTML}
      <div class="detail-item">
        <i class="fas fa-user"></i>
        <div class="detail-content">
          <strong>Last Name:</strong>
          <span>${data.lastName || 'N/A'}</span>
        </div>
      </div>
      <div class="detail-item">
        <i class="fas fa-graduation-cap"></i>
        <div class="detail-content">
          <strong>Program:</strong>
          <span>${data.program || 'N/A'}</span>
        </div>
      </div>
      ${data.yearLevel ? `
      <div class="detail-item">
        <i class="fas fa-layer-group"></i>
        <div class="detail-content">
          <strong>Year Level:</strong>
          <span>${data.yearLevel}</span>
        </div>
      </div>` : ''}
      ${data.semester ? `
      <div class="detail-item">
        <i class="fas fa-calendar-week"></i>
        <div class="detail-content">
          <strong>Semester:</strong>
          <span>${data.semester}</span>
        </div>
      </div>` : ''}
      ${data.schoolYear ? `
      <div class="detail-item">
        <i class="fas fa-calendar-alt"></i>
        <div class="detail-content">
          <strong>School Year:</strong>
          <span>${data.schoolYear}</span>
        </div>
      </div>` : ''}
      ${data.yearGraduated ? `
      <div class="detail-item">
        <i class="fas fa-graduation-cap"></i>
        <div class="detail-content">
          <strong>Year Graduated:</strong>
          <span>${data.yearGraduated}</span>
        </div>
      </div>` : ''}
      ${data.lastSemesterAttended ? `
      <div class="detail-item">
        <i class="fas fa-calendar"></i>
        <div class="detail-content">
          <strong>Last Semester Attended:</strong>
          <span>${data.lastSemesterAttended}</span>
        </div>
      </div>` : ''}
      ${data.lastSchoolYearAttended ? `
      <div class="detail-item">
        <i class="fas fa-calendar-alt"></i>
        <div class="detail-content">
          <strong>Last School Year:</strong>
          <span>${data.lastSchoolYearAttended}</span>
        </div>
      </div>` : ''}
      <div class="detail-item">
        <i class="fas fa-comment"></i>
        <div class="detail-content">
          <strong>Purpose:</strong>
          <span>${data.purposeOfRequest || 'N/A'}</span>
        </div>
      </div>
      <div class="detail-item">
        <i class="far fa-calendar-alt"></i>
        <div class="detail-content">
          <strong>Date Requested:</strong>
          <span>${formatDate(data.dateRequested)}</span>
        </div>
      </div>
    </div>
  `;
  

  document.getElementById('viewDetailsContent').innerHTML = html;
  document.getElementById('viewModal').style.display = 'flex';
}


function editRequest(data) {
  document.getElementById('edit_id').value = data.id;
  document.getElementById('edit_program').value = data.program;

  const fields = [
    { id: 'edit_yearLevel', value: data.yearLevel },
    { id: 'edit_semester', value: data.semester },
    { id: 'edit_schoolYear', value: data.schoolYear },
    { id: 'edit_yearGraduated', value: data.yearGraduated },
    { id: 'edit_lastSemesterAttended', value: data.lastSemesterAttended },
    { id: 'edit_lastSchoolYearAttended', value: data.lastSchoolYearAttended }
  ];

  fields.forEach(field => {
    const el = document.getElementById(field.id);
    const wrapper = el.closest('.form-group');

    if (field.value && field.value.trim() !== "") {
      el.value = field.value;
      wrapper.style.display = "block";
    } else {
      el.value = "";
      wrapper.style.display = "none"; // ✅ Hide form-group
    }
  });

  // Purpose dropdown handling
  const purposeSelect = document.getElementById("edit_purposeOfRequest");
  const otherBox = document.getElementById("edit_otherPurposeGroup");
  const otherInput = document.getElementById("edit_otherPurpose");

  if (
    data.purposeOfRequest !== "Realease of Official Transcript of Records" &&
    data.purposeOfRequest !== "Transfer Credentials" &&
    data.purposeOfRequest !== "Licensure Examination" &&
    data.purposeOfRequest !== "Graduate, medical, law school application" &&
    data.purposeOfRequest !== "Scholarship Application" &&
    data.purposeOfRequest !== "Employment Application"
  ) {
    purposeSelect.value = "Others";
    otherBox.style.display = "block";
    otherInput.value = data.purposeOfRequest;
  } else {
    purposeSelect.value = data.purposeOfRequest;
    otherBox.style.display = "none";
    otherInput.value = "";
  }

  document.getElementById('editModal').style.display = 'flex';
}

document.getElementById("edit_purposeOfRequest").addEventListener("change", function () {
  const otherBox = document.getElementById("edit_otherPurposeGroup");
  const otherInput = document.getElementById("edit_otherPurpose");

  if (this.value === "Others") {
    otherBox.style.display = "block";
  } else {
    otherBox.style.display = "none";
    otherInput.value = "";
  }
});


function deleteRequest(id) {
  if (confirm('Are you sure you want to delete this request?')) {
    window.location.href = 'student_cert_request_delete.php?id=' + id;
  }
}

function closeAnyModal(id) {
  document.getElementById(id).style.display = 'none';
}

// ✅ Sidebar dropdown toggle + auto-close when clicking outside
document.addEventListener("DOMContentLoaded", function () {
  const dropdownLink = document.querySelector(".sidebar .dropdown > a");
  const dropdownContent = document.querySelector(".sidebar .dropdown-content");

  dropdownLink.addEventListener("click", function (e) {
    e.preventDefault();
    e.stopPropagation();
    dropdownContent.style.display =
      dropdownContent.style.display === "flex" ? "none" : "flex";
  });

  // ✅ Close dropdown if user clicks anywhere outside
  document.addEventListener("click", function (e) {
    if (
      !dropdownLink.contains(e.target) &&
      !dropdownContent.contains(e.target)
    ) {
      dropdownContent.style.display = "none";
    }
  });
});

document.addEventListener("DOMContentLoaded", function() {
  const notification = document.querySelector('.notification.show');

  if (notification) {
    // Auto-hide notification after 3 seconds
    setTimeout(() => {
      notification.classList.remove('show');

      // Remove 'success' or 'updated' from URL
      const url = new URL(window.location);
      url.searchParams.delete('success');
      url.searchParams.delete('updated');
      window.history.replaceState({}, '', url);
    }, 3000);
  }
});

function showNotification(message, type="error") {
    const notif = document.getElementById("notification");
    notif.textContent = message;
    notif.className = 'notification show ' + type; // optional class for styling
    notif.style.display = 'block';
    setTimeout(() => {
        notif.style.display = 'none';
    }, 3000);
}

function showCannotEdit() {
    showNotification("⚠ Cannot edit this request. Payment has already been made.");
}

function showCannotDelete() {
    showNotification("⚠ Cannot delete this request. Payment has already been made.");
}

</script>
</body>
</html>
