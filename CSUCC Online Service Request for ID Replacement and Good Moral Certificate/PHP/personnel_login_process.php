<?php
if (isset($_POST['role'])) {
    session_name('session_' . strtolower($_POST['role']));
}
session_start();

require_once "db_connect.php";

/*
  Default accounts (for first login only)
  Username / Password / Role
  osas / osas123 / Osas
  cashier / cashier123 / Cashier
  idprod / idprod123 / ID_Production
  admin / admin123 / Admin
*/

$default_accounts = [
  'osas' => ['pass' => password_hash('osas123', PASSWORD_DEFAULT), 'role' => 'Osas'],
  'cashier' => ['pass' => password_hash('cashier123', PASSWORD_DEFAULT), 'role' => 'Cashier'],
  'idprod' => ['pass' => password_hash('idprod123', PASSWORD_DEFAULT), 'role' => 'ID_Production'],
  'admin' => ['pass' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'Admin']
];

$username = $_POST['username'];
$password = $_POST['password'];
$selectedRole = $_POST['role'];

// 🔹 Step 1: Check user in database
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // ❌ Invalid password or mismatched role
    if (!password_verify($password, $user['password']) || strcasecmp($user['role'], $selectedRole) !== 0) {
        header("Location: personnel_login.php?error=Invalid username or password");
        exit();
    }

    // ✅ Valid login
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    header("Location: " . strtolower($user['role']) . "_dashboard.php");
    exit();

} elseif (isset($default_accounts[$username])) {
    // 🔹 Step 2: Check default accounts (first-time login)
    $default = $default_accounts[$username];

    if (!password_verify($password, $default['pass']) || strcasecmp($default['role'], $selectedRole) !== 0) {
        header("Location: personnel_login.php?error=Invalid username or password");
        exit();
    }

    // 🧠 Optional: Insert default user into DB if not yet existing
    $check = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $exists = $check->get_result();

    if ($exists->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $username, $default['pass'], $default['role']);
        $insert->execute();
    }

    // ✅ Valid default login
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $default['role'];
    header("Location: " . strtolower($default['role']) . "_dashboard.php");
    exit();

} else {
    // ❌ Username doesn’t exist anywhere
    header("Location: personnel_login.php?error=Invalid username or password");
    exit();
}
?>
