<?php
require_once "db_connect.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'ID_Production') {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Get user ID
$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$processed_by = $user['id'];
$userStmt->close();

$update_status = "";

// ✅ Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $id = $_POST['id'];
  $idprod_status = $_POST['idprod_status'];
  $idprod_note = $_POST['idprod_note'] ?? '';
  $dateOfRelease = !empty($_POST['dateOfRelease']) ? $_POST['dateOfRelease'] : NULL;

  // 🟨 Clear date if status is not yet for release/released
if (in_array(strtolower($idprod_status), ['pending', 'processing', 'printing'])) {
    $dateOfRelease = NULL;
}


  // 🟩 Update ID Production status and note
// 🟩 Update ID Production status and note
$update = $conn->prepare("
  UPDATE id_requests 
  SET idprod_status = ?, idprod_note = ?, processed_by = ?, dateOfRelease = ?
  WHERE id = ?
");
$update->bind_param("ssisi", $idprod_status, $idprod_note, $processed_by, $dateOfRelease, $id);
$update_status = $update->execute() ? "success" : "failed";
$update->close();

// 🟩 Update student's visible note based on status
if ($update_status === "success") {
  $studentNote = "";

  switch (strtolower($idprod_status)) {
    case "processing":
      $studentNote = "Your ID is being processed.";
      break;
    case "printing":
      $studentNote = "Your ID is being printed.";
      break;
    case "ready for release":
      $studentNote = "Your ID is ready for release.";
      break;
    case "released":
      $studentNote = "Your ID has been released.";
      break;
    case "pending":
    default:
      // 🔄 When returned to Pending, restore Cashier note (if Paid)
      $checkPaid = $conn->prepare("SELECT cashier_status FROM id_requests WHERE id = ?");
      $checkPaid->bind_param("i", $id);
      $checkPaid->execute();
      $checkPaid->bind_result($cashierStatus);
      $checkPaid->fetch();
      $checkPaid->close();

      if (strtolower($cashierStatus) === "paid") {
        $studentNote = "Payment has been successfully received. You can proceed to the MIS Office for digital signature to start processing your new ID.";
      } else {
        $studentNote = "You may proceed to the Cashier’s Office to pay the required ID fee.";
      }
      break;
  }

  // 🟩 If ID Production added an extra note, append it to the student note
  if (!empty(trim($idprod_note))) {
    $studentNote .= "<br><em><strong>Additional Note from ID Production:</strong> " . htmlspecialchars($idprod_note) . "</em>";
  }

  // 🟩 Update student's note in id_requests
  if (!empty($studentNote)) {
    $noteUpdate = $conn->prepare("UPDATE id_requests SET note = ? WHERE id = ?");
    $noteUpdate->bind_param("si", $studentNote, $id);
    $noteUpdate->execute();
    $noteUpdate->close();
  }
}


}

// ✅ Handle Student Needing Update (Insert or Update)
// ✅ Handle Student Needing Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_needing_update'])) {
  $student_id = $_POST['student_id'];
