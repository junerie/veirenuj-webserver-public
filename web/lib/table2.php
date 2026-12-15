<?php
/*****************************
 *
 * Author: Junerie N. Vicoy
 * 
 * WARNING: This system is protected.
 * Unauthorized modifications may break the entire system.
 * DO NOT EDIT unless you know what you're doing.
 *
 ******************************/
require_once __DIR__ . '/../api/routeros_api.class.php';
require_once __DIR__ . '/../config/config.php';

$API = new RouterosAPI();
$API->debug = false;
$API->timeout = 3;
$API->attempts = 3;
$API->delay = 3;

if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    die('<div class="alert alert-danger">Failed to connect to Mikrotik</div>');
}

$users = $API->comm("/ip/hotspot/user/print");
$allProfiles = $API->comm("/ip/hotspot/user/profile/print");
$scripts = $API->comm("/system/script/print");

$profiles = [];
$currentRevenue = 0;  // Total all profiles used vouchers
$currentSales = [];   // Monthly revenue per profile
$todaySales = [];
$monthSales = [];

// Parse system scripts for today/month sales
foreach ($scripts as $s) {
    if (!empty($s['name']) && isset($s['source'])) {
        $name = trim(strtolower($s['name']));
        $value = (float)trim($s['source']); 

        if (strpos($name, 'today-') === 0) {
            $profileName = substr($name, 6);
            if (!isset($todaySales[$profileName])) $todaySales[$profileName] = 0;
            $todaySales[$profileName] += $value;
        } elseif (strpos($name, 'month-') === 0) {
            $profileName = substr($name, 6);
            if (!isset($monthSales[$profileName])) $monthSales[$profileName] = 0;
            $monthSales[$profileName] += $value;
        }
    }
}

// Total revenue across all profiles
$currentRevenue = array_sum($monthSales);

foreach ($allProfiles as $p) {
    if (!empty($p['name'])) {
        $profiles[$p['name']] = ["used"=>[], "unused"=>[], "invalid"=>[], "total_generated"=>[]];
    }
}

// Parse hotspot users
foreach ($users as $u) {
    if (empty($u['profile'])) continue;
    $profile = $u['profile'];
    $name = $u['name'] ?? '';
    $comment = $u['comment'] ?? '';
    $used = isset($u['uptime']) && $u['uptime'] !== "0s";
    $disabled = $u['disabled'] ?? "false";

    $uptime = $u['uptime'] ?? '';
    $uptimelimit = $u['limit-uptime'] ?? '';

    $parts = explode("|", $comment);
    $price = isset($parts[1]) ? (float)$parts[1] : 0;

    $status = "unused";
    if ($disabled === "true") $status = "invalid";
    elseif ($used) $status = "used";

    if (!isset($profiles[$profile])) {
        $profiles[$profile] = ["used"=>[], "unused"=>[], "invalid"=>[], "total_generated"=>[]];
    }

    $profiles[$profile][$status][] = [
        "code"=>$name,
        "price"=>$price,
        "uptime"=>$uptime,
        "uptimelimit"=>$uptimelimit
    ];

    if (!isset($profiles[$profile]["total_generated"][$price])) {
        $profiles[$profile]["total_generated"][$price] = 0;
    }
    $profiles[$profile]["total_generated"][$price]++;

    // Update per-profile current sales
    if ($status === "used") {
        if (!isset($currentSales[$profile])) $currentSales[$profile] = 0;
        $currentSales[$profile] += $price;
    }
}

// Leaderboard monthly
$leaderboardMonthly = [];
foreach ($monthSales as $profile => $amount) {
    $leaderboardMonthly[$profile] = $amount;
}
arsort($leaderboardMonthly);

// Voucher counts per profile from files
$dataDir = "C:/xampp/htdocs/data";
$voucherCounts = [];

if (is_dir($dataDir)) {
    $files = glob($dataDir . '/*.txt');
    foreach ($files as $file) {
        $filename = basename($file, ".txt");

        if (preg_match('/^(.*?)_(\d{4}-\d{2})-\d{2}_\d{2}-\d{2}-\d{2}$/', $filename, $matches)) {
            $profileName = strtolower($matches[1]);
            $monthKey = $matches[2]; // e.g. "2025-09"
        } else {
            continue;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $segments = explode("|", $line);
            $price = 0;
            foreach ($segments as $seg) {
                $seg = trim($seg);
                if (preg_match('/price:\s*₱?([\d\.]+)/i', $seg, $matches)) {
                    $price = floatval($matches[1]);
                    break;
                }
            }

            if ($price > 0) {
                if (!isset($voucherCounts[$profileName])) $voucherCounts[$profileName] = [];
                if (!isset($voucherCounts[$profileName][$monthKey])) $voucherCounts[$profileName][$monthKey] = [];
                if (!isset($voucherCounts[$profileName][$monthKey][$price])) $voucherCounts[$profileName][$monthKey][$price] = 0;
                $voucherCounts[$profileName][$monthKey][$price]++;
            }
        }
    }
}

