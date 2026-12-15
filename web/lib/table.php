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
require_once "../api/routeros_api.class.php";
require_once "../config/config.php";

$API = new RouterosAPI();
$API->debug = false;
// Optimize connection settings for faster response
$API->timeout = 3;  // Reduce timeout from 5 to 3 seconds
$API->attempts = 3; // Reduce attempts from 5 to 3
$API->delay = 3;    // Reduce delay from 10 to 3 seconds

$sellers = [];
$users = [];

if ($API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    $scripts = $API->comm("/system/script/print");

    foreach ($scripts as $script) {
        if (!isset($script['name']) || !isset($script['comment'])) continue;

        $name    = $script['name'];
        $comment = $script['comment'];
        $source  = isset($script['source']) ? (float)$script['source'] : 0;

        // Daily scripts
        if ((str_contains($name, "#daily") || str_contains($name, "#today")) && $comment === "daily") {
            $vendo = str_replace(["#daily","#today"], "", $name);
            $sellers[$vendo]['daily'] = $source;
        }

        // Monthly scripts
        if (str_contains($name, "#monthly") && $comment === "monthly") {
            $vendo = str_replace("#monthly", "", $name);
            $sellers[$vendo]['monthly'] = $source;
        }
    }

    // Get hotspot users
    $hotspotUsers = $API->comm("/ip/hotspot/user/print");
    $activeUsers = $API->comm("/ip/hotspot/active/print");
    $activeMap = [];
    foreach ($activeUsers as $a) {
        $activeMap[$a['user']] = $a;
    }

    foreach ($hotspotUsers as $u) {
        if (!isset($u['name']) || !isset($u['comment'])) continue;

        $commentParts = explode(",", $u['comment']); 
        $sellerName = $commentParts[3] ?? "Unknown";

        $uptimeLimit = $u['limit-uptime'] ?? "unlimited";
        $currentUptime = isset($activeMap[$u['name']]['uptime']) ? $activeMap[$u['name']]['uptime'] : "0s";
        $status = isset($activeMap[$u['name']]) ? "Online" : "Offline";

        $remaining = "N/A";
        if ($uptimeLimit !== "unlimited") {
            $remaining = computeRemainingTime($uptimeLimit, $currentUptime);
        }

        $users[$sellerName][] = [
            "user"   => $u['name'],
            "ip"     => $activeMap[$u['name']]['address'] ?? "-",
            "mac"    => $activeMap[$u['name']]['mac-address'] ?? "-",
            "device" => $activeMap[$u['name']]['caller-id'] ?? "-",
            "amount" => $commentParts[1] ?? 0,
            "uptime_limit" => $uptimeLimit,
            "uptime" => $currentUptime,
            "remaining" => $remaining,
            "status" => $status
        ];
    }

    $API->disconnect();
}

// Helper functions
function timeToSeconds($t) {
    if ($t === "unlimited" || $t === "" || $t === null) return INF;
    preg_match_all('/(\d+)([wdhms])/', $t, $matches, PREG_SET_ORDER);
    $seconds = 0;
    foreach ($matches as $m) {
        $val = (int)$m[1];
        switch ($m[2]) {
            case 'w': $seconds += $val*604800; break;
            case 'd': $seconds += $val*86400; break;
            case 'h': $seconds += $val*3600; break;
            case 'm': $seconds += $val*60; break;
            case 's': $seconds += $val; break;
        }
    }
    return $seconds;
}

function secondsToTime($s) {
    if ($s === INF) return "unlimited";
    if ($s <= 0) return "0s";
    $w = intdiv($s,604800); $s%=604800;
    $d = intdiv($s,86400); $s%=86400;
    $h = intdiv($s,3600); $s%=3600;
    $m = intdiv($s,60); $s%=60;
    $out="";
    if($w>0) $out.=$w."w";
    if($d>0) $out.=$d."d";
    if($h>0) $out.=$h."h";
    if($m>0) $out.=$m."m";
    if($s>0) $out.=$s."s";
    return $out;
}