$stud_number = $_POST['stud_number'];
$stud_parent_name = $_POST['stud_parent_name'];
$parent_address = $_POST['parent_address'];
$parent_number = $_POST['parent_number'];
$student_name = isset($_POST['student_name']) ? $_POST['student_name'] : null;


  // 🟩 Check if existing record already exists
  $check = $conn->prepare("SELECT id FROM needing_update WHERE student_id = ?");
  $check->bind_param("s", $student_id);
  $check->execute();
  $result = $check->get_result();

  if ($result->num_rows > 0) {
      // 🔄 Update existing record
      $update = $conn->prepare("
  UPDATE needing_update 
  SET stud_number = ?, stud_parent_name = ?, parent_address = ?, parent_number = ?, student_name = ?, user_id = ?
  WHERE student_id = ?
");
$update->bind_param("sssssis", $stud_number, $stud_parent_name, $parent_address, $parent_number, $student_name, $processed_by, $student_id);

      $success = $update->execute();
      $update->close();
  } else {
      // ➕ Insert new record
      $insert = $conn->prepare("
  INSERT INTO needing_update (student_id, user_id, stud_number, stud_parent_name, parent_address, parent_number, student_name)
  VALUES (?, ?, ?, ?, ?, ?, ?)
");
$insert->bind_param("sisssss", $student_id, $processed_by, $stud_number, $stud_parent_name, $parent_address, $parent_number, $student_name);
      $success = $insert->execute();
      $insert->close();
  }

  $check->close();
  $update_status = $success ? "success" : "failed";
}


// ✅ Fetch requests based on filters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$today = isset($_GET['today']) ? $_GET['today'] : '';

$query = "
  SELECT * FROM id_requests
  WHERE cashier_status = 'Paid'";

// Add status filter if provided
if (!empty($status)) {
    $query .= " AND idprod_status = '" . $conn->real_escape_string($status) . "'";
}

// Add today's date filter if requested
if (!empty($today)) {
    $todayDate = date('Y-m-d');
    $query .= " AND DATE(applicationDate) = '" . $todayDate . "'";
}

$query .= " ORDER BY id DESC";

$result = $conn->query($query);
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
  <link rel="stylesheet" href="../CSS/id_production.css">
</head>
<body>
<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<?php
// Set default title
$pageTitle = "All Paid ID Requests (For ID Production)";

// Update title based on status filter
if (!empty($status)) {
    $pageTitle = htmlspecialchars($status) . " ID Requests";
} elseif (!empty($today)) {
    $pageTitle = "Today's ID Requests - " . date('F j, Y');
}
?>
<h2><?php echo $pageTitle; ?></h2>

<!-- Filter Section -->
<div class="filter-container">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" placeholder="Search..." onkeyup="searchTable()">
  </div>
  
  <div class="filter-group date-range-group">
    <input type="text" id="dateRange" class="date-range-input" placeholder="Select range for date of release" autocomplete="off">
    <i class="fas fa-calendar-alt"></i>
  </div>
  
  <button type="button" class="clear-filter-btn" onclick="resetFilters()">
    <i class="fas fa-times"></i> Clear Filters
  </button>
</div>

<table>
  <tr>
    <th>ID Number</th>
    <th>Name</th>
    <th>Year Level</th>
    <th>Type</th>
    <th>Reason</th>
    <th>Official Receipt No.</th>
    <th>Date of Payment</th>
    <th>Date of Release</th>
    <th>Status</th>
    <th>Action</th>
  </tr>

  <?php while ($row = $result->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['idNumber']) ?></td>
    <td><?= htmlspecialchars($row['firstName'] . " " . $row['lastName']) ?></td>
    <td><?= htmlspecialchars($row['yearLevel']) ?></td>
    <td><?= htmlspecialchars($row['typeOfRequest']) ?></td>
    <td><?= htmlspecialchars($row['reason']) ?></td>
    <td><?= htmlspecialchars($row['officialReceiptNo'] ?: 'Not Set') ?></td>
    <td><?= htmlspecialchars($row['dateOfPayment'] ?: 'Not Set') ?></td>
    <td><?= htmlspecialchars($row['dateOfRelease'] ?: 'Not Set') ?></td>
    <td>
      <span class="status-btn <?= strtolower(str_replace(' ', '', $row['idprod_status'] ?: 'pending')) ?>">
        <?= htmlspecialchars($row['idprod_status'] ?: 'Pending') ?>
      </span>
    </td>
    <td>
      <div class="button-group-vertical">
        <button class="action-btn view-btn" onclick="openModal('viewModal<?= $row['id'] ?>')">View</button>
        <button class="action-btn update-btn" onclick="openModal('statusModal<?= $row['id'] ?>')">Status Update</button>
        <button class="action-btn" style="background:#6d4c41;" onclick="openModal('updateNeedModal<?= $row['id'] ?>')">
          Needing Update
        </button>
      </div>
    </td>
  </tr>

  <!-- 🟩 View Details Modal -->
  <div id="viewModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Request Details</h3>
        <span class="close" onclick="closeModal('viewModal<?= $row['id'] ?>')">&times;</span>
      </div>
      <p><strong>ID Number:</strong> <?= htmlspecialchars($row['idNumber']) ?></p>
      <p><strong>First Name:</strong> <?= htmlspecialchars($row['firstName']) ?></p>

      <?php if (!empty($row['middleName'])): ?>
        <p><strong>Middle Name:</strong> <?= htmlspecialchars($row['middleName']) ?></p>
      <?php endif; ?>

      <p><strong>Last Name:</strong> <?= htmlspecialchars($row['lastName']) ?></p>
      <p><strong>Sex:</strong> <?= htmlspecialchars($row['sex']) ?></p>
      <p><strong>Program:</strong> <?= htmlspecialchars($row['program']) ?></p>
      <p><strong>Year Level:</strong> <?= htmlspecialchars($row['yearLevel']) ?></p>
      <p><strong>Type of Request:</strong> <?= htmlspecialchars($row['typeOfRequest']) ?></p>
      <p><strong>Reason:</strong> <?= htmlspecialchars($row['reason']) ?></p>
      <p><strong>Application Date:</strong> <?= htmlspecialchars($row['applicationDate']) ?></p>
      <p><strong>Charges:</strong> <?= htmlspecialchars($row['charges'] ?: 'N/A') ?></p>
      <p><strong>Official Receipt No.:</strong> <?= htmlspecialchars($row['officialReceiptNo'] ?: 'Not Set') ?></p>
      <p><strong>Date of Payment:</strong> <?= htmlspecialchars($row['dateOfPayment'] ?: 'Not Set') ?></p>
      <p><strong>Date of Release:</strong> <?= htmlspecialchars($row['dateOfRelease'] ?: 'Not Set') ?></p> 
      <p><strong>Status:</strong> <?= htmlspecialchars($row['idprod_status'] ?: 'Pending') ?></p>

      <?php
// 🟩 Fetch needing_update details (if any)
$needStmt = $conn->prepare("SELECT * FROM needing_update WHERE student_id = ?");
$needStmt->bind_param("s", $row['idNumber']);
$needStmt->execute();
$needInfo = $needStmt->get_result()->fetch_assoc();
$needStmt->close();

if ($needInfo): ?>
  <hr style="margin: 15px 0; border: 1px solid #ccc;">
  <h4 style="color:#1b5e20;">Needing Update Information</h4>

  <?php if (!empty($needInfo['student_name'])): ?>
    <p><strong>Student Name:</strong> <?= htmlspecialchars($needInfo['student_name']) ?></p>
  <?php endif; ?>

  <?php if (!empty($needInfo['stud_number'])): ?>
    <p><strong>Student Number:</strong> <?= htmlspecialchars($needInfo['stud_number']) ?></p>
  <?php endif; ?>

  <?php if (!empty($needInfo['stud_parent_name'])): ?>
    <p><strong>Parent Name:</strong> <?= htmlspecialchars($needInfo['stud_parent_name']) ?></p>
  <?php endif; ?>

  <?php if (!empty($needInfo['parent_address'])): ?>
    <p><strong>Parent Address:</strong> <?= htmlspecialchars($needInfo['parent_address']) ?></p>
  <?php endif; ?>

  <?php if (!empty($needInfo['parent_number'])): ?>
    <p><strong>Parent Contact Number:</strong> <?= htmlspecialchars($needInfo['parent_number']) ?></p>
  <?php endif; ?>

<?php endif; ?>

    </div>
  </div>
  

  <!-- 🟨 Status Update Modal -->
<div id="statusModal<?= $row['id'] ?>" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Update ID Production Status</h3>
      <span class="close" onclick="closeModal('statusModal<?= $row['id'] ?>')">&times;</span>
    </div>
    <form method="POST" onsubmit="return validateStatusForm(this)">
      <input type="hidden" name="id" value="<?= $row['id'] ?>">

      <!-- 🟩 Additional Note Field -->
      <label for="note<?= $row['id'] ?>">Additional Note (if any):</label>
      <textarea name="idprod_note" id="note<?= $row['id'] ?>" rows="3" placeholder="Enter additional information here..."></textarea>

      <label for="release<?= $row['id'] ?>">Date of Release:</label>
      <input type="date" name="dateOfRelease" id="release<?= $row['id'] ?>" 
             value="<?= htmlspecialchars($row['dateOfRelease'] ?? '') ?>">

      <label>Status:</label>
      <select name="idprod_status" id="status<?= $row['id'] ?>" onchange="handleStatusChange(<?= $row['id'] ?>)" required>
        <?php
        $statuses = ["Pending", "Processing", "Printing", "Ready for release", "Released"];
        foreach ($statuses as $s) {
          $selected = (strtolower($row['idprod_status'] ?? '') == strtolower($s)) ? 'selected' : '';
          echo "<option value='$s' $selected>$s</option>";
        }
        ?>
      </select>
      <button type="submit" name="update_status" class="save-btn">Save Changes</button>
    </form>
  </div>
</div>



  <!-- 🟧 Student Needing Update Modal -->
 <!-- 🟧 Student Needing Update Modal -->
<div id="updateNeedModal<?= $row['id'] ?>" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Student Needing Update</h3>
      <span class="close" onclick="closeModal('updateNeedModal<?= $row['id'] ?>')">&times;</span>
    </div>

    <?php
    $existing = $conn->prepare("SELECT * FROM needing_update WHERE student_id = ?");
    $existing->bind_param("s", $row['idNumber']);
    $existing->execute();
    $needData = $existing->get_result()->fetch_assoc();
    $existing->close();

    $hasName = !empty($needData['student_name']);
    ?>

    <form method="POST">
      <input type="hidden" name="student_id" value="<?= $row['idNumber'] ?>">

      <div class="checkbox-inline">
        <input type="checkbox" id="checkbox<?= $row['id'] ?>" 
               onchange="toggleStudentName('<?= $row['id'] ?>',
                 '<?= htmlspecialchars(addslashes($row['firstName'])) ?>',
                 '<?= htmlspecialchars(addslashes($row['middleName'])) ?>',
                 '<?= htmlspecialchars(addslashes($row['lastName'])) ?>')"
               <?= $hasName ? 'checked' : '' ?>>
        <label for="checkbox<?= $row['id'] ?>">Student Name</label>
      </div>

      <input type="text" id="studentName<?= $row['id'] ?>" 
             name="student_name"
             placeholder="Full Name will appear here..." 
             readonly
             value="<?= htmlspecialchars($needData['student_name'] ?? '') ?>">

      <label>Student Number:</label>
      <input type="text" name="stud_number" 
             value="<?= htmlspecialchars($needData['stud_number'] ?? '') ?>">

      <label>Parent Name:</label>
      <input type="text" name="stud_parent_name" 
             value="<?= htmlspecialchars($needData['stud_parent_name'] ?? '') ?>">

      <label>Parent Address:</label>
      <input type="text" name="parent_address" 
             value="<?= htmlspecialchars($needData['parent_address'] ?? '') ?>">

      <label>Parent Contact Number:</label>
      <input type="text" name="parent_number" 
             value="<?= htmlspecialchars($needData['parent_number'] ?? '') ?>">

      <button type="submit" name="add_needing_update" class="save-btn">
        <?= isset($needData) ? 'Update' : 'Submit' ?>
      </button>
    </form>
  </div>