function parseTimeToSeconds($time) {
    if (empty($time) || $time === "0s") return 0;
    
    $totalSeconds = 0;
    
    // Handle different time formats like "1d2h3m4s"
    if (preg_match('/(\d+)d/', $time, $matches)) {
        $totalSeconds += $matches[1] * 24 * 60 * 60;
    }
    if (preg_match('/(\d+)h/', $time, $matches)) {
        $totalSeconds += $matches[1] * 60 * 60;
    }
    if (preg_match('/(\d+)m/', $time, $matches)) {
        $totalSeconds += $matches[1] * 60;
    }
    if (preg_match('/(\d+)s/', $time, $matches)) {
        $totalSeconds += $matches[1];
    }
    
    return $totalSeconds;
}

function secondsToTime($seconds) {
    if ($seconds <= 0) return "0s";
    
    $days = floor($seconds / (24 * 60 * 60));
    $seconds %= (24 * 60 * 60);
    $hours = floor($seconds / (60 * 60));
    $seconds %= (60 * 60);
    $minutes = floor($seconds / 60);
    $seconds %= 60;
    
    $timeString = "";
    if ($days > 0) $timeString .= $days . "d";
    if ($hours > 0) $timeString .= $hours . "h";
    if ($minutes > 0) $timeString .= $minutes . "m";
    if ($seconds > 0) $timeString .= $seconds . "s";
    
    return $timeString ?: "0s";
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
body { 
    background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
    min-height: 100vh;
    font-family: 'Segoe UI', Roboto, Arial, sans-serif;
    margin: 0;
    padding: 0;
    color: #2d3748;
}

/* === Team Sales Card === */
.card.team-sales-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%) !important;
    color: white !important;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    border: none;
}

.card.team-sales-card h5,
.card.team-sales-card .big-value,
.card.team-sales-card .small-label {
    color: #ffffff !important;
}

/* === Leaderboard Card === */
.card.leaderboard-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%) !important;
    color: white !important;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    border: none;
    height: 100%;
}

.card.leaderboard-card h6,
.card.leaderboard-card li {
    color: #ffffff !important;
}

/* === Leaderboard Badge Numbers === */
.card.leaderboard-card .badge {
    font-weight: bold !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    font-size: 0.9rem !important;
    background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%) !important;
    color: white !important;
}

/* === Responsive Improvements === */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table th, .table td {
    white-space: nowrap;
    font-size: 0.875rem;
    padding: 0.5rem;
}

.leaderboard-container {
    width: 100%;
}

/* Extra small devices (phones, less than 576px) */
@media (max-width: 575.98px) {
    .table th, .table td {
        font-size: 0.75rem;
        padding: 0.25rem;
    }
    
    .modal-dialog {
        margin: 10px;
        max-width: calc(100% - 20px);
        width: 100%;
    }
    
    .modal-dialog.modal-xl {
        max-width: calc(100% - 20px);
    }
    
    .modal-body {
        padding: 0.5rem;
    }
    
    .card-header h5 {
        font-size: 1.1rem;
    }
    
    .big-value {
        font-size: 1.5rem;
    }
    
    .small-label {
        font-size: 0.9rem;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .card.team-sales-card {
        padding: 15px;
    }
    
    .card.leaderboard-card {
        padding: 15px;
    }
    
    .scrollable-container {
        max-height: 120px;
    }
    
    /* Ensure table is responsive on small screens */
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    /* Make table cells more compact on small screens */
    .table td, .table th {
        white-space: nowrap;
        padding: 0.25rem;
    }
}

/* Small devices (landscape phones, 576px and up) */
@media (min-width: 576px) and (max-width: 767.98px) {
    .table th, .table td {
        font-size: 0.8rem;
        padding: 0.375rem;
    }
    
    .big-value {
        font-size: 1.8rem;
    }
    
    .card.team-sales-card {
        padding: 20px;
    }
}

/* Medium devices (tablets, 768px and up) */
@media (min-width: 768px) {
    .d-flex.flex-column.flex-lg-row {
        flex-direction: row !important;
    }
    
    .align-items-start.align-items-lg-center {
        align-items: center !important;
    }
    
    .leaderboard-container {
        width: 40%;
        min-width: 250px;
    }
}

/* === Card Styles === */
.card {
    background: linear-gradient(145deg, #ffffff 0%, #f8f9ff 100%);
    border: none;
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    margin-bottom: 20px;
}

.card-header {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%);
    color: white;
    border-radius: 20px 20px 0 0 !important;
    border-bottom: none;
}

.card-body {
    padding: 1.5rem;
}

/* === Dashboard Value Cards === */
.value-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%);
    color: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.value-card .card-title {
    font-size: 1rem;
    margin-bottom: 10px;
    color: rgba(255, 255, 255, 0.9);
}

.value-card .value {
    font-size: 1.8rem;
    font-weight: bold;
    margin: 5px 0;
}

