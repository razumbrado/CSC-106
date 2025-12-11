<?php
require_once "db_connect.php";

if (!isset($_SESSION['username'])) {
  header("Location: personnel_login.php");
  exit();
}

$username = $_SESSION['username'];

// Fetch user info
$stmt = $conn->prepare("SELECT first_name, last_name, email, username, password FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$update_status = ""; 
$error_message = "";

// Handle update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $new_first = trim($_POST['first_name']);
  $new_last = trim($_POST['last_name']);
  $new_email = trim($_POST['email']);
  $new_username = trim($_POST['username']);
  $old_password = trim($_POST['old_password']);
  $new_password = trim($_POST['new_password']);
  $confirm_password = trim($_POST['confirm_password']);

  if (empty($new_username)) {
    $update_status = "empty_username";
  } else {
    if (!empty($old_password) || !empty($new_password) || !empty($confirm_password)) {
      if (password_verify($old_password, $user['password'])) {
        if (strlen($new_password) < 8) {
          $update_status = "short_password";
        } elseif ($new_password !== $confirm_password) {
          $update_status = "password_mismatch";
        } elseif (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $new_password)) {
          $update_status = "weak_password";
        } else {
          $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
          $update = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, username=?, password=? WHERE username=?");
          $update->bind_param("ssssss", $new_first, $new_last, $new_email, $new_username, $hashed_password, $username);
          if ($update->execute()) {
            $_SESSION['username'] = $new_username;
            $update_status = "success";

            // 🔁 Re-fetch updated data
            $stmt = $conn->prepare("SELECT first_name, last_name, email, username, password FROM users WHERE username=?");
            $stmt->bind_param("s", $new_username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
          } else {
            $update_status = "failed";
          }
          $update->close();
        }
      } else {
        $error_message = "❌ Incorrect old password!";
      }
    } else {
      $update = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, username=? WHERE username=?");
      $update->bind_param("sssss", $new_first, $new_last, $new_email, $new_username, $username);
      if ($update->execute()) {
        $_SESSION['username'] = $new_username;
        $update_status = "success";

        // 🔁 Re-fetch updated data
        $stmt = $conn->prepare("SELECT first_name, last_name, email, username, password FROM users WHERE username=?");
        $stmt->bind_param("s", $new_username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
      } else {
        $update_status = "failed";
      }
      $update->close();
    }
  }
}

$conn->close();
?>

<!-- ========================= HTML ========================= -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<!-- Hidden data for JS -->
<input type="hidden" id="updateStatus" value="<?= htmlspecialchars($update_status) ?>">

<div class="account-wrapper">
  <form method="POST" class="account-form" id="accountForm" onsubmit="return validateBeforeSubmit();">

    <!-- LEFT BOX -->
    <div class="account-box">
      <h2>Profile Information</h2>

      <label>First Name</label>
      <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>

      <label>Last Name</label>
      <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>

      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

      <label>Username</label>
      <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
    </div>

    <!-- RIGHT BOX -->
    <div class="account-box">
      <h2>Change Password</h2>

      <label>Old Password</label>
      <div class="password-wrapper">
        <input type="password" name="old_password" id="old_password" placeholder="Enter current password">
        <i class="fa-solid fa-eye toggle-eye" data-target="old_password"></i>
      </div>
      <small class="error-text" id="old-pass-error"><?= $error_message ?></small>

      <label>New Password</label>
      <div class="password-wrapper">
        <input type="password" name="new_password" id="new_password" placeholder="Enter new password">
        <i class="fa-solid fa-eye toggle-eye" data-target="new_password"></i>
      </div>
      <small id="strength-text"></small>

      <label>Confirm Password</label>
      <div class="password-wrapper">
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter new password">
        <i class="fa-solid fa-eye toggle-eye" data-target="confirm_password"></i>
      </div>
      <small id="confirm-error" class="error-text"></small>
    </div>

    <div class="submit-box">
      <button type="submit">💾 Update Account</button>
    </div>
  </form>
</div>

<!-- ========================= JS LINK ========================= -->
<script src="../JS/personnel_account.js"></script>

<!-- ========================= STYLE ========================= -->
<style>
/* (same style as before, no change) */
body {
  font-family: "Poppins", sans-serif;
  background: #f6f8f6;
}

.account-wrapper {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: stretch;
  gap: 25px;
  margin-top: 40px;
}

.account-form {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 25px;
  width: 100%;
  max-width: 1000px;
}

.account-box {
  background: #fff;
  border-radius: 12px;
  padding: 25px;
  flex: 1;
  min-width: 380px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.08);
  border-top: 4px solid #2e7d32;
  display: flex;
  flex-direction: column;
}

.account-box h2 {
  color: #1b5e20;
  text-align: center;
  margin-bottom: 15px;
  font-size: 20px;
}

.account-form label {
  font-weight: 600;
  color: #2e7d32;
  margin-top: 10px;
}

.account-form input {
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 14px;
  width: 100%;
  transition: border 0.2s;
}

.account-form input:focus {
  border-color: #2e7d32;
  outline: none;
}

.password-wrapper {
  position: relative;
}

.password-wrapper input {
  width: 100%;
  padding-right: 40px;
}

.toggle-eye {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #777;
  cursor: pointer;
}

.toggle-eye:hover {
  color: #2e7d32;
}

.submit-box {
  width: 100%;
  display: flex;
  justify-content: center;
  margin-top: 10px;
}

.account-form button {
  background: #2e7d32;
  color: #fff;
  border: none;
  padding: 12px 40px;
  border-radius: 10px;
  cursor: pointer;
  font-size: 15px;
  font-weight: 600;
}

.account-form button:hover {
  background: #1b5e20;
}

.error-text {
  color: red;
  font-size: 13px;
  margin-top: 3px;
}

#strength-text {
  font-weight: 600;
  font-size: 13px;
  margin-top: 3px;
}

@media (max-width: 850px) {
  .account-form {
    flex-direction: column;
  }
  .account-box {
    width: 90%;
  }
}
</style>