</div>

<script>

function openModal(id) {
  document.getElementById(id).style.display = "block";
  
  // Initialize the status when opening the modal
  const modal = document.getElementById(id);
  const statusSelect = modal.querySelector('select[name="cashier_status"]');
  const receiptInput = modal.querySelector('input[name="officialReceiptNo"]');
  const dateInput = modal.querySelector('input[name="dateOfPayment"]');
  
  // If status is Unpaid, ensure receipt and date are cleared
  if (statusSelect && statusSelect.value === 'Unpaid') {
    if (receiptInput) receiptInput.required = false;
    if (dateInput) dateInput.required = false;
  }
}

function handleStatusChange(rowId) {
  const statusSelect = document.getElementById('status' + rowId);
  const dateInput = document.getElementById('release' + rowId);
  
  if (statusSelect.value.toLowerCase() === 'released') {
    // Set current date when status is 'Released'
    const today = new Date().toISOString().split('T')[0];
    dateInput.value = today;
  } else if (statusSelect.value.toLowerCase() !== 'released' && dateInput.value) {
    // Clear date for other statuses
    dateInput.value = '';
  }
}

function validateStatusForm(form) {
  const statusSelect = form.querySelector('select[name="idprod_status"]');
  const dateInput = form.querySelector('input[name="dateOfRelease"]');
  
  if (statusSelect.value.toLowerCase() === 'released' && !dateInput.value) {
    alert('Please set a release date for the "Released" status.');
    return false;
  }
  return true;
}