function computeRemainingTime($limit, $uptime) {
    return secondsToTime(timeToSeconds($limit) - timeToSeconds($uptime));
}

// New helper functions for parsing time values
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

// Prepare data
$labels = [];
$dailyData = [];
$monthlyData = [];
$totalRevenue = 0;

foreach ($sellers as $vendo => $rev) {
    $labels[] = $vendo;
    $daily = intval($rev['daily'] ?? 0);
    $monthly = intval($rev['monthly'] ?? 0);
    $dailyData[] = $daily;
    $monthlyData[] = $monthly;
    $totalRevenue += $monthly; // Total revenue = sum of all monthly revenues
}

$leaderboard = $sellers;
uasort($leaderboard, fn($a,$b)=>($b['monthly']??0)<=>($a['monthly']??0));

// Function to load monthly sales backup data for graphing
function loadMonthlySalesBackupData($vendor = null) {
    $backupDir = __DIR__ . '/../data/sales_backup';
    $monthlyData = [];
    
    // If backup directory doesn't exist, return empty data
    if (!file_exists($backupDir)) {
        return $monthlyData;
    }
    
    // Get all backup files
    $files = array_reverse(glob($backupDir . '/*.json'));
    
    // Filter by vendor if specified
    if ($vendor) {
        $files = array_filter($files, function($file) use ($vendor) {
            return strpos(basename($file), $vendor . '_monthly_sales_') === 0;
        });
    }
    
    // Load data from each backup file and group by month/year
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) {
            $vendorName = $data['vendor'];
            $salesAmount = $data['sales_amount'];
            $backupDate = $data['backup_date'];
            
            // Parse the date to extract year and month using substr
            if (strlen($backupDate) >= 7) {
                $year = substr($backupDate, 0, 4);
                $month = substr($backupDate, 0, 7); // Format as YYYY-MM for grouping
                
                // Create a display name for the month
                $monthNames = [
                    '01' => 'January', '02' => 'February', '03' => 'March',
                    '04' => 'April', '05' => 'May', '06' => 'June',
                    '07' => 'July', '08' => 'August', '09' => 'September',
                    '10' => 'October', '11' => 'November', '12' => 'December'
                ];
                
                $monthNum = substr($backupDate, 5, 2);
                $monthName = (isset($monthNames[$monthNum]) ? $monthNames[$monthNum] : $monthNum) . ' ' . $year;
                
                // Group by vendor, then by month
                if (!isset($monthlyData[$vendorName])) {
                    $monthlyData[$vendorName] = [];
                }
                
                if (!isset($monthlyData[$vendorName][$month])) {
                    $monthlyData[$vendorName][$month] = [
                        'display_name' => $monthName,
                        'year' => $year,
                        'month' => $month,
                        'total_sales' => 0,
                        'reset_count' => 0
                    ];
                }
                
                // Accumulate sales data
                $monthlyData[$vendorName][$month]['total_sales'] += $salesAmount;
                $monthlyData[$vendorName][$month]['reset_count']++;
            }
        }
    }
    
    // Sort by month for each vendor
    foreach ($monthlyData as $vendorName => $data) {
        uksort($monthlyData[$vendorName], function($a, $b) {
            return strcmp($a, $b);
        });
    }
    
    return $monthlyData;
}

// Load monthly sales backup data
$monthlySalesHistory = loadMonthlySalesBackupData();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vendo Revenue Dashboard</title>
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
.team-sales-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%) !important;
    color: white !important;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    border: none;
}

.team-sales-card h5,
.team-sales-card .big-value,
.team-sales-card .small-label {
    color: #ffffff !important;
}

/* === Leaderboard Card === */
.leaderboard-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%) !important;
    color: white !important;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    border: none;
    height: 100%;
}

.leaderboard-card h6,
.leaderboard-card li {
    color: #ffffff !important;
}

