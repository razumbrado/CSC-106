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

// Get filter parameters
$questionFilter = isset($_GET['question']) ? (int)$_GET['question'] : null;
$typeFilter = isset($_GET['type']) ? $_GET['type'] : null;

// Build WHERE conditions for filtering
$whereConditions = [];
$params = [];
$types = '';

if ($questionFilter) {
    $whereConditions[] = "fr.question_id = ?";
    $params[] = $questionFilter;
    $types .= 'i';
}

if ($typeFilter) {
    $whereConditions[] = "fq.question_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get filtered statistics
$baseQuery = "FROM feedback_responses fr JOIN feedback_questions fq ON fr.question_id = fq.question_id";
$filteredQuery = $baseQuery . ($whereClause ? ' ' . $whereClause : '');

// Total responses
$totalResponsesQuery = "SELECT COUNT(*) as count $filteredQuery";
$totalResponsesStmt = !empty($params) ? 
    $conn->prepare($totalResponsesQuery) : 
    $conn->query($totalResponsesQuery);

if (!empty($params)) {
    $totalResponsesStmt->bind_param($types, ...$params);
    $totalResponsesStmt->execute();
    $totalResponses = $totalResponsesStmt->get_result()->fetch_assoc()['count'];
} else {
    $totalResponses = $totalResponsesStmt->fetch_assoc()['count'];
}

// Unique students
$uniqueStudentsQuery = "SELECT COUNT(DISTINCT fr.idNumber) as count $filteredQuery";
$uniqueStudentsStmt = !empty($params) ? 
    $conn->prepare($uniqueStudentsQuery) : 
    $conn->query($uniqueStudentsQuery);

if (!empty($params)) {
    $uniqueStudentsStmt->bind_param($types, ...$params);
    $uniqueStudentsStmt->execute();
    $uniqueStudents = $uniqueStudentsStmt->get_result()->fetch_assoc()['count'];
} else {
    $uniqueStudents = $uniqueStudentsStmt->fetch_assoc()['count'];
}

// Get filtered question types
$questionTypesQuery = "SELECT fq.question_type, COUNT(*) as count $filteredQuery GROUP BY fq.question_type";
$questionTypesStmt = !empty($params) ? 
    $conn->prepare($questionTypesQuery) : 
    $conn->query($questionTypesQuery);

if (!empty($params)) {
    $questionTypesStmt->bind_param($types, ...$params);
    $questionTypesStmt->execute();
    $questionTypes = $questionTypesStmt->get_result();
} else {
    $questionTypes = $questionTypesStmt;
}

// Get total questions (unfiltered)
$totalQuestions = $conn->query("SELECT COUNT(*) as count FROM feedback_questions WHERE is_active = 1")->fetch_assoc()['count'];
$avgResponseRate = ($totalQuestions > 0 && $uniqueStudents > 0) ? round(($totalResponses / ($totalQuestions * $uniqueStudents)) * 100, 1) : 0;

// Get rating statistics with filters
$ratingStatsQuery = "
    SELECT 
        AVG(CAST(response AS DECIMAL(3,1))) as avg_rating,
        MIN(CAST(response AS DECIMAL(3,1))) as min_rating,
        MAX(CAST(response AS DECIMAL(3,1))) as max_rating,
        COUNT(*) as total_ratings
    FROM feedback_responses fr 
    JOIN feedback_questions fq ON fr.question_id = fq.question_id 
    WHERE fq.question_type = 'rating'
";

$ratingParams = [];
$ratingTypes = '';

if ($questionFilter) {
    $ratingStatsQuery .= " AND fr.question_id = ?";
    $ratingParams[] = $questionFilter;
    $ratingTypes .= 'i';
}

if ($typeFilter && $typeFilter == 'rating') {
    // This is already handled by the WHERE clause, but keeping for consistency
}

$ratingStats = !empty($ratingParams) ? 
    $conn->prepare($ratingStatsQuery) : 
    $conn->query($ratingStatsQuery);

if (!empty($ratingParams)) {
    $ratingStats->bind_param($ratingTypes, ...$ratingParams);
    $ratingStats->execute();
    $ratingStats = $ratingStats->get_result();
}

$ratingData = $ratingStats->fetch_assoc();

// Get responses by date (last 30 days) - with filters
$responsesByDateQuery = "
    SELECT DATE(fr.created_at) as date, COUNT(*) as count 
    FROM feedback_responses fr
    JOIN feedback_questions fq ON fr.question_id = fq.question_id
    WHERE fr.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
";

$responsesByDateParams = [];
$responsesByDateTypes = '';

if ($questionFilter) {
    $responsesByDateQuery .= " AND fr.question_id = ?";
    $responsesByDateParams[] = $questionFilter;
    $responsesByDateTypes .= 'i';
}

if ($typeFilter) {
    $responsesByDateQuery .= " AND fq.question_type = ?";
    $responsesByDateParams[] = $typeFilter;
    $responsesByDateTypes .= 's';
}

$responsesByDateQuery .= " GROUP BY DATE(created_at) ORDER BY date";

$responsesByDate = !empty($responsesByDateParams) ? 
    $conn->prepare($responsesByDateQuery) : 
    $conn->query($responsesByDateQuery);

if (!empty($responsesByDateParams)) {
    $responsesByDate->bind_param($responsesByDateTypes, ...$responsesByDateParams);
    $responsesByDate->execute();
    $responsesByDate = $responsesByDate->get_result();
}

// Get recent responses with student info and filters
$recentResponsesQuery = "
    SELECT 
        fr.id,
        fr.question_id,
        fr.idNumber,
        fr.response,
        fr.created_at,
        fq.question_text,
        fq.question_type,
        s.firstName,
        s.lastName
    FROM feedback_responses fr
    JOIN feedback_questions fq ON fr.question_id = fq.question_id
    JOIN students s ON fr.idNumber = s.idNumber
    $whereClause
    ORDER BY fr.created_at DESC
    LIMIT 50
";

$recentResponses = !empty($params) ? 
    $conn->prepare($recentResponsesQuery) : 
    $conn->query($recentResponsesQuery);

if (!empty($params)) {
    $recentResponses->bind_param($types, ...$params);
    $recentResponses->execute();
    $recentResponses = $recentResponses->get_result();
}

// Get rating distribution for chart with filters
$ratingDistributionQuery = "
    SELECT 
        CAST(response AS DECIMAL(3,1)) as rating,
        COUNT(*) as count
    FROM feedback_responses fr 
    JOIN feedback_questions fq ON fr.question_id = fq.question_id 
    WHERE fq.question_type = 'rating'
";

$ratingParams = [];
$ratingTypes = '';

if ($questionFilter) {
    $ratingDistributionQuery .= " AND fr.question_id = ?";
    $ratingParams[] = $questionFilter;
    $ratingTypes .= 'i';
}

$ratingDistributionQuery .= " GROUP BY CAST(response AS DECIMAL(3,1)) ORDER BY rating";

$ratingDistribution = !empty($ratingParams) ? 
    $conn->prepare($ratingDistributionQuery) : 
    $conn->query($ratingDistributionQuery);

if (!empty($ratingParams)) {
    $ratingDistribution->bind_param($ratingTypes, ...$ratingParams);
    $ratingDistribution->execute();
    $ratingDistribution = $ratingDistribution->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>OSAS - Student Responses Analytics</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" href="../CSS/osas_response.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container">
  <div class="header">
    <h1><i class="fas fa-chart-line"></i> Student Responses Analytics</h1>
    <p>Comprehensive analysis of student feedback and responses</p>
  </div>

  <!-- Statistics Cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <h3><i class="fas fa-question-circle"></i> Active Questions</h3>
      <div class="number"><?php echo $totalQuestions; ?></div>
      <div class="label">Total feedback questions</div>
    </div>
    
    <div class="stat-card">
      <h3><i class="fas fa-comments"></i> Total Responses</h3>
      <div class="number"><?php echo $totalResponses; ?></div>
      <div class="label">All student responses</div>
    </div>
    
    <div class="stat-card">
      <h3><i class="fas fa-users"></i> Unique Students</h3>
      <div class="number"><?php echo $uniqueStudents; ?></div>
      <div class="label">Students who responded</div>
    </div>
    
    <div class="stat-card">
      <h3><i class="fas fa-percentage"></i> Response Rate</h3>
      <div class="number"><?php echo $avgResponseRate; ?>%</div>
      <div class="label">Average response rate</div>
    </div>
  </div>

  <!-- Filter Section -->
  <div class="filter-section">
    <div class="filter-header">
      <h3><i class="fas fa-filter"></i> Filter Responses</h3>
      <?php if ($questionFilter || $typeFilter): ?>
        <div class="active-filters">
          <span class="filter-badge">Active Filters</span>
          <?php if ($questionFilter): ?>
            <span class="filter-tag">Question: <?php 
              $q = $conn->query("SELECT question_text FROM feedback_questions WHERE question_id = $questionFilter")->fetch_assoc();
              echo htmlspecialchars(substr($q['question_text'], 0, 20)) . '...';
            ?></span>
          <?php endif; ?>
          <?php if ($typeFilter): ?>
            <span class="filter-tag">Type: <?php echo ucfirst($typeFilter); ?></span>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    
    <div class="filter-controls">
      <div class="filter-group">
        <label for="questionFilter">Filter by Question:</label>
        <select id="questionFilter">
          <option value="">All Questions</option>
          <?php
          $questions = $conn->query("SELECT question_id, question_text FROM feedback_questions WHERE is_active = 1 ORDER BY question_text");
          while($q = $questions->fetch_assoc()) {
            $selected = $questionFilter == $q['question_id'] ? 'selected' : '';
            echo "<option value='{$q['question_id']}' $selected>" . htmlspecialchars(substr($q['question_text'], 0, 50)) . "...</option>";
          }
          ?>
        </select>
      </div>
      
      <div class="filter-group">
        <label for="typeFilter">Filter by Type:</label>
        <select id="typeFilter">
          <option value="">All Types</option>
          <option value="rating" <?php echo $typeFilter == 'rating' ? 'selected' : ''; ?>>Rating</option>
          <option value="text" <?php echo $typeFilter == 'text' ? 'selected' : ''; ?>>Text</option>
          <option value="multiple_choice" <?php echo $typeFilter == 'multiple_choice' ? 'selected' : ''; ?>>Multiple Choice</option>
        </select>
      </div>
      
      <div class="filter-actions">
        <button class="btn-filter" onclick="applyFilters()">
          <i class="fas fa-filter"></i> Apply Filters
        </button>
        
        <?php if ($questionFilter || $typeFilter): ?>
          <a href="osas_dashboard.php?page=osas_response" class="btn-filter btn-clear">
            <i class="fas fa-times"></i> Clear Filters
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Charts Grid -->
  <div class="content-grid">
    <div class="chart-container">
      <h2><i class="fas fa-chart-pie"></i> Question Type Distribution</h2>
      <div class="chart-wrapper">
        <canvas id="questionTypeChart"></canvas>
      </div>
    </div>
    
    <div class="chart-container">
      <h2><i class="fas fa-star"></i> Rating Distribution</h2>
      <div class="chart-wrapper">
        <canvas id="ratingChart"></canvas>
      </div>
    </div>
    
    <div class="chart-container">
      <h2><i class="fas fa-calendar"></i> Responses Over Time (Last 30 Days)</h2>
      <div class="chart-wrapper">
        <canvas id="timelineChart"></canvas>
      </div>
    </div>
    
    <div class="chart-container">
      <h2><i class="fas fa-chart-bar"></i> Rating Statistics</h2>
      <div class="chart-wrapper">
        <canvas id="ratingStatsChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Responses Table -->
  <div class="responses-table">
    <h2><i class="fas fa-table"></i> Recent Student Responses</h2>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>ID Number</th>
            <th>Student Name</th>
            <th>Question</th>
            <th>Type</th>
            <th>Response</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recentResponses->num_rows > 0): ?>
            <?php while($response = $recentResponses->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($response['idNumber']); ?></td>
                <td><?php echo htmlspecialchars($response['firstName'] . ' ' . $response['lastName']); ?></td>
                <td class="response-text" title="<?php echo htmlspecialchars($response['question_text']); ?>">
                  <?php echo htmlspecialchars(substr($response['question_text'], 0, 50)); ?>...
                </td>
                <td>
                  <span class="question-type type-<?php echo $response['question_type']; ?>">
                    <?php echo ucfirst($response['question_type']); ?>
                  </span>
                </td>
                <td>
                  <?php if ($response['question_type'] == 'rating'): ?>
                    <div class="rating-display">
                      <span class="stars"><?php echo str_repeat('★', (int)$response['response']); ?></span>
                      <span>(<?php echo $response['response']; ?>/5)</span>
                    </div>
                  <?php else: ?>
                    <span class="response-text" title="<?php echo htmlspecialchars($response['response']); ?>">
                      <?php echo htmlspecialchars(substr($response['response'], 0, 30)); ?>...
                    </span>
                  <?php endif; ?>
                </td>
                <td><?php echo date('M j, Y H:i', strtotime($response['created_at'])); ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="no-data">No responses found</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// Question Type Distribution Chart
const questionTypeCtx = document.getElementById('questionTypeChart').getContext('2d');
const questionTypeData = <?php
  $types = [];
  $counts = [];
  while($row = $questionTypes->fetch_assoc()) {
    $types[] = ucfirst($row['question_type']);
    $counts[] = $row['count'];
  }
  echo json_encode(['labels' => $types, 'data' => $counts]);
?>;

new Chart(questionTypeCtx, {
  type: 'doughnut',
  data: {
    labels: questionTypeData.labels,
    datasets: [{
      data: questionTypeData.data,
      backgroundColor: ['#2e7d32', '#66bb6a', '#4caf50', '#81c784'],
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        position: 'bottom'
      }
    }
  }
});

// Rating Distribution Chart
const ratingCtx = document.getElementById('ratingChart').getContext('2d');
const ratingData = <?php
  $ratings = [];
  $counts = [];
  while($row = $ratingDistribution->fetch_assoc()) {
    $ratings[] = $row['rating'] . ' stars';
    $counts[] = $row['count'];
  }
  echo json_encode(['labels' => $ratings, 'data' => $counts]);
?>;

new Chart(ratingCtx, {
  type: 'bar',
  data: {
    labels: ratingData.labels,
    datasets: [{
      label: 'Number of Responses',
      data: ratingData.data,
      backgroundColor: '#66bb6a',
      borderRadius: 5
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          stepSize: 1
        }
      }
    }
  }
});

// Timeline Chart
const timelineCtx = document.getElementById('timelineChart').getContext('2d');
const timelineData = <?php
  $dates = [];
  $counts = [];
  while($row = $responsesByDate->fetch_assoc()) {
    $dates[] = date('M j', strtotime($row['date']));
    $counts[] = $row['count'];
  }
  echo json_encode(['labels' => $dates, 'data' => $counts]);
?>;

new Chart(timelineCtx, {
  type: 'line',
  data: {
    labels: timelineData.labels,
    datasets: [{
      label: 'Responses per Day',
      data: timelineData.data,
      borderColor: '#2e7d32',
      backgroundColor: 'rgba(46, 125, 50, 0.1)',
      tension: 0.4,
      fill: true
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          stepSize: 1
        }
      }
    }
  }
});