function toggleStudentName(id, firstName, middleName, lastName) {
  const checkbox = document.getElementById("checkbox" + id);
  const nameField = document.getElementById("studentName" + id);

  if (checkbox.checked) {
    const fullName = middleName ? `${firstName} ${middleName} ${lastName}` : `${firstName} ${lastName}`;
    nameField.value = fullName.trim();
  } else {
    nameField.value = "";
  }
}

function openModal(id) {
  document.getElementById(id).style.display = "block";
}

function closeModal(id) {
  document.getElementById(id).style.display = "none";
}

window.onclick = function(event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = "none";
  }
};
</script>


  <?php endwhile; ?>
</table>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<script>
// Initialize date range picker with ranges
$(document).ready(function() {
  // Set default date range (today)
  var start = moment().startOf('day');
  var end = moment().endOf('day');
  
  // Initialize date range picker with ranges
  $('#dateRange').daterangepicker({
    autoUpdateInput: false,
    startDate: start,
    endDate: end,
    ranges: {
      'Today': [moment().startOf('day'), moment().endOf('day')],
      'Yesterday': [moment().subtract(1, 'days').startOf('day'), moment().subtract(1, 'days').endOf('day')],
      'Last 7 Days': [moment().subtract(6, 'days').startOf('day'), moment().endOf('day')],
      'Last 30 Days': [moment().subtract(29, 'days').startOf('day'), moment().endOf('day')],
      'This Month': [moment().startOf('month'), moment().endOf('month')],
      'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
    },
    locale: {
      format: 'YYYY-MM-DD',
      applyLabel: 'Apply',
      cancelLabel: 'Clear',
      fromLabel: 'From',
      toLabel: 'To',
      customRangeLabel: 'Custom Range',
      daysOfWeek: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
      monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
      firstDay: 1
    },
    alwaysShowCalendars: true,
    opens: 'right',
    showDropdowns: true,
    autoApply: false,
    buttonClasses: 'btn btn-sm',
    applyButtonClasses: 'btn-primary',
    cancelClass: 'btn-secondary',
    showCustomRangeLabel: true,
    minYear: 2020,
    maxYear: parseInt(moment().format('YYYY'), 10) + 1
  });

  // Handle apply button click
  $('#dateRange').on('apply.daterangepicker', function(ev, picker) {
    $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
    filterTable();
  });

  // Handle cancel button click
  $('#dateRange').on('cancel.daterangepicker', function(ev, picker) {
    $(this).val('');
    filterTable();
  });
});