/* === Leaderboard Badge Numbers === */
.leaderboard-card .badge {
    font-weight: bold !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    font-size: 0.9rem !important;
    background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%) !important;
    color: white !important;
}

/* === Vendor Cards === */
/* More specific selector to override Bootstrap styles */
div.card.vendor-card {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%) !important;
    color: white !important;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    cursor: pointer;
    transition: transform 0.2s;
    height: 100%;
    border: none;
}

div.card.vendor-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

div.card.vendor-card h6 {
    font-size: 1.2rem;
    margin-bottom: 15px;
    color: white !important;
}

div.card.vendor-card .stats-section {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin: 15px 0;
}

div.card.vendor-card .stat-item {
    text-align: center;
}

div.card.vendor-card .big-value {
    font-size: 1.8rem;
    font-weight: bold;
    margin: 5px 0;
    color: #ffffff !important;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

div.card.vendor-card .small-label {
    color: rgba(255, 255, 255, 0.9) !important;
    font-size: 1.0rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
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
    
    .modal-dialog.modal-xl {
        margin: 10px;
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
    
    .team-sales-card {
        padding: 15px;
    }
    
    .leaderboard-card {
        padding: 15px;
    }
    
    .scrollable-container {
        max-height: 120px;
    }
    
    div.card.vendor-card {
        padding: 25px 20px;
    }
    
    div.card.vendor-card h6 {
        font-size: 1.4rem;
    }
    
    div.card.vendor-card .big-value {
        font-size: 2.2rem;
    }
    
    div.card.vendor-card .small-label {
        font-size: 1.1rem;
    }
    
    .profile-icon-container {
        width: 90px;
        height: 90px;
    }
    
    .profile-icon {
        font-size: 50px;
    }
    
    /* One card per row on small screens */
    .col-12 {
        padding-left: 15px;
        padding-right: 15px;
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
    
    .team-sales-card {
        padding: 20px;
    }
    
    div.card.vendor-card {
        padding: 30px 25px;
    }
    
    div.card.vendor-card h6 {
        font-size: 1.5rem;
    }
    
    div.card.vendor-card .big-value {
        font-size: 2.4rem;
    }
    
    div.card.vendor-card .small-label {
        font-size: 1.2rem;
    }
    
    .profile-icon-container {
        width: 100px;
        height: 100px;
    }
    
    .profile-icon {
        font-size: 55px;
    }
    
    /* One card per row on small devices */
    .col-md-6 {
        padding-left: 15px;
        padding-right: 15px;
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
    
    /* Two cards per row on medium devices */
    .col-md-6 {
        padding-left: 15px;
        padding-right: 15px;
    }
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

/* Large devices (desktops, 992px and up) */
@media (min-width: 992px) {
    /* Three cards per row on large devices */
    .col-lg-4 {
        padding-left: 15px;
        padding-right: 15px;
    }
}

/* === Card Styles === */
/* More specific selector for general cards */
div.card {
    background: linear-gradient(145deg, #ffffff 0%, #f8f9ff 100%);
    border: none;
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    margin-bottom: 20px;
}

div.card-header {
    background: linear-gradient(145deg,rgb(16, 42, 65) 0%,rgb(0, 51, 66) 100%);
    color: white;
    border-radius: 20px 20px 0 0 !important;
    border-bottom: none;
}

div.card-body {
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

/* === Chart Container === */
.chart-container {
    position: relative;
    height: 300px;
    margin: 20px 0;
}

/* === Buttons === */
.btn-primary {
    background: linear-gradient(145deg, #007bff, #0056b3);
    border: none;
    border-radius: 25px;
    padding: 10px 18px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    font-size: 0.85rem;
}

.btn-primary:hover {
    background: linear-gradient(145deg, #0056b3, #004085);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
}

.btn-secondary {
    background: linear-gradient(145deg,rgb(50, 87, 119) 0%,rgb(6, 138, 145) 100%);
    border: none;
    border-radius: 25px;
    padding: 10px 18px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 12px rgba(79, 172, 254, 0.4);
    color: white;
    font-size: 0.85rem;
}
.btn-secondary:hover {
    background: linear-gradient(145deg,rgb(50, 87, 119) 0%,rgb(6, 138, 145) 100%);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.6);
    color: white;
}

.btn-outline-danger {
    border: 2px solid #dc3545;
    color: #dc3545;
    border-radius: 25px;
    padding: 8px 16px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    background: transparent;
    font-size: 0.85rem;
}

.btn-outline-danger:hover {
    background: #dc3545;
    color: white;
    box-shadow: 0 8px 25px rgba(220, 53, 69, 0.6);
}

/* === Modal Styles === */
.modal-content {
    border-radius: 15px;
    border: none;
}

.modal-header {
    border-radius: 15px 15px 0 0;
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

/* Profile Icon Styles */
.profile-icon-container {
    width: 70px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    border: 3px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
    margin: 0 auto;
    background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
}

.profile-icon {
    font-size: 40px;
    color: white;
}

.profile-icon-container:hover {
    border-color: rgba(255, 255, 255, 0.6);
}
</style>

</head>
<body class="p-3" style="padding-top: 80px;">
<div class="table-dashboard-container" id="mainContent" style="margin-top: 80px;">
<div class="container-fluid">
    <div class="row mb-3 align-items-stretch">
        <!-- Team Sales Card -->
        <div class="col-md-8 mb-4">
            <div class="card team-sales-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start" style="padding-left: 20px; padding-right: 20px;">
                    <div>
                        <h5 class="mb-4"><i class="fas fa-chart-line me-2"></i>Vendo Team Sales</h5>
                        <div class="big-value mb-3" style="padding-left: 2rem;">₱<?php echo number_format($totalRevenue,2); ?></div>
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
                        <?php $rank = 1; foreach ($leaderboard as $vendo=>$rev): ?>
                        <li class="py-2">
                            <span class="badge bg-white text-dark me-2" style="font-weight: bold !important; border: 1px solid rgba(255, 255, 255, 0.3) !important; font-size: 0.9rem !important; background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%) !important; color: white !important;"><?php echo $rank; ?></span>
                            <b><?php echo htmlspecialchars($vendo); ?></b> — ₱<?php echo number_format($rev['monthly'] ?? 0,2); ?>
                        </li>
                        <?php $rank++; endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <?php foreach ($sellers as $vendo=>$rev): 
            $daily = $rev['daily'] ?? 0;
            $monthly = $rev['monthly'] ?? 0;
        ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-3 mb-3">
            <div class="card vendor-card text-center" onclick="loadSeller('<?php echo $vendo; ?>')" data-bs-toggle="modal" data-bs-target="#sellerModal">
                <div class="profile-icon-container mb-2 mx-auto">
                <i class="fas fa-user-alt profile-icon" style="color:white;"></i>
                </div>
                <h6 class="profile-name"><?php echo htmlspecialchars($vendo); ?></h6>
                
                <div class="stats-section">
                    <div class="stat-item">
                        <div class="big-value">₱<?php echo number_format($monthly,2); ?></div>
                        <div class="small-label">Monthly Revenue</div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="big-value text-warning">₱<?php echo number_format($daily,2); ?></div>
                        <div class="small-label">Today's Sales</div>
                    </div>
                </div>
                
                <div class="mt-3">
                    <button class="btn btn-outline-danger w-100 mb-2" onclick="resetVendoScript('<?php echo $vendo; ?>')"
                            title="Reset sales counter for this vendo">
                        <i class="fas fa-undo me-1"></i>Reset
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Seller Modal -->
<div class="modal fade" id="sellerModal" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="sellerModalTitle"><i class="fas fa-store me-2"></i>Seller Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><i class="fas fa-user me-1"></i>User</th>
                    <th><i class="fas fa-signal me-1"></i>Status</th>
                    <th><i class="fas fa-network-wired me-1"></i>IP</th>
                    <th><i class="fas fa-ethernet me-1"></i>MAC</th>
                    <th><i class="fas fa-mobile-alt me-1"></i>Device</th>
                    <th><i class="fas fa-peso-sign me-1"></i>Amount</th>
                    <th><i class="fas fa-clock me-1"></i>Uptime Limit</th>
                    <th><i class="fas fa-stopwatch me-1"></i>Current Uptime</th>
                    <th><i class="fas fa-hourglass-half me-1"></i>Remaining</th>
                </tr>
            </thead>
            <tbody id="sellerModalBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
// Make data available to JavaScript
const labels = <?= json_encode($labels) ?>;
const monthlyData = <?= json_encode($monthlyData) ?>;
const users = <?= json_encode($users) ?>;
const monthlySalesHistory = <?= json_encode($monthlySalesHistory) ?>;
const leaderboardData = <?= json_encode($leaderboard) ?>;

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

// Function to aggregate data by year
function aggregateDataByYear(salesData) {
    const yearlyData = {};
    
    // Group data by vendor and year
    Object.keys(salesData).forEach(vendor => {
        yearlyData[vendor] = {};
        
        Object.keys(salesData[vendor]).forEach(monthKey => {
            const monthData = salesData[vendor][monthKey];
            const year = monthData.year;
            
            if (!yearlyData[vendor][year]) {
                yearlyData[vendor][year] = {
                    display_name: year,
                    year: year,
                    total_sales: 0,
                    reset_count: 0
                };
            }
            
            yearlyData[vendor][year].total_sales += monthData.total_sales;
            yearlyData[vendor][year].reset_count += monthData.reset_count;
        });
    });
    
    // Add current year data from leaderboard
    const currentYear = new Date().getFullYear().toString();
    Object.keys(leaderboardData).forEach(vendor => {
        if (!yearlyData[vendor]) {
            yearlyData[vendor] = {};
        }
        
        if (!yearlyData[vendor][currentYear]) {
            yearlyData[vendor][currentYear] = {
                display_name: currentYear,
                year: currentYear,
                total_sales: 0,
                reset_count: 0
            };
        }
        
        // Add current sales to the current year
        yearlyData[vendor][currentYear].total_sales += leaderboardData[vendor] ? (leaderboardData[vendor].monthly || 0) : 0;
    });
    
    return yearlyData;
}

// Function to create monthly sales chart
function createSalesChart(viewType = 'current') {
    const ctx = document.getElementById('monthlySalesChart');
    if (!ctx || !monthlySalesHistory) {
        return;
    }
    
    // Destroy existing chart if it exists
    if (window.salesChartInstance) {
        window.salesChartInstance.destroy();
    }
    
    // Show only current leaderboard data
    if (viewType === 'current') {
        // Extract vendor names
        const vendors = Object.keys(leaderboardData);
        
        // If no vendors, return early
        if (vendors.length === 0) {
            return;
        }
        
        // Create labels
        const labels = ['Current'];
        
        // Prepare dataset for each vendor
        const datasets = vendors.map((vendor, index) => {
            // Current data
            const vendorData = [leaderboardData[vendor] ? (leaderboardData[vendor].monthly || 0) : 0];
            
            // Define colors for each vendor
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
                label: vendor,
                data: vendorData,
                backgroundColor: colors[index % colors.length],
                borderColor: borderColors[index % borderColors.length],
                borderWidth: 1
            };
        });
        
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
    } else {
        // Prepare chart data based on view type
        let chartData = monthlySalesHistory;
        
        if (viewType === 'yearly') {
            chartData = aggregateDataByYear(monthlySalesHistory);
        }
        
        // Extract vendor names and prepare data for monthly/yearly views
        const vendors = Object.keys(chartData);
        
        // If no vendors or no data, show a message and return
        if (vendors.length === 0 || Object.keys(chartData[vendors[0]]).length === 0) {
            // Create an empty chart with a message
            window.salesChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['No Data'],
                    datasets: [{
                        label: 'No historical data available',
                        data: [0],
                        backgroundColor: 'rgba(255, 255, 255, 0.2)',
                        borderColor: 'rgba(255, 255, 255, 0.5)',
                        borderWidth: 1
                    }]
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
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: 'rgba(255, 255, 255, 0.8)'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        },
                        x: {
                            ticks: {
                                color: 'rgba(255, 255, 255, 0.8)'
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
        
        // Create labels (months or years)
        const firstVendor = vendors[0];
        const labels = Object.keys(chartData[firstVendor]).map(key => chartData[firstVendor][key].display_name);
        
        // Prepare dataset for each vendor
        const datasets = vendors.map((vendor, index) => {
            // Historical data
            let vendorData = Object.keys(chartData[vendor]).map(key => chartData[vendor][key].total_sales);
            
            // Define colors for each vendor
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
                label: vendor,
                data: vendorData,
                backgroundColor: colors[index % colors.length],
                borderColor: borderColors[index % borderColors.length],
                borderWidth: 1
            };
        });
        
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

// Initialize chart when DOM is ready or immediately if already loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSalesChart);
} else {
    // DOM is already loaded, initialize immediately
    initSalesChart();
}

// Update time display
updateDateTime();
setInterval(updateDateTime, 1000);

function loadSeller(vendo){
    document.getElementById("sellerModalTitle").innerText = vendo + " — Registered Users";
    let rows = "";
    if(users[vendo]){
        users[vendo].forEach(u=>{
            const statusBadge = u.status === "Online" ? `<span class="badge bg-success">Online</span>` : `<span class="badge bg-secondary">Offline</span>`;
            
            // Calculate remaining time for display
            let remainingDisplay = u.remaining;
            if (u.status === "Online" && u.uptime_limit !== "unlimited" && u.uptime !== "0s") {
                // Parse uptime and uptimelimit to seconds
                let uptimeSeconds = parseTimeToSeconds(u.uptime);
                let limitSeconds = parseTimeToSeconds(u.uptime_limit);
                
                // Calculate remaining time
                let remainingSeconds = limitSeconds - uptimeSeconds;
                
                if (remainingSeconds > 0) {
                    remainingDisplay = secondsToTime(remainingSeconds);
                }
            }
            
            rows += `<tr>
                <td>${u.user}</td>
                <td>${statusBadge}</td>
                <td>${u.ip}</td>
                <td>${u.mac}</td>
                <td>${u.device}</td>
                <td>₱${parseFloat(u.amount).toLocaleString()}</td>
                <td>${u.uptime_limit}</td>
                <td>${u.uptime}</td>
                <td>${remainingDisplay}</td>
            </tr>`;
        });
    } else {
        rows = `<tr><td colspan="9" class="text-center">No registered users</td></tr>`;
    }
    document.getElementById("sellerModalBody").innerHTML = rows;
}

// Reset vendo script function
function resetVendoScript(vendo) {
    if (!confirm(`Are you sure you want to reset the sales counter for ${vendo}? This will set both daily and monthly sales to 0.`)) {
        return;
    }
    
    // Show loading state
    const button = event.target;
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Resetting...';
    button.disabled = true;
    
    // Make AJAX request to reset script
    fetch('../lib/reset_vendor_sales.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({vendor: vendo})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Successfully reset sales counter for ${vendo}\n${data.message}`);
            // Reload the page to show updated values
            location.reload();
        } else {
            alert(`Error resetting ${vendo}: ${data.error}`);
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
</div>
</body>
<style>
/* Additional CSS isolation for body */
body.p-3 {
    background: none !important;
    margin: 0 !important;
    padding: 1rem !important;
    min-height: auto !important;
}
</style>
</html>