/* === Profile Cards === */
.profile-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%);
    color: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    cursor: pointer;
    transition: transform 0.2s;
    height: 100%;
}

.profile-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.profile-card h5 {
    font-size: 1.5rem;
    margin-bottom: 15px;
}

.profile-card .stats {
    display: flex;
    justify-content: space-between;
    margin-top: 15px;
}

.profile-card .stat-item {
    text-align: center;
}

.profile-card .stat-value {
    font-size: 1.3rem;
    font-weight: bold;
}

.profile-card .stat-label {
    font-size: 0.8rem;
    opacity: 0.8;
}

/* === Chart Container === */
.chart-container {
    position: relative;
    height: 300px;
    margin: 20px 0;
}

/* === Chart Filter === */
.chart-filter {
  background: #2a2235;
  color: #ffe593;
  border: 2px solid #58afd1;
  border-radius: 8px;
  padding: 10px 13px;
  font-size: 1rem;
  font-weight: 600;
  font-family: "Roboto", sans-serif;
  outline: none;
  cursor: pointer;
  transition: all 0.3s ease;
  appearance: none; /* removes default arrow */
  background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg width='14' height='10' viewBox='0 0 14 10' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath fill='%23ffe593' d='M7 10L0 0h14z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 10px center;
}

.chart-filter:hover {
  background: #352b44;
  border-color: #ffe593;
  color: #fff;
  box-shadow: 0 0 10px #58afd1;
}

.chart-filter:focus {
  outline: none;
  box-shadow: 0 0 15px #58afd1;
}


/* === Buttons === */
button.glass3 {
  transition: all 0.1s ease-in-out;
  border-color: rgba(255, 255, 255, 0.6);
  border-image: none;
  border-style: double;
  border-width: 1px;
}
.glass3:before {
  position: absolute;
  content: "";
  top: -2px;
  left: 2%;
  width: 96%;
  height: 2px;
  background: linear-gradient(
    to right,
    rgba(0,0,0,0) 0%,
    rgba(0,0,0,0.75) 15%,
    rgba(0,0,0,0.9) 50%,
    rgba(0,0,0,0.75) 85%,
    rgba(0,0,0,0) 100%
  );
  z-index: 1;
}

.glass3:after {
  position: absolute;
  content: "";
  top: 100%;
  left: 2%;
  width: 96%;
  height: 2px;
  background: linear-gradient(
    to right,
    rgba(0,0,0,0) 0%,
    rgba(0,0,0,0.5) 5%,
    rgba(0,0,0,0.9) 50%,
    rgba(0,0,0,0.5) 95%,
    rgba(0,0,0,0) 100%
  );
  z-index: 1;
}

button:hover.clear-a {
    color: rgba(255, 255, 255, 0.99);
    text-shadow: 0px 0px 2px rgba(255, 255, 255, 0.99), 0px 0px 4px rgba(255, 255, 255, 0.75);
    border-color: rgba(255, 255, 255, 0.4);
    box-shadow:
      0 1px 0 0 rgba(255, 255, 255, 0.4) inset,
      0 2px 6px rgba(0, 0, 0, 0.5),
      0 10px rgba(0, 0, 0, 0.05) inset,
      0 0 5px 2px rgba(255, 255, 255, 0.75),
      0 0 10px 2px rgba(255, 255, 255, 0.75) inset;
}

glass3hover {
  position: relative;
  top: -30px;
  left: -1px;
  width: 198px;
  height: 41px;
  line-height: 36px;
  border-radius: 6px;
  color: #000;
  background: radial-gradient(
    ellipse at center,
    rgba(255,255,255,1) 0%,
    rgba(255,255,255,0) 100%
  ); /* W3C */
  opacity: 0.0;
  transition: all 0.3s ease-in-out;
  z-index: 2;
  box-shadow: 0 0 6px 3px rgba(255,255,255,0.5);
  border: 2px groove rgba(255,255,255,0.5);
}

div:hover.glass3hover {
  opacity: 1.0;
}


/* === Modal Styles === */
.modal-content {
    border-radius: 15px;
    border: none;
}

.modal-header {
    border-radius: 15px 15px 0 0;
}

@media (max-width: 576px) {
  .modal-dialog {
    width: 100%;
    max-width: 100%;
    margin: 0;
  }

  .modal-content {
    height: 100vh;         /* Full height */
    border-radius: 0;      /* Remove rounded corners for fullscreen feel */
  }

  .modal-body {
    overflow-y: auto;      /* Allow vertical scroll if content is long */
  }
}

/* === Progress Bars === */
.progress {
    height: 10px;
    border-radius: 5px;
    margin: 10px 0;
}

/* === Typography === */
h1, h2, h3, h4, h5, h6 {
    font-weight: 600;
    color: #ffffff;
}

.text-white {
    color: #ffffff !important;
}

.text-muted {
    color: rgba(255, 255, 255, 0.7) !important;
}
    </style>