// Search table function
function searchTable() {
  const input = document.getElementById('searchInput');
  const filter = input.value.toLowerCase();
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;
  const dateRange = document.getElementById('dateRange').value;

  for (let i = 1; i < tr.length; i++) {
    // Skip if this is the no results row
    if (tr[i].id === 'noResults') continue;
    
    const td = tr[i].getElementsByTagName('td');
    if (td.length < 9) continue; // Skip if not a data row
    
    let showRow = false;
    
    // Apply search filter if there's a search term
    if (filter) {
      for (let j = 0; j < 5; j++) { // Only search first 5 columns (ID, Name, Year Level, Type, Reason)
        const cell = td[j];
        if (cell) {
          const txtValue = cell.textContent || cell.innerText;
          if (txtValue.toLowerCase().indexOf(filter) > -1) {
            showRow = true;
            break;
          }
        }
      }
    } else {
      showRow = true; // If no search term, show all rows (subject to date filter)
    }
    
    // Apply date range filter if any
    if (showRow && dateRange) {
      const rowDate = td[7].textContent.trim(); // Date of Release is in the 8th column (index 7)
      if (rowDate === 'Not Set') {
        showRow = false;
      } else if (dateRange.includes(' - ')) {
        try {
          const dates = dateRange.split(' - ');
          const startDate = new Date(dates[0]);
          const endDate = new Date(dates[1]);
          endDate.setHours(23, 59, 59, 999);
          
          const rowDateObj = new Date(rowDate);
          if (isNaN(rowDateObj.getTime())) {
            // If date parsing fails, try an alternative format
            const parts = rowDate.split(/[-/]/);
            if (parts.length === 3) {
              const formattedDate = `${parts[2]}-${parts[0].padStart(2, '0')}-${parts[1].padStart(2, '0')}`;
              const altDateObj = new Date(formattedDate);
              if (!isNaN(altDateObj.getTime())) {
                if (altDateObj < startDate || altDateObj > endDate) {
                  showRow = false;
                }
              } else {
                showRow = false;
              }
            } else {
              showRow = false;
            }
          } else if (rowDateObj < startDate || rowDateObj > endDate) {
            showRow = false;
          }
        } catch (e) {
          console.error('Error processing date range:', e);
          showRow = false;
        }
      }
    }
    
    tr[i].style.display = showRow ? '' : 'none';
    if (showRow) visibleRows++;
  }
  
  // Show a message if no rows match the filter
  const noResultsRow = document.getElementById('noResults');
  if (visibleRows === 0 && (filter || document.getElementById('dateRange').value)) {
    if (!noResultsRow) {
      const newRow = document.createElement('tr');
      newRow.id = 'noResults';
      newRow.innerHTML = '<td colspan="10" style="text-align: center; padding: 20px;">No matching records found</td>';
      table.appendChild(newRow);
    } else {
      noResultsRow.style.display = '';
    }
  } else if (noResultsRow) {
    noResultsRow.style.display = 'none';
  }
}

