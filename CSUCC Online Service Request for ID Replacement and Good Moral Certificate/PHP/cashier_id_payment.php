<?php
require_once "db_connect.php";

// Restrict to Cashier personnel only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Cashier') {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Get Cashier user ID
$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$processed_by = $user['id'];
$userStmt->close();

$update_status = "";

// ✅ Handle payment update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
  $id = $_POST['id'];
  $officialReceiptNo = $_POST['officialReceiptNo'];
  $dateOfPayment = $_POST['dateOfPayment'];
  $cashier_status = $_POST['cashier_status'];

  $update = $conn->prepare("
    UPDATE id_requests 
    SET officialReceiptNo = ?, dateOfPayment = ?, cashier_status = ?, processed_by = ?
    WHERE id = ?
  ");
  $update->bind_param("sssii", $officialReceiptNo, $dateOfPayment, $cashier_status, $processed_by, $id);

  if ($update->execute()) {
  // ✅ If cashier marks as Paid → update note to formal message
  if ($cashier_status === "Paid") {
    $note_update = $conn->prepare("
      UPDATE id_requests 
      SET note = 'Payment has been successfully received. You can proceed to the MIS Office for digital signature to start processing your new ID.'
      WHERE id = ?
    ");
    $note_update->bind_param("i", $id);
    $note_update->execute();
    $note_update->close();
  } 
  // 🔄 If cashier marks as Unpaid → restore previous OSAS note
  elseif ($cashier_status === "Unpaid") {
    $previous_note = "You may proceed to the Cashier’s Office to pay the required ID fee.";

    $note_update = $conn->prepare("
      UPDATE id_requests 
      SET note = ?
      WHERE id = ?
    ");
    $note_update->bind_param("si", $previous_note, $id);
    $note_update->execute();
    $note_update->close();
  }

  $update_status = "success";
} else {
  $update_status = "failed";
}


  $update->close();
}

// Get status from URL parameter
$status = isset($_GET['status']) ? $_GET['status'] : '';
$todayOnly = isset($_GET['today']) && $_GET['today'] == 1;

// Build the base query
$query = "SELECT * FROM id_requests WHERE osas_status = 'Completed'";

// Add status filter if provided
if (!empty($status)) {
    if ($status === 'Unpaid') {
        $query .= " AND (cashier_status = 'Unpaid' OR cashier_status IS NULL)";
    } else {
        $query .= " AND cashier_status = '" . $conn->real_escape_string($status) . "'";
    }
}

// Add today's date filter if today=1 parameter is present
if ($todayOnly) {
    $today = date('Y-m-d');
    $query .= " AND DATE(applicationDate) = '" . $today . "'";
}

// Complete the query with ordering
$query .= " ORDER BY id DESC";

$result = $conn->query($query);
// Don't close connection here as it's used in other parts of the file
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Cashier - ID Payments</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
  <link rel="stylesheet" href="../CSS/cashier_id_payment.css">
</head>
<body>

<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<h2>
  <?php if (!empty($status)): ?>
    <span class="status-title"><?= htmlspecialchars(ucfirst($status)) ?> ID Requests</span>
  <?php else: ?>
    <span class="status-title">All ID Payment Records</span>
  <?php endif; ?>
</h2>

<!-- Filter Section -->
<div class="filter-container">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" placeholder="Search..." onkeyup="searchTable()">
  </div>
  
  <div class="filter-group date-range-group">
    <input type="text" id="dateRange" class="date-range-input" placeholder="Select range for date of payment" autocomplete="off">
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
    <th>Charges</th>
    <th>Official Receipt No.</th>
    <th>Date of Payment</th>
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
    <td><?= htmlspecialchars($row['charges'] ?: 'N/A') ?></td>
    <td><?= htmlspecialchars($row['officialReceiptNo'] ?: 'Not Set') ?></td>
    <td><?= (empty($row['dateOfPayment']) || $row['dateOfPayment'] === '0000-00-00') ? 'Not Set' : htmlspecialchars($row['dateOfPayment']) ?></td>
    <td>
      <span class="status-btn <?= strtolower(str_replace(' ', '', $row['cashier_status'] ?: 'unpaid')) ?>">
        <?= htmlspecialchars($row['cashier_status'] ?: 'Unpaid') ?>
      </span>
    </td>
    <td>
      <button class="action-btn view-btn" onclick="openModal('viewModal<?= $row['id'] ?>')">View</button>
      <button class="action-btn update-btn" onclick="openModal('updateModal<?= $row['id'] ?>')">Update</button>
    </td>
  </tr>

  <!-- ✅ View Details Modal (same style as OSAS view) -->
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
      <p><strong>Date of Payment:</strong> <?= (empty($row['dateOfPayment']) || $row['dateOfPayment'] === '0000-00-00') ? 'Not Set' : htmlspecialchars($row['dateOfPayment']) ?></p>
      <p><strong>Status:</strong> <?= htmlspecialchars($row['cashier_status'] ?: 'Unpaid') ?></p>
    </div>
  </div>

  <!-- Update Modal -->
  <div id="updateModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Update Payment</h3>
        <span class="close" onclick="closeModal('updateModal<?= $row['id'] ?>')">&times;</span>
      </div>
      <form method="POST">
        <input type="hidden" name="id" value="<?= $row['id'] ?>">

        <label>Official Receipt No.:</label>
        <input type="text" name="officialReceiptNo" id="receiptNo<?= $row['id'] ?>" value="<?= htmlspecialchars($row['officialReceiptNo']) ?>" oninput="handleReceiptNumberChange(<?= $row['id'] ?>)">

        <label>Date of Payment:</label>
        <input type="date" name="dateOfPayment" id="dateOfPayment<?= $row['id'] ?>" value="<?= htmlspecialchars($row['dateOfPayment']) ?>">

        <label>Status:</label>
        <select name="cashier_status" id="status<?= $row['id'] ?>" onchange="handleStatusChange(<?= $row['id'] ?>)" required>
          <?php
          $statuses = ["Unpaid", "Paid"];
          foreach ($statuses as $s) {
            $selected = ($row['cashier_status'] == $s) ? 'selected' : '';
            echo "<option value='$s' $selected>$s</option>";
          }
          ?>
        </select>

        <button type="submit" name="update_payment" class="save-btn">Save Changes</button>
      </form>
    </div>
  </div>
  <?php endwhile; ?>
</table>

<!-- Add jQuery and Date Range Picker JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<script>
// Initialize date range picker with ranges
$(document).ready(function() {
  $('input[name="dateOfPayment"]').attr('max', new Date().toISOString().split('T')[0]);
  
  // Define the ranges
  var start = moment().startOf('day');
  var end = moment().endOf('day');
  
  // Initialize date range picker with ranges
  $('input#dateRange').daterangepicker({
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
    showCustomRangeLabel: true
  });

  // Handle apply button click
  $('input#dateRange').on('apply.daterangepicker', function(ev, picker) {
    $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
    filterTable();
  });

  // Handle cancel button click
  $('input#dateRange').on('cancel.daterangepicker', function(ev, picker) {
    $(this).val('');
    filterTable();
  });
});

// Search function
function searchTable() {
  const input = document.getElementById('searchInput');
  const filter = input.value.toLowerCase();
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;

  for (let i = 1; i < tr.length; i++) {
    // Skip if this is the no results row
    if (tr[i].id === 'noResults') continue;
    
    let found = false;
    const td = tr[i].getElementsByTagName('td');
    
    // Skip if not a data row (e.g., modal content)
    if (td.length < 9) continue;
    
    for (let j = 0; j < td.length - 1; j++) { // Skip the last column (action buttons)
      const cell = td[j];
      if (cell) {
        const txtValue = cell.textContent || cell.innerText;
        if (txtValue.toLowerCase().indexOf(filter) > -1) {
          found = true;
          break;
        }
      }
    }
    
    tr[i].style.display = found ? '' : 'none';
    if (found) visibleRows++;
  }
  
  // Handle the 'No matching records found' message
  const noResultsRow = document.getElementById('noResults');
  if (visibleRows === 0 && filter.length > 0) {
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
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;
  
  // Parse date range if selected
  let startDate = null;
  let endDate = null;
  if (dateRange.includes(' - ')) {
    const dates = dateRange.split(' - ');
    startDate = new Date(dates[0]);
    endDate = new Date(dates[1]);
    // Set end date to end of day
    endDate.setHours(23, 59, 59, 999);
  }

  for (let i = 1; i < tr.length; i++) {
    // Skip if this is the no results row
    if (tr[i].id === 'noResults') continue;
    
    const td = tr[i].getElementsByTagName('td');
    if (td.length < 9) continue; // Skip if not a data row (e.g., modal content)
    
    const rowDate = td[7].textContent.trim();
    let showRow = true;
    
    // Apply date range filter
    if (startDate && endDate) {
      // If date is 'Not Set', hide the row when a date range is selected
      if (rowDate === 'Not Set') {
        showRow = false;
      } else {
        const rowDateObj = new Date(rowDate);
        if (rowDateObj < startDate || rowDateObj > endDate) {
          showRow = false;
        }
      }
    }
    
    tr[i].style.display = showRow ? '' : 'none';
    if (showRow) visibleRows++;
  }
  
  // Show a message if no rows match the filter
  const noResultsRow = document.getElementById('noResults');
  if (visibleRows === 0 && dateRange) {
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
  
  // Trigger a search to update the table
  searchTable();
}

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
function closeModal(id) {
  document.getElementById(id).style.display = "none";
}
window.onclick = function(event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = "none";
  }
};

function handleReceiptNumberChange(id) {
  const receiptInput = document.getElementById('receiptNo' + id);
  const dateInput = document.getElementById('dateOfPayment' + id);
  const statusSelect = document.getElementById('status' + id);
  
  if (receiptInput.value.trim() !== '') {
    // If receipt number is entered, set status to Paid and add today's date
    statusSelect.value = 'Paid';
    const today = new Date().toISOString().split('T')[0];
    dateInput.value = today;
    dateInput.required = true;
  } else {
    // If receipt number is cleared, clear date and set status to Unpaid
    statusSelect.value = 'Unpaid';
    dateInput.value = '';
    dateInput.required = false;
  }
}

function handleStatusChange(id) {
  const statusSelect = document.getElementById('status' + id);
  const receiptInput = document.getElementById('receiptNo' + id);
  const dateInput = document.getElementById('dateOfPayment' + id);
  
  if (statusSelect.value === 'Unpaid') {
    // If status is set to Unpaid, clear receipt number and date
    receiptInput.value = '';
    dateInput.value = '';
    dateInput.required = false;
    receiptInput.required = false;
  } else {
    // If status is set to Paid, make fields required
    dateInput.required = true;
    receiptInput.required = true;
    // Set today's date if not already set or if it's the default '0000-00-00'
    if (!dateInput.value || dateInput.value === '0000-00-00') {
      const today = new Date().toISOString().split('T')[0];
      dateInput.value = today;
    }
  }
}

// ✅ Update success alert
document.addEventListener("DOMContentLoaded", () => {
  const updateStatus = document.getElementById("updateStatus")?.value || "";
  if (updateStatus) {
    setTimeout(() => {
      if (updateStatus === "success") {
        alert("✅ Payment details updated successfully!");
        window.location.href = "?page=cashier_id_payment";
      } else {
        alert("❌ Failed to update payment details.");
      }
    }, 150);
  }
});
</script>

</body>
</html>
