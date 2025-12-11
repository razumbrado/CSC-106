<?php
session_name('session_id_production'); 
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'ID_Production') {
  header("Location: personel_login.php");
  exit();
}

$username = $_SESSION['username'];
$page = isset($_GET['page']) ? $_GET['page'] : 'id_production_dashboard';

// Fetch dashboard statistics
require_once "db_connect.php";

// ID Production Statistics - Count all pending requests
$pendingQuery = "SELECT COUNT(*) as count FROM id_requests WHERE osas_status = 'Completed' AND cashier_status = 'Paid' AND (idprod_status IS NULL OR idprod_status = 'Pending' OR idprod_status = '')";
$pendingResult = $conn->query($pendingQuery);
$pendingCount = $pendingResult->fetch_assoc()['count'];

// Count all processing requests
$processingQuery = "SELECT COUNT(*) as count FROM id_requests WHERE idprod_status = 'Processing'";
$processingResult = $conn->query($processingQuery);
$processingCount = $processingResult->fetch_assoc()['count'];

// Count all printing requests
$printingQuery = "SELECT COUNT(*) as count FROM id_requests WHERE idprod_status = 'Printing'";
$printingResult = $conn->query($printingQuery);
$printingCount = $printingResult->fetch_assoc()['count'];

// Count all ready for release requests
$readyForReleaseQuery = "SELECT COUNT(*) as count FROM id_requests WHERE idprod_status = 'Ready for Release'";
$readyForReleaseResult = $conn->query($readyForReleaseQuery);
$readyForReleaseCount = $readyForReleaseResult->fetch_assoc()['count'];

// Count all released requests
$releasedQuery = "SELECT COUNT(*) as count FROM id_requests WHERE idprod_status = 'Released'";
$releasedResult = $conn->query($releasedQuery);
$releasedCount = $releasedResult->fetch_assoc()['count'];

// Count total paid requests
$totalQuery = "SELECT COUNT(*) as count FROM id_requests WHERE osas_status = 'Completed' AND cashier_status = 'Paid'";
$totalResult = $conn->query($totalQuery);
$totalCount = $totalResult->fetch_assoc()['count'];

// Count today's requests
$today = date('Y-m-d');
$todayQuery = "SELECT COUNT(*) as count FROM id_requests WHERE DATE(applicationDate) = ? AND osas_status = 'Completed' AND cashier_status = 'Paid'";
$todayStmt = $conn->prepare($todayQuery);
$todayStmt->bind_param("s", $today);
$todayStmt->execute();
$todayResult = $todayStmt->get_result();
$todayCount = $todayResult->fetch_assoc()['count'];
$todayStmt->close();