// Rating Statistics Chart
const ratingStatsCtx = document.getElementById('ratingStatsChart').getContext('2d');
new Chart(ratingStatsCtx, {
  type: 'radar',
  data: {
    labels: ['Average', 'Minimum', 'Maximum'],
    datasets: [{
      label: 'Rating Statistics',
      data: [
        <?php echo $ratingData['avg_rating'] ?: 0; ?>,
        <?php echo $ratingData['min_rating'] ?: 0; ?>,
        <?php echo $ratingData['max_rating'] ?: 0; ?>
      ],
      backgroundColor: 'rgba(46, 125, 50, 0.2)',
      borderColor: '#2e7d32',
      pointBackgroundColor: '#2e7d32',
      pointBorderColor: '#fff',
      pointHoverBackgroundColor: '#fff',
      pointHoverBorderColor: '#2e7d32'
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      r: {
        beginAtZero: true,
        max: 5,
        ticks: {
          stepSize: 1
        }
      }
    }
  }
});

// Filter functionality
function applyFilters() {
  const questionFilter = document.getElementById('questionFilter').value;
  const typeFilter = document.getElementById('typeFilter').value;
  const button = event.target;
  
  // Add loading state
  button.disabled = true;
  button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
  
  // Build URL parameters
  const params = new URLSearchParams();
  if (questionFilter) params.append('question', questionFilter);
  if (typeFilter) params.append('type', typeFilter);
  
  // Reload page with filters after a short delay for visual feedback
  setTimeout(() => {
    window.location.href = 'osas_dashboard.php?page=osas_response' + (params.toString() ? '&' + params.toString() : '');
  }, 300);
}

// Handle Enter key in filter dropdowns
document.getElementById('questionFilter').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') applyFilters();
});

document.getElementById('typeFilter').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') applyFilters();
});

// Auto-refresh every 30 seconds
setTimeout(() => {
  window.location.reload();
}, 30000);
</script>

</body>
</html>