</head>
<body class="p-3" style="padding-top: 80px;">

<div class="table2-dashboard-container" id="mainContent" style="margin-top: 80px;">
<div class="container-fluid">
    <div class="row mb-3 align-items-stretch">
        <!-- Team Sales Card -->
        <div class="col-md-8 mb-4">
            <div class="card team-sales-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start" style="padding-left: 20px; padding-right: 20px;">
                    <div>
                        <h5 class="mb-4"><i class="fas fa-chart-line me-2"></i>Voucher Team Sales</h5>
                        <div class="big-value mb-3" style="padding-left: 2rem;">₱<?php echo number_format($currentRevenue, 2); ?></div>
                        <div class="small-label" style="padding-left: 2rem;">Total Revenue</div>
                    </div>
                </div>
                
                <!-- Chart Filter Controls -->
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-white mb-0"><i class="fas fa-chart-bar me-2"></i>Sales Comparison</h6>
                        <div>
                            <select id="chartFilter" class="chart-filter">
                                <option value="current">Current Leaderboard</option>
                                <option value="monthly">Monthly View</option>
                                <option value="yearly">Yearly View</option>
                            </select>
                        </div>
                    </div>
                    <div style="height: 300px; position: relative;">
                        <canvas id="monthlySalesChart"></canvas>
                    </div>
                </div>
                
                <!-- Chart explanation -->
                <div class="mt-3">
                    <div class="chart-instruction">
                        <i class="fas fa-info-circle"></i>Use the filter above to switch between current leaderboard data and historical views.
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Leaderboard Card (Separated) -->
        <div class="col-md-4 mb-4">
            <div class="card leaderboard-card h-100">
                <h6 class="mb-3 text-white" style="font-size: 1.3rem; font-weight: 600; padding-left: 20px; padding-top: 20px;"><i class="fas fa-trophy me-2"></i> Monthly Leaderboard</h6>
                <div class="scrollable-container" style="max-height: 300px; margin: 0 20px 20px 20px;">
                    <ul class="list-unstyled leaderboard mb-0">
                    <?php $rank = 1; foreach ($leaderboardMonthly as $profile=>$amount): ?>
                        <li class="py-2">
                            <span class="badge bg-white text-dark me-2" style="font-weight: bold !important; border: 1px solid rgba(255, 255, 255, 0.3) !important; font-size: 0.9rem !important; background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%) !important; color: white !important;"><?php echo $rank; ?></span>
                            <b><?php echo htmlspecialchars($profile); ?></b> — ₱<?php echo number_format($amount,2); ?>
                        </li>
                    <?php $rank++; endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <?php foreach ($profiles as $profile=>$data): ?>
            <?php
                $profileKey = strtolower($profile);
                $salesMonth = $monthSales[$profileKey] ?? 0;
                $salesToday = $todaySales[$profileKey] ?? 0;
            ?>
            <div class="col-md-3 mb-4">
                <div class="card profile-card text-center">
                    <div class="profile-icon-container mb-2 mx-auto">
                        <i class="fas fa-user-alt profile-icon" style="color:white;"></i>
                    </div>
                    <h6 class="profile-name"style="color:white;"><?php echo htmlspecialchars($profile); ?></h6>

                    <div class="stats-section">
                        <div class="stat-item">
                            <div class="big-value">₱<?php echo number_format($salesMonth, 2); ?></div>
                            <div class="small-label">Monthly Revenue</div>
                        </div>

                        <div class="stat-item">
                            <div class="big-value text-warning">₱<?php echo number_format($salesToday, 2); ?></div>
                            <div class="small-label">Today's Sales</div>
                        </div>
                    </div>

                    <div class="mt-3">
                         <button class="btn btn-primary w-100 mb-2 glass3"
                            data-bs-toggle="modal"
                            data-bs-target="#profileModal"
                            onclick="loadProfileData('<?php echo $profile; ?>')">
                        <i class="fas fa-eye me-1"></i>View Details
                    </button>

                         <button class="btn btn-secondary w-100 mb-2 glass3"
                              onclick="openGenerateModal('<?php echo $profile; ?>')">
                         <i class="fas fa-plus me-1"></i>Generate Vouchers
                    </button>

                        <button class="btn btn-outline-danger w-100 glass3"
                            onclick="resetProfileScript('<?php echo $profile; ?>')"
                            title="Reset sales counter for this profile">
                            <i class="fas fa-undo me-1"></i>Reset
                     </button>
                </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Profile Modal -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="profileModalTitle"><i class="fas fa-user-circle me-2"></i>Profile Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="input-group mb-3">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" id="searchBox" class="form-control" placeholder="Search voucher...">
        </div>

        <div class="mb-3">
            <label for="monthFilter"><b>Filter by Month:</b></label>
            <select id="monthFilter" class="form-select">
                <option value="">All Months</option>
            </select>
        </div>

        <div class="mb-3" id="totalGenerated"></div>

        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="table-light">
              <tr>
                <th>Used Not Expired</th>
                <th>Unused</th>
                <th>Invalid</th>
              </tr>
            </thead>
            <tbody id="profileModalBody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Generate Modal -->
