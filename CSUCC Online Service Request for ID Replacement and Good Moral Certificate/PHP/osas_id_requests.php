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

// Handle status and charges update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $id = $_POST['id'];
  $status = $_POST['status'];
  $charges = $_POST['charges'];
  $note = $_POST['note'];

  $update = $conn->prepare("UPDATE id_requests SET osas_status=?, charges=?, note=?, processed_by=? WHERE id=?");
  $update->bind_param("sssii", $status, $charges, $note, $processed_by, $id);

  if ($update->execute()) {
    $update_status = "success";
  } else {
    $update_status = "failed";
  }
  $update->close();
}

// Fetch all ID requests
$query = "
  SELECT r.*, s.email 
  FROM id_requests r
  JOIN students s ON r.idNumber = s.idNumber
  ORDER BY r.applicationDate DESC
";
$result = $conn->query($query);
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>OSAS - ID Requests</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #f4f9f4;
      margin: 0;
    }

    h2 {
      color: #1b5e20;
      text-align: center;
      margin-bottom: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    th, td {
      padding: 10px 12px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }

    th {
      background: #2e7d32;
      color: white;
    }

    tr:hover {
      background: #f1f8e9;
    }

    .status-btn {
      padding: 5px 10px;
      border: none;
      border-radius: 4px;
      cursor: default;
      color: white;
    }

    .pending { background: #ffb300; }
    .approved { background: #388e3c; }
    .processing { background: #1976d2; }
    .completed { background: #2e7d32; }
    .rejected { background: #d32f2f; }

    .action-btn {
      padding: 5px 8px;
      border: none;
      border-radius: 4px;
      margin-right: 4px;
      cursor: pointer;
      color: white;
    }

    .view-btn { background: #1565c0; }
    .update-btn { background: #2e7d32; }

    /* ====== Modal Styles ====== */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0, 0, 0, 0.5);
    }

    .modal-content {
      background-color: #ffffff;
      margin: 8% auto;
      padding: 20px;
      border-radius: 10px;
      width: 40%;
      box-shadow: 0 5px 10px rgba(0,0,0,0.2);
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: #1b5e20;
      margin-bottom: 10px;
    }

    .close {
      color: #888;
      font-size: 22px;
      font-weight: bold;
      cursor: pointer;
    }

    .modal-content label {
      font-weight: bold;
      margin-top: 8px;
      display: block;
    }

    .modal-content input,
    .modal-content textarea,
    .modal-content select {
      width: 100%;
      padding: 8px;
      border: 1px solid #ccc;
      border-radius: 5px;
      margin-top: 5px;
    }

    .save-btn {
      background-color: #1b5e20;
      color: white;
      border: none;
      padding: 10px 16px;
      border-radius: 6px;
      margin-top: 10px;
      cursor: pointer;
    }

    .save-btn:hover {
      background-color: #388e3c;
    }

    .modal-content p {
      margin: 5px 0;
    }
  </style>
</head>
<body>

<!-- Hidden field for JS alert handling -->
<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<h2>All Student ID Requests</h2>

<table>
  <tr>
    <th>ID Number</th>
    <th>Name</th>
    <th>Program</th>
    <th>Year Level</th>
    <th>Type</th>
    <th>Reason</th>
    <th>Application Date</th>
    <th>Charges</th>
    <th>Status</th>
    <th>Action</th>
  </tr>

  <?php while ($row = $result->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['idNumber']) ?></td>
    <td><?= htmlspecialchars($row['firstName'] . " " . $row['lastName']) ?></td>
    <td><?= htmlspecialchars($row['program']) ?></td>
    <td><?= htmlspecialchars($row['yearLevel']) ?></td>
    <td><?= htmlspecialchars($row['typeOfRequest']) ?></td>
    <td><?= htmlspecialchars($row['reason']) ?></td>
    <td><?= htmlspecialchars($row['applicationDate']) ?></td>
    <td><?= htmlspecialchars($row['charges'] ?: 'To be filled up') ?></td>
    <td><span class="status-btn <?= strtolower(str_replace(' ', '', $row['osas_status'] ?: 'pending')) ?>">
      <?= htmlspecialchars($row['osas_status'] ?: 'Pending') ?></span></td>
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
      <p><strong>ID Number:</strong> <?= htmlspecialchars($row['idNumber']) ?></p>
      <p><strong>Name:</strong> <?= htmlspecialchars($row['firstName'] . " " . $row['lastName']) ?></p>
      <p><strong>Sex:</strong> <?= htmlspecialchars($row['sex']) ?></p>
      <p><strong>Program:</strong> <?= htmlspecialchars($row['program']) ?></p>
      <p><strong>Year Level:</strong> <?= htmlspecialchars($row['yearLevel']) ?></p>
      <p><strong>Type of Request:</strong> <?= htmlspecialchars($row['typeOfRequest']) ?></p>
      <p><strong>Reason:</strong> <?= htmlspecialchars($row['reason']) ?></p>
      <p><strong>Application Date:</strong> <?= htmlspecialchars($row['applicationDate']) ?></p>
      <p><strong>Charges:</strong> <?= htmlspecialchars($row['charges'] ?: 'To be filled up') ?></p>
      <p><strong>Status:</strong> <?= htmlspecialchars($row['osas_status'] ?: 'Pending') ?></p>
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

        <label>Charges:</label>
        <input type="text" name="charges" value="<?= htmlspecialchars($row['charges'] ?: '') ?>" placeholder="Enter charges..." required>

        <label>Additional Note:</label>
        <textarea name="note" rows="2" placeholder="Enter note for student..."><?= htmlspecialchars($row['note']) ?></textarea>

        <label>Status:</label>
        <select name="status" required>
          <?php
          $statuses = ["Pending","Processing","Approved","Completed","Rejected"];
          foreach ($statuses as $s) {
            $selected = ($row['osas_status'] == $s) ? 'selected' : '';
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

<script>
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

// ✅ Alert handling same as personnel_account.js
document.addEventListener("DOMContentLoaded", () => {
  const updateStatus = document.getElementById("updateStatus")?.value || "";
  if (updateStatus) {
    setTimeout(() => {
      switch (updateStatus) {
        case "success":
          alert("✅ ID Request updated successfully!");
          window.location.href = "?page=osas_id_requests";
          break;
        case "failed":
          alert("❌ Failed to update ID Request. Please try again.");
          break;
      }
    }, 150);
  }
});
</script>

</body>
</html>
