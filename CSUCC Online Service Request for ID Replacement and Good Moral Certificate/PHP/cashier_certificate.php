<?php
require_once "db_connect.php";

// Restrict access to Cashier personnel only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Cashier') {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Get cashier user ID
$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$processed_by = $user['id'];
$userStmt->close();

// Get status from URL parameter
$status = isset($_GET['status']) ? $_GET['status'] : '';
$todayOnly = isset($_GET['today']) && $_GET['today'] == 1;

// Initialize variables
$showToday = false;
$today = date('Y-m-d');

// Build the base query
$query = "SELECT * FROM cert_requests WHERE 1=1";

// Only show today's requests if today=1 parameter is explicitly set
if (isset($_GET['today']) && $_GET['today'] == 1) {
    $query .= " AND DATE(dateRequested) = '" . $today . "'";
    $showToday = true;
}

// Add status filter if provided
if (!empty($status)) {
    if ($status === 'Unpaid') {
        $query .= " AND (cashierStatus IS NULL OR cashierStatus = '' OR cashierStatus = 'Unpaid')";
    } else {
        $query .= " AND cashierStatus = '" . $conn->real_escape_string($status) . "'";
    }
}

// Complete the query with ordering - show most recent requests first
$query .= " ORDER BY dateRequested DESC, id DESC";

$update_status = "";

// Handle payment update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $id = $_POST['id'];
    $cashier_status = $_POST['cashier_status'];
    $processed_by = $processed_by; // same as before

    if ($cashier_status === "Paid") {
        $officialReceiptNo = $_POST['officialReceiptNo'];
        $dateOfPayment = $_POST['dateOfPayment'] ?: date('Y-m-d'); // use today if empty
        $note = 'Payment has been successfully received. Wait for the OSAS Office to inform you for the releasing of certificate.';

        $update = $conn->prepare("
            UPDATE cert_requests 
            SET officialReceiptNo = ?, dateOfPayment = ?, cashierStatus = ?, processed_by = ?, note = ?
            WHERE id = ?
        ");
        $update->bind_param("sssssi", $officialReceiptNo, $dateOfPayment, $cashier_status, $processed_by, $note, $id);

    } else { // Unpaid
        $note = "Please pay Php75.00 to the Cashier Office.";

        $update = $conn->prepare("
            UPDATE cert_requests 
            SET officialReceiptNo = NULL, dateOfPayment = NULL, cashierStatus = ?, processed_by = ?, note = ?
            WHERE id = ?
        ");
        $update->bind_param("sisi", $cashier_status, $processed_by, $note, $id);
    }

    $update_status = $update->execute() ? "success" : "failed";
    $update->close();
}

// Execute the query to get certificate requests
$result = $conn->query($query);
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Cashier - Certificate Payments</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
  <link rel="stylesheet" href="../CSS/cashier_id_payment.css">
</head>
<body>

<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<h2>
  <?php if ($showToday): ?>
    <span class="status-title">Today's Certificate Requests - <?= date('F j, Y') ?></span>
  <?php else: ?>
    <?php if (!empty($status)): ?>
      <span class="status-title"><?= htmlspecialchars(ucfirst($status)) ?> Certificate Requests</span>
    <?php else: ?>
      <span class="status-title">All Certificate Payment Records</span>
    <?php endif; ?>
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
    <th>Program</th>
    <th>Purpose</th>
    <th>Date Requested</th>
    <th>Charges</th>
    <th>Official Receipt No.</th>
    <th>Date of Payment</th>
    <th>Status</th>
    <th>Action</th>
  </tr>

  <?php while ($row = $result->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['student_id']) ?></td>
    <td><?= htmlspecialchars($row['firstName'] . " " . $row['lastName']) ?></td>
    <td><?= htmlspecialchars($row['program']) ?></td>
    <td><?= htmlspecialchars($row['purposeOfRequest']) ?></td>
    <td><?= htmlspecialchars($row['dateRequested']) ?></td>
    <td><?= htmlspecialchars($row['charges']) ?></td>
    <td><?= htmlspecialchars($row['officialReceiptNo'] ?: 'Not Set') ?></td>
    <td><?= htmlspecialchars($row['dateOfPayment'] ?: 'Not Set') ?></td>
    <td>
      <span class="status-btn <?= strtolower(str_replace(' ', '', $row['cashierStatus'] ?: 'unpaid')) ?>">
        <?= htmlspecialchars($row['cashierStatus'] ?: 'Unpaid') ?>
      </span>
    </td>
    <td>
      <button class="action-btn view-btn" onclick="openModal('viewModal<?= $row['id'] ?>')">View</button>
      <button class="action-btn update-btn" onclick="openModal('updateModal<?= $row['id'] ?>')">Update</button>
    </td>
  </tr>

  <!-- View Details Modal -->
  <div id="viewModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Request Details</h3>
        <span class="close" onclick="closeModal('viewModal<?= $row['id'] ?>')">&times;</span>
      </div>
      <div class="details-container">
        <p><strong>ID Number:</strong> <?= htmlspecialchars($row['student_id']) ?></p>
        <p><strong>Name:</strong> <?= htmlspecialchars(trim($row['firstName'] . ' ' . ($row['middleName'] ?? '') . ' ' . $row['lastName'])) ?></p>

        <?php
        // Define all possible fields with their display names
        // Display all fields in order, with special handling for payment fields
        $fields = [
            'Program' => $row['program'] ?? null,
            'Year Level' => $row['yearLevel'] ?? null,
            'Semester' => $row['semester'] ?? null,
            'School Year' => $row['schoolYear'] ?? null,
            'Last Semester Attended' => $row['lastSemesterAttended'] ?? null,
            'Last School Year Attended' => $row['lastSchoolYearAttended'] ?? null,
            'Year Graduated' => $row['yearGraduated'] ?? null,
            'Purpose' => $row['purposeOfRequest'] ?? null,
            'Date Requested' => $row['dateRequested'] ?? null,
            'Charges' => !empty($row['charges']) ? '₱' . $row['charges'] : null
        ];

        // First display all regular fields (conditionally)
        foreach ($fields as $label => $value) {
            if (!empty($value) && trim($value) !== '') {
                echo "<p><strong>{$label}:</strong> " . htmlspecialchars($value) . "</p>";
                
                // If this is the Charges field, display payment-related fields right after it
                if ($label === 'Charges') {
                    echo "<p><strong>Official Receipt No.:</strong> " . htmlspecialchars($row['officialReceiptNo'] ?? 'Not Set') . "</p>";
                    echo "<p><strong>Date of Payment:</strong> " . htmlspecialchars($row['dateOfPayment'] ?? 'Not Set') . "</p>";
                }
            }
        }
        
        // Display Status field
        if (!empty($row['cashierStatus'])) {
            echo "<p><strong>Status:</strong> " . htmlspecialchars($row['cashierStatus']) . "</p>";
        } 
        ?>
      </div>
    </div>
  </div>

  <!-- Update Payment Modal -->
  <div id="updateModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Update Payment</h3>
        <span class="close" onclick="closeModal('updateModal<?= $row['id'] ?>')">&times;</span>
      </div>
      <form method="POST">
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <label>Official Receipt No.:</label>
        <input type="text" name="officialReceiptNo" value="<?= htmlspecialchars($row['officialReceiptNo']) ?>" class="receipt-input">
        <label>Date of Payment:</label>
        <input type="date" name="dateOfPayment" value="<?= htmlspecialchars($row['dateOfPayment']) ?>" class="payment-date">
        <label>Status:</label>
        <select name="cashier_status" class="status-select" required>
          <?php
          $statuses = ["Unpaid", "Paid"];
          foreach ($statuses as $s) {
            $selected = ($row['cashierStatus'] == $s) ? 'selected' : '';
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
}
function closeModal(id) {
  document.getElementById(id).style.display = "none";
}
window.onclick = function(event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = "none";
  }
};