<div class="modal fade" id="generateModal" tabindex="-1" aria-labelledby="generateModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="generateModalTitle"><i class="fas fa-ticket-alt me-2"></i>Generate Vouchers</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="generateModalBody">Loading...</div>
    </div>
  </div>
</div>

<script>
const stats = <?php echo json_encode($profiles); ?>;
const leaderboardData = <?php echo json_encode($leaderboardMonthly); ?>;
const monthSalesData = <?php echo json_encode($monthSales); ?>;
const todaySalesData = <?php echo json_encode($todaySales); ?>;

// Show current time
function updateDateTime() {
    const now = new Date();
    const options = { 
        year: 'numeric', month: 'long', day: 'numeric', 
        hour: 'numeric', minute: 'numeric', second: 'numeric',
        hour12: true 
    };
    const element = document.getElementById('teamSalesDateTime');
    if (element) {
        element.textContent = now.toLocaleString(undefined, options);
    }
}

// Function to create monthly sales chart
function createSalesChart(viewType = 'current') {
    const ctx = document.getElementById('monthlySalesChart');
    if (!ctx) {
        return;
    }
    
    // Show only current leaderboard data
    if (viewType === 'current') {
        // Extract profile names
        const profiles = Object.keys(leaderboardData);
        
        // If no profiles, return early
        if (profiles.length === 0) {
            return;
        }
        
        // Create labels
        const labels = ['Current'];
        
        // Prepare dataset for each profile
        const datasets = profiles.map((profile, index) => {
            // Current data
            const profileData = [leaderboardData[profile] ? leaderboardData[profile] : 0];
            
            // Define colors for each profile
            const colors = [
                'rgba(255, 99, 132, 0.7)',
                'rgba(54, 162, 235, 0.7)',
                'rgba(255, 205, 86, 0.7)',
                'rgba(75, 192, 192, 0.7)',
                'rgba(153, 102, 255, 0.7)',
                'rgba(255, 159, 64, 0.7)'
            ];
            
            const borderColors = [
                'rgba(255, 99, 132, 1)',
                'rgba(54, 162, 235, 1)',
                'rgba(255, 205, 86, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(153, 102, 255, 1)',
                'rgba(255, 159, 64, 1)'
            ];
            
            return {
                label: profile,
                data: profileData,
                backgroundColor: colors[index % colors.length],
                borderColor: borderColors[index % borderColors.length],
                borderWidth: 1
            };
        });
        
        // Destroy existing chart if it exists
        if (window.salesChartInstance) {
            window.salesChartInstance.destroy();
        }
        
        // Create new chart
        window.salesChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                aspectRatio: 2,
                plugins: {
                    legend: {
                        labels: {
                            color: 'rgba(255, 255, 255, 0.8)',
                            padding: 20
                        },
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ₱' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.8)',
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.8)',
                            autoSkip: false,
                            maxRotation: 45,
                            minRotation: 45
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    }
                },
                layout: {
                    padding: {
                        top: 20,
                        right: 20,
                        bottom: 20,
                        left: 20
                    }
                }
            }
        });
        return;
    }
    
    // For monthly and yearly views, we would need historical data
    // For now, we'll just show the current data
    const profiles = Object.keys(leaderboardData);
    
    // If no profiles, return early
    if (profiles.length === 0) {
        return;
    }
    
    // Create labels
    const labels = ['Current'];
    
    // Prepare dataset for each profile
    const datasets = profiles.map((profile, index) => {
        // Current data
        const profileData = [leaderboardData[profile] ? leaderboardData[profile] : 0];
        
        // Define colors for each profile
        const colors = [
            'rgba(255, 99, 132, 0.7)',
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 205, 86, 0.7)',
            'rgba(75, 192, 192, 0.7)',
            'rgba(153, 102, 255, 0.7)',
            'rgba(255, 159, 64, 0.7)'
        ];
        
        const borderColors = [
            'rgba(255, 99, 132, 1)',
            'rgba(54, 162, 235, 1)',
            'rgba(255, 205, 86, 1)',
            'rgba(75, 192, 192, 1)',
            'rgba(153, 102, 255, 1)',
            'rgba(255, 159, 64, 1)'
        ];
        
        return {
            label: profile,
            data: profileData,
            backgroundColor: colors[index % colors.length],
            borderColor: borderColors[index % borderColors.length],
            borderWidth: 1
        };
    });
    
    // Destroy existing chart if it exists
    if (window.salesChartInstance) {
        window.salesChartInstance.destroy();
    }
    
    // Create new chart
    window.salesChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            aspectRatio: 2,
            plugins: {
                legend: {
                    labels: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        padding: 20
                    },
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ₱' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.8)',
                        autoSkip: false,
                        maxRotation: 45,
                        minRotation: 45
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            },
            layout: {
                padding: {
                    top: 20,
                    right: 20,
                    bottom: 20,
                    left: 20
                }
            }
        }
    });
}