// Don't close connection here - other included pages might need it
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ID PRODUCTION Dashboard | Online Service Request</title>
  <!-- Font Awesome CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
    
    /* ============================== COLOR THEME: Shades of Green ============================== */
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
      font-family: "Poppins", "Segoe UI", Arial, sans-serif;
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
      width: 270px;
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
      display: flex;
      align-items: center;
      padding: 10px 15px;
      border-radius: 8px;
      transition: all 0.3s ease;
      position: relative;
    }

    /* icon inside nav link */
    .nav-links a .nav-icon {
      display: inline-block;
      width: 24px;
      text-align: center;
      margin-right: 12px;
      font-size: 16px;
      opacity: 0.95;
    }

    /* section label inside sidebar */
    .nav-section-label {
      font-size: 13px;
      color: #c8e6c9;
      padding: 8px 15px;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      font-weight: 600;
      margin-top: 10px;
    }

    .nav-sublinks {
      list-style: none;
      padding-left: 12px; /* indent sublinks */
      margin-top: 6px;
    }

    .nav-sublinks li {
      margin: 6px 0;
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

    /* sidebar logout should match nav links */
    .sidebar .sidebar-logout {
      display: flex;
      align-items: center;
      color: white;
      text-decoration: none;
      padding: 10px 15px;
      border-radius: 8px;
      font-weight: 600;
      margin: 6px 0 0;
      transition: all 0.3s ease;
      position: relative;
    }

    .sidebar .sidebar-logout .nav-icon {
      width: 24px;
      text-align: center;
      margin-right: 12px;
      font-size: 16px;
      opacity: 0.95;
    }

    /* ==============================
       MAIN CONTENT AREA
    ============================== */
    .main-content {
      margin-left: 270px;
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
    .idProd-container {
      background: var(--white);
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.1);
    }

    .idProd-container h2 {
      color: var(--primary-dark);
      margin-bottom: 30px;
      font-size: 24px;
      border-bottom: 2px solid #e0e0e0;
      padding-bottom: 10px;
    }

    /* Stats Section */
    .stats-section {
      margin-bottom: 30px;
    }

    .stats-section-title {
      color: #555;
      font-size: 18px;
      margin-bottom: 15px;
      display: flex;
      align-items: center;
    }

    .stats-section-title i {
      margin-right: 10px;
      color: var(--primary);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
      gap: 25px;
      margin-bottom: 20px;
    }

    .stat-card {
      background: white;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
      border-left: 4px solid var(--primary);
      display: flex;
      flex-direction: column;
      height: 100%;
      position: relative;
      overflow: hidden;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.15);
    }

    .stat-card.pending { 
      border-left-color: #ff9800;
      background: linear-gradient(135deg, #fff8e1 0%, #ffffff 100%);
    }
    
    .stat-card.processing { 
      border-left-color: #2196f3;
      background: linear-gradient(135deg, #e3f2fd 0%, #ffffff 100%);
    }
    
    .stat-card.printing { 
      border-left-color: #3f51b5;
      background: linear-gradient(135deg, #e8eaf6 0%, #ffffff 100%);
    }
    
    .stat-card.ready { 
      border-left-color: #4caf50;
      background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 100%);
    }
    
    .stat-card.released { 
      border-left-color: #009688;
      background: linear-gradient(135deg, #e0f2f1 0%, #ffffff 100%);
    }
    
    .stat-card.total { 
      border-left-color: #9c27b0;
      background: linear-gradient(135deg, #f3e5f5 0%, #ffffff 100%);
    }
    
    .stat-card.today { 
      border-left-color: #ff5722;
      background: linear-gradient(135deg, #fbe9e7 0%, #ffffff 100%);
    }

    .stat-card h3 {
      font-size: 16px;
      color: #666;
      font-weight: 500;
      text-transform: uppercase;
      margin: 0 0 10px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .stat-card .stat-number {
      font-size: 32px;
      font-weight: 700;
      color: var(--primary-dark);
      margin: 10px 0;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
    }

    .stat-card .stat-description {
      font-size: 14px;
      color: #888;
      margin-top: auto;
    }

    .stat-card i {
      font-size: 18px;
      margin-left: 8px;
      color: inherit;
      transition: transform 0.3s ease;
    }

    .stat-card:hover i {
      transform: scale(1.2);
    }

    .card-footer {
      margin-top: auto;
      padding-top: 10px;
      border-top: 1px solid #eee;
    }

    .view-all {
      display: inline-flex;
      align-items: center;
      color: var(--primary);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: color 0.2s;
    }

    .view-all:hover {
      color: var(--primary-dark);
    }

    .view-all i {
      font-size: 10px;
      margin-left: 5px;
      transition: transform 0.2s;
    }

    .view-all:hover i {
      transform: translateX(3px);
    }
  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div>
      <div class="sidebar-header">
        <div style="display: flex; flex-direction: column; align-items: center; margin-bottom: 10px;">
          <div style="width: 80px; height: 80px; background: #4caf50; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
            <i class="fas fa-user" style="font-size: 40px; color: #033605ff;"></i>
          </div>
       
          <p>Logged in as <strong><?= htmlspecialchars($username) ?></strong></p>
        </div>
      </div>

      <ul class="nav-links">
        <li>
          <a href="?page=id_production_dashboard" class="<?= $page == 'id_production_dashboard' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt nav-icon" aria-hidden="true"></i>
            Dashboard
          </a>
        </li>

        <!-- Student Request section with ID Requests only -->
        <li class="nav-section">
          <div class="nav-section-label">Student Requests</div>
          <ul class="nav-sublinks">
            <li>
              <a href="?page=id_production" class="<?= $page == 'id_production' ? 'active' : '' ?>">
                <i class="fas fa-id-card nav-icon" aria-hidden="true"></i>
                ID Requests
              </a>
            </li>
          </ul>
        </li>

        <!-- Settings section with My Account as a sublink -->
        <li class="nav-section">
          <div class="nav-section-label">Settings</div>
          <ul class="nav-sublinks">
            <li>
              <a href="?page=personnel_account" class="<?= $page == 'personnel_account' ? 'active' : '' ?>">
                <i class="fas fa-user-cog nav-icon" aria-hidden="true"></i>
                My Account
              </a>
            </li>
            <li>
              <a href="personnel_logout.php?role=ID_Production" class="sidebar-logout">
                <i class="fas fa-sign-out-alt nav-icon" aria-hidden="true"></i>
                Logout
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <div class="main-content">
    <!-- HEADER -->
    <header>
      <div class="logo">Online Service Request</div>
    </header>

    <!-- PAGE CONTENT -->
    <div class="content">
      <?php
        if ($page == 'id_production_dashboard') {
      ?>
          <div class="idProd-container">
            <h2>ID Production Dashboard</h2>
            
            <!-- ID Production Statistics -->
            <div class="stats-section">
              <h3 class="stats-section-title">
                <i class="fas fa-id-card"></i> ID Production Statistics
              </h3>
              <div class="stats-grid">
                <!-- Pending Requests -->
                <div class="stat-card pending">
                  <h3>Pending <i class="fas fa-clock"></i></h3>
                  <div class="stat-number"><?php echo $pendingCount; ?></div>
                  <div class="stat-description">Awaiting processing</div>
                  <div class="card-footer">
                    <a href="?page=id_production&status=Pending" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Processing -->
                <div class="stat-card processing">
                  <h3>Processing <i class="fas fa-cog"></i></h3>
                  <div class="stat-number"><?php echo $processingCount; ?></div>
                  <div class="stat-description">ID is being processed</div>
                  <div class="card-footer">
                    <a href="?page=id_production&status=Processing" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Printing -->
                <div class="stat-card printing">
                  <h3>Printing <i class="fas fa-print"></i></h3>
                  <div class="stat-number"><?php echo $printingCount; ?></div>
                  <div class="stat-description">ID is being printed</div>
                  <div class="card-footer">
                    <a href="?page=id_production&status=Printing" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Ready for Release -->
                <div class="stat-card ready">
                  <h3>Ready for Release <i class="fas fa-check-circle"></i></h3>
                  <div class="stat-number"><?php echo $readyForReleaseCount; ?></div>
                  <div class="stat-description">Ready for pickup</div>
                  <div class="card-footer">
                    <a href="?page=id_production&status=Ready for Release" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Released -->
                <div class="stat-card released">
                  <h3>Released <i class="fas fa-check-double"></i></h3>
                  <div class="stat-number"><?php echo $releasedCount; ?></div>
                  <div class="stat-description">ID has been released</div>
                  <div class="card-footer">
                    <a href="?page=id_production&status=Released" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Total Requests -->
                <div class="stat-card total">
                  <h3>Total Requests <i class="fas fa-clipboard-list"></i></h3>
                  <div class="stat-number"><?php echo $totalCount; ?></div>
                  <div class="stat-description">All paid ID requests</div>
                  <div class="card-footer">
                    <a href="?page=id_production" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>

                <!-- Today's Requests -->
                <div class="stat-card today">
                  <h3>Today's Requests <i class="fas fa-calendar-day"></i></h3>
                  <div class="stat-number"><?php echo $todayCount; ?></div>
                  <div class="stat-description">New paid requests today</div>
                  <div class="card-footer">
                    <a href="?page=id_production&today=1" class="view-all">
                      View all <i class="fas fa-arrow-right"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
            
          </div>
      <?php
        } elseif ($page == 'id_production') {
          include('id_production.php');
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

