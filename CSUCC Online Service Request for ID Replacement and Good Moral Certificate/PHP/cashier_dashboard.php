<?php
session_name('session_cashier'); // for Cashier dashboard
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Cashier') {
  header("Location: personnel_login.php");
  exit();
}


$username = $_SESSION['username'];
$page = isset($_GET['page']) ? $_GET['page'] : 'cashier_dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CASHIER Dashboard | Online Service Request</title>

  <style>
    /* ==============================
       COLOR THEME: Shades of Green
    ============================== */
    :root {
      --primary: #2e7d32;
      --primary-light: #4caf50;
      --primary-dark: #1b5e20;
      --hover-gradient: linear-gradient(90deg, #66bb6a, #43a047);
      --background: #f4f9f4;
      --white: #ffffff;
      --text-dark: #1c1c1c;
      --gray: #e0e0e0;
      --divider: rgba(255, 255, 255, 0.2);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", Arial, sans-serif;
    }

    body {
      display: flex;
      min-height: 100vh;
      background: var(--background);
    }

    /* ==============================
       SIDEBAR
    ============================== */
    .sidebar {
      width: 250px;
      background: rgba(5, 65, 30, 0.959);
      color: white;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      padding: 20px;
    }

    .sidebar-header {
      text-align: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 1px solid var(--divider);
    }

    .sidebar-header h2 {
      margin-bottom: 5px;
      font-size: 25px;
      color: #e8f5e9;
    }

    .sidebar-header p {
      font-size: 16px;
      color: #c8e6c9;
    }

    .nav-links {
      list-style: none;
      padding: 0;
      margin-top: 15px;
    }

    .nav-links li {
      margin: 8px 0;
    }

    .nav-links a {
      color: white;
      text-decoration: none;
      display: block;
      padding: 10px 15px;
      border-radius: 8px;
      transition: all 0.3s ease;
      position: relative;
    }

    .nav-links a:hover,
    .nav-links a.active {
      background: linear-gradient(90deg,rgb(91, 146, 120),rgb(3, 75, 47));
      color: #ffffff;
      transform: translateX(4px);
      box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }

    .nav-links a:hover::before,
    .nav-links a.active::before {
      content: "";
      position: absolute;
      left: 0;
      top: 0;
      height: 100%;
      width: 4px;
      background: #a5d6a7;
      border-radius: 0 4px 4px 0;
    }

    /* ==============================
       MAIN CONTENT AREA
    ============================== */
    .main-content {
      margin-left: 250px;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      width: calc(100% - 250px);
    }

    /* HEADER */
    header {
      background: var(--white);
      padding: 15px 25px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .logo {
      font-weight: bold;
      color: var(--primary-dark);
      font-size: 18px;
    }

    .logout-btn {
      background: var(--primary);
      color: white;
      padding: 8px 15px;
      border-radius: 6px;
      text-decoration: none;
      transition: 0.3s;
    }

    .logout-btn:hover {
      background: var(--primary-dark);
    }

    /* CONTENT AREA */
    .content {
      flex: 1;
      padding: 40px;
      background: var(--background);
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* FOOTER */
    footer {
      background: var(--white);
      padding: 15px;
      text-align: center;
      color: #555;
      font-size: 14px;
      box-shadow: 0 -2px 5px rgba(0,0,0,0.05);
    }

    /* DASHBOARD EXAMPLE */
    .cashier-container {
      background: var(--white);
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.1);
    }

    .cashier-container h2 {
      color: var(--primary-dark);
      margin-bottom: 10px;
    }
  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div>
      <div class="sidebar-header">
        <h2>Welcome, Cashier!</h2>
        <p>Logged in as <strong><?= htmlspecialchars($username) ?></strong></p>
      </div>

      <ul class="nav-links">
        <li><a href="?page=cashier_dashboard" class="<?= $page == 'cashier_dashboard' ? 'active' : '' ?>">Dashboard</a></li>
        <li><a href="?page=osas_id_requests" class="<?= $page == 'osas_id_requests' ? 'active' : '' ?>">ID Requests</a></li>
        <li><a href="?page=personnel_account" class="<?= $page == 'personnel_account' ? 'active' : '' ?>">My Account</a></li>
      </ul>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <div class="main-content">
    <!-- HEADER -->
    <header>
      <div class="logo">Online Service Request</div>
      <a href="personnel_logout.php" class="logout-btn">Logout</a>
    </header>

    <!-- PAGE CONTENT -->
    <div class="content">
      <?php
        if ($page == 'cashier_dashboard') {
      ?>
          <div class="cashier-container">
            <h2>Cashier</h2>
          </div>
      <?php
        } elseif ($page == 'osas_id_requests') {
          include('osas_id_requests.php');
        } elseif ($page == 'personnel_account') {
          include('personnel_account.php');
        } else {
          echo "<p>Page not found.</p>";
        }
      ?>
    </div>

    <!-- FOOTER -->
    <footer>
      © <?= date("Y") ?> Online Service Request System — OSAS
    </footer>
  </div>

</body>
</html>