// Initialize chart and filter controls
function initSalesChart() {
    // Set up filter change event
    const filterSelect = document.getElementById('chartFilter');
    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            createSalesChart(this.value);
        });
    }
    
    // Create initial chart with current leaderboard data
    createSalesChart('current');
}

// Initialize chart when DOM is ready
// For AJAX loading, we need to call initSalesChart directly
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        updateDateTime();
        setInterval(updateDateTime, 1000);
        initSalesChart();
    });
} else {
    // DOM is already loaded (e.g., when loaded via AJAX)
    updateDateTime();
    setInterval(updateDateTime, 1000);
    initSalesChart();
}

function closeSidebar() {
  const sidebarEl = document.getElementById('sidebarMenu');
  if (sidebarEl && typeof bootstrap !== 'undefined') {
    let sidebarOffcanvas = bootstrap.Offcanvas.getInstance(sidebarEl);
    if (!sidebarOffcanvas) {
      sidebarOffcanvas = new bootstrap.Offcanvas(sidebarEl);
    }
    sidebarOffcanvas.hide();
  }

  // 🔧 Force cleanup of any leftover backdrop elements
  setTimeout(() => {
    document.querySelectorAll('.offcanvas-backdrop').forEach(backdrop => {
      backdrop.remove();
    });
    // Also remove any leftover backdrop classes from body
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
  }, 300); // Wait for Bootstrap's hide animation to complete

  // 🔧 Option 2: alisin agad ang focus/active sa lahat ng sidebar buttons
  document.querySelectorAll('.sidebar .btn').forEach(btn => {
    btn.blur();                // tanggalin focus outline
    btn.classList.remove('active'); // siguraduhin nawala ang active class
  });
}

// Attach to navbar links
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".nav-link").forEach(link => {
    link.addEventListener("click", () => {
      closeSidebar();
    });
  });
});

// Load profile modal data (unchanged)
function loadProfileData(profile){
    const data = stats[profile];
    let vouchersByMonth = {};

    displayTotalsPerPrice(profile);

    fetch(`../config/${profile}.txt`)
        .then(res => res.text())
        .then(text => {
            const lines = text.split("\n").filter(l => l.trim() !== "");
            lines.forEach(line => {
                const parts = line.split("|");
                if(parts.length < 6) return;
                const price = parseFloat(parts[4]).toFixed(2);
                const datetime = parts[5];
                const month = datetime.substr(0,7);
                if(!vouchersByMonth[month]) vouchersByMonth[month] = [];
                vouchersByMonth[month].push({price: price});
            });

            const monthDropdown = document.getElementById('monthFilter');
            monthDropdown.innerHTML = '<option value="">All Months</option>';
            Object.keys(vouchersByMonth).sort().forEach(m => {
                const option = document.createElement('option');
                option.value = m;
                option.text = m;
                monthDropdown.appendChild(option);
            });

            monthDropdown.onchange = function(){
                displayTotalsPerPrice(profile);
            };
        });

    let maxRows = Math.max(data.used.length, data.unused.length, data.invalid.length);
    let html = "";
    for(let i=0;i<maxRows;i++){
        html += "<tr>";
        
        // Used vouchers with remaining time calculation
        if (data.used[i]) {
            let usedVoucher = data.used[i];
            let usedHtml = `<td class="voucher-cell">${usedVoucher.code} — ₱${parseFloat(usedVoucher.price).toFixed(2)}</td>`;
            
            // Calculate remaining time if both uptime and uptimelimit are available
            if (usedVoucher.uptime && usedVoucher.uptimelimit && usedVoucher.uptime !== "0s" && usedVoucher.uptimelimit !== "0s") {
                // Parse uptime and uptimelimit to seconds
                let uptimeSeconds = 0;
                let limitSeconds = 0;
                
                // Parse uptime
                if (usedVoucher.uptime.match(/(\d+)d/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)d/)[1]) * 24 * 60 * 60;
                if (usedVoucher.uptime.match(/(\d+)h/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)h/)[1]) * 60 * 60;
                if (usedVoucher.uptime.match(/(\d+)m/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)m/)[1]) * 60;
                if (usedVoucher.uptime.match(/(\d+)s/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)s/)[1]);
                
                // Parse uptimelimit
                if (usedVoucher.uptimelimit.match(/(\d+)d/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)d/)[1]) * 24 * 60 * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)h/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)h/)[1]) * 60 * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)m/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)m/)[1]) * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)s/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)s/)[1]);
                
                // Calculate remaining time
                let remainingSeconds = limitSeconds - uptimeSeconds;
                
                if (remainingSeconds > 0) {
                    // Convert seconds back to time format
                    let days = Math.floor(remainingSeconds / (24 * 60 * 60));
                    remainingSeconds %= (24 * 60 * 60);
                    let hours = Math.floor(remainingSeconds / (60 * 60));
                    remainingSeconds %= (60 * 60);
                    let minutes = Math.floor(remainingSeconds / 60);
                    let seconds = remainingSeconds % 60;
                    
                    let remainingTime = "";
                    if (days > 0) remainingTime += days + "d";
                    if (hours > 0) remainingTime += hours + "h";
                    if (minutes > 0) remainingTime += minutes + "m";
                    if (seconds > 0) remainingTime += seconds + "s";
                    
                    if (remainingTime === "") remainingTime = "0s";
                    
                    usedHtml = `<td class="voucher-cell">${usedVoucher.code} — ₱${parseFloat(usedVoucher.price).toFixed(2)}<br><small class="text-muted">Remaining: ${remainingTime}</small></td>`;
                }
            }
            html += usedHtml;
        } else {
            html += "<td class='voucher-cell'></td>";
        }
        
        html += data.unused[i] ? `<td class="voucher-cell">${data.unused[i].code} — ₱${parseFloat(data.unused[i].price).toFixed(2)}</td>` : "<td class='voucher-cell'></td>";
        html += data.invalid[i] ? `<td class="voucher-cell">${data.invalid[i].code} — ₱${parseFloat(data.invalid[i].price).toFixed(2)}</td>` : "<td class='voucher-cell'></td>";
        html += "</tr>";
    }

    const tbody = document.getElementById("profileModalBody");
    tbody.innerHTML = html;

    // ✅ Add live search filter
    const searchBox = document.getElementById('searchBox');
    searchBox.value = "";
    searchBox.oninput = function(){
        const term = this.value.toLowerCase();
        const rows = tbody.querySelectorAll("tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(term) ? "" : "none";
        });
    };
    
    // Ensure the modal is properly displayed on small screens
    const modal = document.getElementById('profileModal');
    if (modal) {
        modal.addEventListener('shown.bs.modal', function () {
            // Force reflow to ensure proper rendering on small screens
            this.style.display = 'block';
            this.offsetHeight; // Trigger reflow
            this.style.display = '';
        });
    }
}