// Update success alert
document.addEventListener("DOMContentLoaded", () => {
  const updateStatus = document.getElementById("updateStatus")?.value || "";
  if (updateStatus) {
    setTimeout(() => {
      if (updateStatus === "success") {
        alert("✅ Payment details updated successfully!");
        window.location.href = "?page=cashier_certificate";
      } else {
        alert("❌ Failed to update payment details.");
      }
    }, 150);
  }
});

document.querySelectorAll('.modal').forEach(modal => {
  const receiptInput = modal.querySelector('.receipt-input');
  const statusSelect = modal.querySelector('.status-select');
  const paymentDate = modal.querySelector('.payment-date');

  if (receiptInput && statusSelect && paymentDate) {
    // Function to get current date in YYYY-MM-DD format
    const getCurrentDate = () => {
      const today = new Date();
      const month = String(today.getMonth() + 1).padStart(2, '0');
      const day = String(today.getDate()).padStart(2, '0');
      const year = today.getFullYear();
      return `${year}-${month}-${day}`;
    };

    // On page load, check if receipt exists
    if (receiptInput.value.trim() !== '') {
      statusSelect.value = 'Paid';
      if (!paymentDate.value) paymentDate.value = getCurrentDate();
    }

    // Listen for input changes in receipt field
    receiptInput.addEventListener('input', () => {
      if (receiptInput.value.trim() !== '') {
        statusSelect.value = 'Paid';
        if (!paymentDate.value) paymentDate.value = getCurrentDate();
      } else {
        statusSelect.value = 'Unpaid';
        paymentDate.value = '';
      }
    });

    // Listen for manual status changes
    statusSelect.addEventListener('change', () => {
      if (statusSelect.value === 'Unpaid') {
        receiptInput.value = '';
        paymentDate.value = '';
      } else if (statusSelect.value === 'Paid' && !paymentDate.value) {
        paymentDate.value = getCurrentDate();
      }
    });
  }
});



</script>

</body>
</html>