// Filter table based on selected date range
function filterTable() {
  const dateRange = document.getElementById('dateRange').value;
  const searchInput = document.getElementById('searchInput').value.toLowerCase();
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;
  
  // Parse date range if selected
  let startDate = null;
  let endDate = null;
  if (dateRange && dateRange.includes(' - ')) {
    try {
      const dates = dateRange.split(' - ');
      startDate = new Date(dates[0]);
      endDate = new Date(dates[1]);
      // Set end date to end of day
      endDate.setHours(23, 59, 59, 999);
    } catch (e) {
      console.error('Error parsing date range:', e);
    }
  }

  for (let i = 1; i < tr.length; i++) {
    // Skip if this is the no results row
    if (tr[i].id === 'noResults') continue;
    
    const td = tr[i].getElementsByTagName('td');
    if (td.length < 9) continue; // Skip if not a data row
    
    let showRow = true;
    
    // Apply search filter
    if (searchInput) {
      showRow = false;
      for (let j = 0; j < 5; j++) { // Only search first 5 columns
        const cell = td[j];
        if (cell) {
          const txtValue = cell.textContent || cell.innerText;
          if (txtValue.toLowerCase().indexOf(searchInput) > -1) {
            showRow = true;
            break;
          }
        }
      }
    }
    
    // Apply date range filter (Date of Release is in the 8th column, index 7)
    if (showRow && startDate && endDate) {
      const rowDate = td[7].textContent.trim();
      if (rowDate === 'Not Set') {
        showRow = false;
      } else {
        try {
          const rowDateObj = new Date(rowDate);
          if (isNaN(rowDateObj.getTime())) {
            // If date parsing fails, try an alternative format
            const parts = rowDate.split(/[-/]/);
            if (parts.length === 3) {
              const formattedDate = `${parts[2]}-${parts[0].padStart(2, '0')}-${parts[1].padStart(2, '0')}`;
              const altDateObj = new Date(formattedDate);
              if (!isNaN(altDateObj.getTime())) {
                if (altDateObj < startDate || altDateObj > endDate) {
                  showRow = false;
                }
              } else {
                showRow = false;
              }
            } else {
              showRow = false;
            }
          } else if (rowDateObj < startDate || rowDateObj > endDate) {
            showRow = false;
          }
        } catch (e) {
          console.error('Error processing date:', e);
          showRow = false;
        }
      }
    }
    
    tr[i].style.display = showRow ? '' : 'none';
    if (showRow) visibleRows++;
  }
  
  // Show a message if no rows match the filter
  const noResultsRow = document.getElementById('noResults');
  if (visibleRows === 0 && (dateRange || searchInput)) {
    if (!noResultsRow) {
      const newRow = document.createElement('tr');
      newRow.id = 'noResults';
      newRow.innerHTML = '<td colspan="10" style="text-align: center; padding: 20px;">No matching records found</td>';
      table.appendChild(newRow);
    } else {
      noResultsRow.style.display = '';
    }
  } else if (noResultsRow) {
    noResultsRow.style.display = 'none';
  }
}

// Reset all filters
function resetFilters() {
  // Clear search input
  const searchInput = document.getElementById('searchInput');
  searchInput.value = '';
  
  // Clear and reset date range picker
  $('input#dateRange').val('').trigger('change');
  
  // Show all rows and hide the no results message
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  for (let i = 1; i < tr.length; i++) {
    tr[i].style.display = '';
  }
  
  // Hide the no results message if it exists
  const noResultsRow = document.getElementById('noResults');
  if (noResultsRow) {
    noResultsRow.style.display = 'none';
  }
}

function openModal(id) {
  document.getElementById(id).style.display = "block";
}

function closeModal(id) {
  document.getElementById(id).style.display = "none";
}

window.onclick = function(event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = "none";
  }
};

// Alert for updates
document.addEventListener("DOMContentLoaded", () => {
  const updateStatus = document.getElementById("updateStatus")?.value || "";
  if (updateStatus) {
    setTimeout(() => {
      if (updateStatus === "success") {
        alert("✅ Update successful!");
        window.location.href = "?page=id_production";
      } else {
        alert("❌ Update failed.");
      }
    }, 150);
  }
});
</script>

</body>
</html>