function displayTotalsPerPrice(profileName, selectedMonth = ""){
    const voucherCounts = <?php echo json_encode($voucherCounts); ?>;
    const key = profileName.toLowerCase();

    let html = "<b>Total Generated per Profile:</b><br>";

    if(!voucherCounts[key]){
        html += "<i>No vouchers found for this profile</i>";
    } else {
        let data = voucherCounts[key];

        // ✅ If a month is selected, filter by that month
        if(selectedMonth){
            if(!data[selectedMonth]){
                html += `<i>No vouchers found for ${selectedMonth}</i>`;
                document.getElementById("totalGenerated").innerHTML = html;
                return;
            }
            data = { [selectedMonth]: data[selectedMonth] };
        }

        for(let month in data){
            html += `<b>${month}</b><br>`;
            for(let price in data[month]){
                html += `₱${parseFloat(price).toFixed(2)}: ${data[month][price]} pcs<br>`;
            }
            html += "<br>";
        }
    }
    document.getElementById("totalGenerated").innerHTML = html;
}

//generate button
function openGenerateModal(profile) {
    const modalTitle = document.getElementById('generateModalTitle');
    const modalBody = document.getElementById('generateModalBody');

    modalTitle.innerText = "Generate Vouchers for " + profile;
    modalBody.innerHTML = '<div class="text-center p-3">Loading...</div>';

    // Load a separate PHP file to handle voucher generation form
    fetch('lib/generate.php?profile=' + encodeURIComponent(profile))
        .then(response => response.text())
        .then(html => {
            modalBody.innerHTML = html;
        })
        .catch(() => {
            modalBody.innerHTML = '<div class="alert alert-danger">Failed to load generator.</div>';
        });

    // Show the modal (Bootstrap 5)
    const generateModal = new bootstrap.Modal(document.getElementById('generateModal'));
    generateModal.show();
}
//search
function loadProfileData(profile){
    const data = stats[profile];
    let vouchersByMonth = {};

    displayTotalsPerPrice(profile);

    fetch(`../config/${profile}.txt`)
        .then(res => res.text())
        .then(text => {
            const lines = text.split("\n").filter(l => l.trim() !== "");
            lines.forEach(line => {
                const parts = line.split("|");
                if(parts.length < 6) return;
                const price = parseFloat(parts[4]).toFixed(2);
                const datetime = parts[5];
                const month = datetime.substr(0,7);
                if(!vouchersByMonth[month]) vouchersByMonth[month] = [];
                vouchersByMonth[month].push({price: price});
            });

            const monthDropdown = document.getElementById('monthFilter');
            monthDropdown.innerHTML = '<option value="">All Months</option>';
            Object.keys(vouchersByMonth).sort().forEach(m => {
                const option = document.createElement('option');
                option.value = m;
                option.text = m;
                monthDropdown.appendChild(option);
            });

            monthDropdown.onchange = function(){
                displayTotalsPerPrice(profile);
            };
        });

    let maxRows = Math.max(data.used.length, data.unused.length, data.invalid.length);
    let html = "";
    for(let i=0;i<maxRows;i++){
        html += "<tr>";
        
        // Used vouchers with remaining time calculation
        if (data.used[i]) {
            let usedVoucher = data.used[i];
            let usedHtml = `<td class="voucher-cell">${usedVoucher.code} — ₱${parseFloat(usedVoucher.price).toFixed(2)}</td>`;
            
            // Calculate remaining time if both uptime and uptimelimit are available
            if (usedVoucher.uptime && usedVoucher.uptimelimit && usedVoucher.uptime !== "0s" && usedVoucher.uptimelimit !== "0s") {
                // Parse uptime and uptimelimit to seconds
                let uptimeSeconds = 0;
                let limitSeconds = 0;
                
                // Parse uptime
                if (usedVoucher.uptime.match(/(\d+)d/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)d/)[1]) * 24 * 60 * 60;
                if (usedVoucher.uptime.match(/(\d+)h/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)h/)[1]) * 60 * 60;
                if (usedVoucher.uptime.match(/(\d+)m/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)m/)[1]) * 60;
                if (usedVoucher.uptime.match(/(\d+)s/)) uptimeSeconds += parseInt(usedVoucher.uptime.match(/(\d+)s/)[1]);
                
                // Parse uptimelimit
                if (usedVoucher.uptimelimit.match(/(\d+)d/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)d/)[1]) * 24 * 60 * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)h/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)h/)[1]) * 60 * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)m/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)m/)[1]) * 60;
                if (usedVoucher.uptimelimit.match(/(\d+)s/)) limitSeconds += parseInt(usedVoucher.uptimelimit.match(/(\d+)s/)[1]);
                
                // Calculate remaining time
                let remainingSeconds = limitSeconds - uptimeSeconds;
                
                if (remainingSeconds > 0) {
                    // Convert seconds back to time format
                    let days = Math.floor(remainingSeconds / (24 * 60 * 60));
                    remainingSeconds %= (24 * 60 * 60);
                    let hours = Math.floor(remainingSeconds / (60 * 60));
                    remainingSeconds %= (60 * 60);
                    let minutes = Math.floor(remainingSeconds / 60);
                    let seconds = remainingSeconds % 60;
                    
                    let remainingTime = "";
                    if (days > 0) remainingTime += days + "d";
                    if (hours > 0) remainingTime += hours + "h";
                    if (minutes > 0) remainingTime += minutes + "m";
                    if (seconds > 0) remainingTime += seconds + "s";
                    
                    if (remainingTime === "") remainingTime = "0s";
                    
                    usedHtml = `<td class="voucher-cell">${usedVoucher.code} — ₱${parseFloat(usedVoucher.price).toFixed(2)}<br><small class="text-muted">Remaining: ${remainingTime}</small></td>`;
                }
            }
            html += usedHtml;
        } else {
            html += "<td class='voucher-cell'></td>";
        }
        
        html += data.unused[i] ? `<td class="voucher-cell">${data.unused[i].code} — ₱${parseFloat(data.unused[i].price).toFixed(2)}</td>` : "<td class='voucher-cell'></td>";
        html += data.invalid[i] ? `<td class="voucher-cell">${data.invalid[i].code} — ₱${parseFloat(data.invalid[i].price).toFixed(2)}</td>` : "<td class='voucher-cell'></td>";
        html += "</tr>";
    }

    const tbody = document.getElementById("profileModalBody");
    tbody.innerHTML = html;

    // ✅ Add live search filter
    const searchBox = document.getElementById('searchBox');
    searchBox.value = "";
    searchBox.oninput = function(){
        const term = this.value.toLowerCase();
        const rows = tbody.querySelectorAll("tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(term) ? "" : "none";
        });
    };
}

// Reset profile script function
function resetProfileScript(profile) {
    if (!confirm(`Are you sure you want to reset the sales counter for ${profile}? This will set both daily and monthly sales to 0.`)) {
        return;
    }
    
    // Show loading state
    const button = event.target;
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Resetting...';
    button.disabled = true;
    
    // Make AJAX request to reset script
    fetch('../lib/reset_profile_sales.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({profile: profile})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Successfully reset sales counter for ${profile}\n${data.message}`);
            // Reload the page to show updated values
            location.reload();
        } else {
            alert(`Error resetting ${profile}: ${data.error}`);
        }
    })
    .catch(error => {
        alert(`Network error: ${error.message}`);
    })
    .finally(() => {
        // Restore button state
        button.innerHTML = originalContent;
        button.disabled = false;
    });
}

</script>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</body>
<style>
/* Additional CSS isolation for body */
body.p-2 {
    background: none !important;
    margin: 0 !important;
    padding: 0 !important;
    min-height: auto !important;
}
</style>
</html>
