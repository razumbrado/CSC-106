<?php
require_once "db_connect.php";

// Restrict to OSAS personnel only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Osas') {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Get OSAS user ID
$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$processed_by = $user['id'];
$userStmt->close();

// Initialize update status
$update_status = "";

// Handle status and date of release update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $id = $_POST['id'];
  $status = $_POST['status'];
  // Get the current charges from the database if not provided in the form
  $charges = $_POST['charges'] ?? '';
  if (empty($charges)) {
    $chargeQuery = $conn->prepare("SELECT charges FROM cert_requests WHERE id = ?");
    $chargeQuery->bind_param("i", $id);
    $chargeQuery->execute();
    $chargeResult = $chargeQuery->get_result();
    if ($chargeResult->num_rows > 0) {
      $row = $chargeResult->fetch_assoc();
      $charges = $row['charges'];
    }
    $chargeQuery->close();
  }
  $dateOfRelease = $_POST['dateOfRelease'] ?: null;
  $note = $_POST['note'] ?? '';

  // Build the correct default note based on status
  $baseNote = "";
  $lowerStatus = strtolower(trim($status));
  
  if ($lowerStatus === 'processing') {
    $baseNote = "Certificate request is being processed. Please wait for further updates.";
  } elseif ($lowerStatus === 'ready for release') {
    $baseNote = "Certificate is ready for release. Please proceed to the OSAS Office to claim your certificate.";
  } elseif ($lowerStatus === 'released') {
    $baseNote = "Certificate has been released.";
  } elseif ($lowerStatus === 'pending') {
    $baseNote = "Certificate request is pending. Please wait for further updates.";
  }

  // Separate OSAS note
  $osasNote = trim($_POST['note']);
  
  // Final note
  $note = $baseNote;

  // Update record - if status is Released and dateOfRelease is provided, update it
  if ($lowerStatus === 'released' && !empty($dateOfRelease)) {
    $update = $conn->prepare("
      UPDATE cert_requests 
      SET osasStatus = ?, 
          charges = COALESCE(?, charges), 
          dateReleased = ?, 
          note = ?, 
          osasNote = COALESCE(?, osasNote), 
          processed_by = ? 
      WHERE id = ?
    ");
    $update->bind_param("sssssii", $status, $charges, $dateOfRelease, $note, $osasNote, $processed_by, $id);
  } else {
    $update = $conn->prepare("
      UPDATE cert_requests 
      SET osasStatus = ?, 
          charges = COALESCE(?, charges), 
          note = ?, 
          osasNote = COALESCE(?, osasNote), 
          processed_by = ? 
      WHERE id = ?
    ");
    $update->bind_param("ssssii", $status, $charges, $note, $osasNote, $processed_by, $id);
  }

  if ($update->execute()) {
    $update_status = "success";
  } else {
    $update_status = "failed";
  }
  $update->close();
}

// Get filter parameter from URL
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$today = date('Y-m-d');

// Build query based on filter - Only show requests that are Paid in cashier
$query = "SELECT * FROM cert_requests WHERE cashierStatus = 'Paid'";

if ($filter == 'Pending') {
  $query .= " AND (osasStatus = 'Pending' OR osasStatus IS NULL)";
} elseif ($filter == 'Processing') {
  $query .= " AND osasStatus = 'Processing'";
} elseif ($filter == 'Ready for Release') {
  $query .= " AND osasStatus = 'Ready for Release'";
} elseif ($filter == 'Released') {
  $query .= " AND osasStatus = 'Released'";
} elseif ($filter == 'Today') {
  $query .= " AND dateRequested = ?";
}

$query .= " ORDER BY id DESC";

// Execute query with prepared statement for Today filter
if ($filter == 'Today') {
  $stmt = $conn->prepare($query);
  $stmt->bind_param("s", $today);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
} else {
  $result = $conn->query($query);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>OSAS - Certificate Requests</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" href="../CSS/osas_id_requests.css">
  <style>
    /* Compact Calendar Styling */
    .daterangepicker {
      font-family: 'Segoe UI', Arial, sans-serif;
      font-size: 12px !important;
      width: auto !important;
      max-width: 500px;
      padding: 5px;
      border-radius: 4px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .daterangepicker .calendar-table {
      padding: 2px;
      border: none;
    }
    
    .daterangepicker .calendar-table th,
    .daterangepicker .calendar-table td {
      min-width: 26px;
      width: 26px;
      height: 26px;
      line-height: 26px;
      font-size: 11px;
      padding: 0;
      border-radius: 3px;
    }
    
    .daterangepicker td.available:hover,
    .daterangepicker th.available:hover {
      background: #e9ecef;
    }
    
    .daterangepicker td.off {
      color: #adb5bd;
    }
    
    .daterangepicker .calendar {
      padding: 5px;
    }
    
    .daterangepicker .drp-calendar {
      max-width: 240px;
      padding: 5px;
    }
    
    .daterangepicker .drp-buttons {
      padding: 8px;
      border-top: 1px solid #e9ecef;
      margin-top: 5px;
    }
    
    .daterangepicker .drp-selected {
      font-size: 11px;
    }
    
    .daterangepicker .calendar-table table {
      width: 100%;
      margin: 0;
      border-collapse: separate;
      border-spacing: 1px;
    }
    
    .daterangepicker .calendar th {
      font-weight: 500;
      color: #495057;
      background: #f8f9fa;
    }
    
    .daterangepicker .ranges {
      width: 150px;
    }
  </style>
</head>
<body>

<!-- Hidden field for JS alert handling -->
<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<h2>
  <?php
  if ($filter == 'Pending') {
    echo "Pending Certificate Requests";
  } elseif ($filter == 'Processing') {
    echo "Processing Certificate Requests";
  } elseif ($filter == 'Ready for Release') {
    echo "Ready for Release Certificate Requests";
  } elseif ($filter == 'Released') {
    echo "Released Certificate Requests";
  } elseif ($filter == 'Today') {
    echo "Today's Certificate Requests";
  } else {
    echo "All Certificate of Good Moral Requests";
  }
  ?>
</h2>

<!-- Filter Section -->
<div class="filter-container">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" placeholder="Search..." onkeyup="searchTable()">
  </div>
  
  <div class="filter-group date-range-group">
    <input type="text" id="dateRange" class="date-range-input" placeholder="Select date range" autocomplete="off">
    <i class="fas fa-calendar-alt"></i>
  </div>
  
  <div class="filter-group">
    <select id="purposeFilter" class="filter-select" onchange="filterTable()">
      <option value="">Filter by Purpose of Request</option>
      <option value="Realease of Official Transcript of Records">Realease of Official Transcript of Records</option>
      <option value="Transfer Credentials">Transfer Credentials</option>
      <option value="Licensure Examination">Licensure Examination</option>
      <option value="Graduate, medical, law school application">Graduate, medical, law school application</option>
      <option value="Scholarship Application">Scholarship Application</option>
      <option value="Employment Application">Employment Application</option>
    </select>
  </div>
  
  <button class="clear-btn" onclick="clearFilters()">Clear Filters</button>
</div>

<table>
  <tr>
    <th>ID Number</th>
    <th>Name</th>
    <th>Program</th>
    <th>Purpose</th>
    <th>Date Requested</th>
    <th>Official Receipt No.</th>
    <th>Date of Payment</th>
    <th>Date of Release</th>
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
    <td><?= htmlspecialchars($row['officialReceiptNo'] ?: 'Not Set') ?></td>
    <td><?= htmlspecialchars($row['dateOfPayment'] ?: 'Not Set') ?></td>
    <td><?= htmlspecialchars($row['dateReleased'] ?: 'Not Set') ?></td>
    <td><span class="status-btn <?php
      $status = $row['osasStatus'] ?: 'Pending';
      if ($status === 'Ready for Release') {
          echo 'status-ready-for-release';
      } elseif ($status === 'Released') {
          echo 'status-released';
      } else {
          echo strtolower(str_replace(' ', '-', $status));
      }
    ?>"><?= htmlspecialchars($status) ?></span></td>
    <td>
      <button class="action-btn view-btn" onclick="openModal('viewModal<?= $row['id'] ?>')">View</button>
      <button class="action-btn update-btn" onclick="openModal('updateModal<?= $row['id'] ?>')">Update</button>
    </td>
  </tr>

  <!-- View Modal -->
  <div id="viewModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Request Details</h3>
        <span class="close" onclick="closeModal('viewModal<?= $row['id'] ?>')">&times;</span>
      </div>
      <p><strong>ID Number:</strong> <?= htmlspecialchars($row['student_id']) ?></p>
      <p><strong>Name:</strong> <?= htmlspecialchars(trim($row['firstName'] . ' ' . ($row['middleName'] ?? '') . ' ' . $row['lastName'])) ?></p>
      
      <?php
      // Define all fields that should be conditionally shown
      $fields = [
        'Program' => $row['program'] ?? null,
        'Year Level' => $row['yearLevel'] ?? null,
        'Semester' => $row['semester'] ?? null,
        'School Year' => $row['schoolYear'] ?? null,
        'Last Semester Attended' => $row['lastSemesterAttended'] ?? null,
        'Last School Year Attended' => $row['lastSchoolYearAttended'] ?? null,
        'Year Graduated' => $row['yearGraduated'] ?? null,
        'Purpose' => $row['purposeOfRequest'] ?? null,
        'Date Requested' => !empty($row['dateRequested']) ? date('F j, Y', strtotime($row['dateRequested'])) : null,
        'Charges' => !empty($row['charges']) ? '₱' . number_format($row['charges'], 2) : null
      ];

      // Display fields that have values
      foreach ($fields as $label => $value) {
        if (!empty($value) && trim($value) !== '') {
          echo "<p><strong>{$label}:</strong> " . htmlspecialchars($value) . "</p>";
        }
      }
      
      // Always show payment information
      echo "<p><strong>Official Receipt No.:</strong> " . (!empty($row['officialReceiptNo']) ? htmlspecialchars($row['officialReceiptNo']) : 'Not Set') . "</p>";
      echo "<p><strong>Date of Payment:</strong> " . (!empty($row['dateOfPayment']) ? date('F j, Y', strtotime($row['dateOfPayment'])) : 'Not Set') . "</p>";
      
      // Show release date if set
      if (!empty($row['dateReleased'])) {
        echo "<p><strong>Date of Release:</strong> " . date('F j, Y', strtotime($row['dateReleased'])) . "</p>";
      }
      
      // Show status
      echo "<p><strong>Status:</strong> " . htmlspecialchars($row['osasStatus'] ?? 'Pending') . "</p>";
      ?>
    </div>
  </div>

  <!-- Update Modal -->
  <div id="updateModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Update Request</h3>
        <span class="close" onclick="closeModal('updateModal<?= $row['id'] ?>')">&times;</span> 
      </div>
      <form method="POST">
        <input type="hidden" name="id" value="<?= $row['id'] ?>">

        <label>Date of Release:</label>
        <input type="date" name="dateOfRelease" id="dateOfRelease<?= $row['id'] ?>" value="<?= ($row['osasStatus'] === 'Released') ? htmlspecialchars($row['dateReleased'] ?? '') : '' ?>" placeholder="Select date of release...">

        <label>Additional Note (if any):</label>
        <textarea name="note" rows="2" placeholder="Enter additional note..." autocomplete="off" value=""></textarea>
        <input type="hidden" name="prev_osas_note" value="<?= htmlspecialchars($row['osasNote'] ?? '') ?>">

        <label>Status:</label>
        <select name="status" id="statusSelect<?= $row['id'] ?>" required onchange="handleStatusChange(<?= $row['id'] ?>)">
          <?php
          $statuses = ["Pending", "Processing", "Ready for Release", "Released"];
          foreach ($statuses as $s) {
            $selected = ($row['osasStatus'] == $s) ? 'selected' : '';
            echo "<option value='$s' $selected>$s</option>";
          }
          ?>
        </select>

        <button type="submit" name="update_status" class="save-btn">Save Changes</button>
      </form>
    </div>
  </div>
  <?php endwhile; ?>
</table>

<!-- Add jQuery and Date Range Picker JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />

<script>
// Initialize Date Range Picker
$(document).ready(function() {
  // Initialize the date range picker on the correct element
  $('#dateRange').daterangepicker({
    autoUpdateInput: false,
    opens: 'right',
    locale: {
      cancelLabel: 'Clear',
      format: 'MM/DD/YYYY',
      applyLabel: 'Apply',
      fromLabel: 'From',
      toLabel: 'To',
      customRangeLabel: 'Custom',
      weekLabel: 'W',
      daysOfWeek: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
      monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
      firstDay: 1
    },
    ranges: {
      'Today': [moment(), moment()],
      'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
      'Last 7 Days': [moment().subtract(6, 'days'), moment()],
      'Last 30 Days': [moment().subtract(29, 'days'), moment()],
      'This Month': [moment().startOf('month'), moment().endOf('month')],
      'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
    }
  });

  $('#dateRange').on('apply.daterangepicker', function(ev, picker) {
    $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
    filterTable();
  });

  $('#dateRange').on('cancel.daterangepicker', function(ev, picker) {
    $(this).val('');
    filterTable();
  });
});

// Table filtering and search functionality
function searchTable() {
  const input = document.getElementById('searchInput');
  const filter = input.value.toLowerCase();
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;

  for (let i = 1; i < tr.length; i++) {
    // Skip the no results row if it exists
    if (tr[i].id === 'noResults') continue;
    
    let found = false;
    const td = tr[i].getElementsByTagName('td');
    
    for (let j = 0; j < td.length; j++) {
      const cell = td[j];
      if (cell) {
        if (cell.textContent.toLowerCase().indexOf(filter) > -1) {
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
      newRow.innerHTML = '<td colspan="11" style="text-align: center; padding: 20px;">No matching records found</td>';
      table.appendChild(newRow);
    } else {
      noResultsRow.style.display = '';
    }
  } else if (noResultsRow) {
    noResultsRow.style.display = 'none';
  }
}

function filterTable() {
  const purpose = document.getElementById('purposeFilter').value.toLowerCase();
  const dateRange = document.getElementById('dateRange').value;
  
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  let visibleRows = 0;

  // Parse date range if available
  let dateFrom = null;
  let dateTo = null;
  
  if (dateRange) {
    const dates = dateRange.split(' - ');
    if (dates.length === 2) {
      dateFrom = moment(dates[0], 'MM/DD/YYYY').startOf('day').toDate();
      dateTo = moment(dates[1], 'MM/DD/YYYY').endOf('day').toDate();
    }
  }

  // Start from index 1 to skip header row
  for (let i = 1; i < tr.length; i++) {
    if (tr[i].id === 'noResults') continue;
    
    const td = tr[i].getElementsByTagName('td');
    if (td.length < 6) continue; // Skip if not a data row
    
    // Get cell values
    const rowPurpose = td[3]?.textContent.trim().toLowerCase() || ''; // Changed index from 4 to 3 since we removed year level
    const rowDateStr = td[4]?.textContent.trim() || ''; // Changed index from 5 to 4 since we removed year level
    
    // Parse the row date (format: YYYY-MM-DD from the database)
    const rowDate = rowDateStr ? moment(rowDateStr, 'YYYY-MM-DD').toDate() : null;
    
    // Apply filters
    const purposeMatch = !purpose || rowPurpose.toLowerCase() === purpose.toLowerCase();
    
    // Date range filter
    let dateMatch = true;
    if (dateFrom && dateTo && rowDate) {
      // Compare dates using getTime() for accurate comparison
      dateMatch = rowDate.getTime() >= dateFrom.getTime() && 
                 rowDate.getTime() <= dateTo.getTime();
    }
    
    // Show/hide row based on filters
    const shouldShow = purposeMatch && dateMatch;
    tr[i].style.display = shouldShow ? '' : 'none';
    
    if (shouldShow) visibleRows++;
  }
  
  // Show a message if no rows match the filter
  const noResultsRow = document.getElementById('noResults');
  if (visibleRows === 0) {
    if (!noResultsRow) {
      const newRow = document.createElement('tr');
      newRow.id = 'noResults';
      newRow.innerHTML = '<td colspan="11" style="text-align: center; padding: 20px;">No matching records found</td>';
      table.appendChild(newRow);
    } else {
      noResultsRow.style.display = '';
    }
  } else if (noResultsRow) {
    noResultsRow.style.display = 'none';
  }
}

function clearFilters() {
  // Reset all filter inputs
  document.getElementById('searchInput').value = '';
  document.getElementById('purposeFilter').value = '';
  
  // Reset the date range picker
  $('input[name="dateRange"]').val('');
  
  // Show all rows
  const table = document.querySelector('table');
  const tr = table.getElementsByTagName('tr');
  
  for (let i = 1; i < tr.length; i++) {
    if (tr[i].id !== 'noResults') {
      tr[i].style.display = '';
    }
  }
  
  // Hide 'no results' message if it exists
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

// Handle status change - auto-fill date only when Released is selected
function handleStatusChange(rowId) {
  const statusSelect = document.getElementById('statusSelect' + rowId);
  const dateOfRelease = document.getElementById('dateOfRelease' + rowId);
  
  if (statusSelect.value === 'Released') {
    // Auto-fill with current date only if empty
    if (!dateOfRelease.value) {
      const today = new Date().toISOString().split('T')[0];
      dateOfRelease.value = today;
    }
  } else {
    // Clear the date field if status is not 'Released'
    dateOfRelease.value = '';
  }
}

// Alert handling
document.addEventListener("DOMContentLoaded", () => {
  const updateStatus = document.getElementById("updateStatus")?.value || "";
  if (updateStatus) {
    setTimeout(() => {
      switch (updateStatus) {
        case "success":
          alert("✅ Certificate Request updated successfully!");
          const currentFilter = new URLSearchParams(window.location.search).get('filter') || 'All';
          const filterParam = currentFilter !== 'All' ? '&filter=' + encodeURIComponent(currentFilter) : '';
          window.location.href = "?page=osas_certificate" + filterParam;
          break;
        case "failed":
          alert("❌ Failed to update Certificate Request. Please try again.");
          break;
      }
    }, 150);
  }
});
</script>

</body>
</html>

