<?php
// Debug script to check if chart data is being loaded correctly
require_once "../api/routeros_api.class.php";
require_once "../config/config.php";

$API = new RouterosAPI();
$API->debug = false;
$API->timeout = 3;
$API->attempts = 3;
$API->delay = 3;

$sellers = [];

if ($API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    $scripts = $API->comm("/system/script/print");

    foreach ($scripts as $script) {
        if (!isset($script['name']) || !isset($script['comment'])) continue;

        $name    = $script['name'];
        $comment = $script['comment'];
        $source  = isset($script['source']) ? (float)$script['source'] : 0;

        // Monthly scripts
        if (str_contains($name, "#monthly") && $comment === "monthly") {
            $vendo = str_replace("#monthly", "", $name);
            $sellers[$vendo]['monthly'] = $source;
        }
    }
    $API->disconnect();
}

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

// Prepare leaderboard data
$leaderboard = $sellers;
uasort($leaderboard, fn($a,$b)=>($b['monthly']??0)<=>($a['monthly']??0));

echo "<h2>Debug Information</h2>";
echo "<h3>Monthly Sales History Data:</h3>";
echo "<pre>";
print_r($monthlySalesHistory);
echo "</pre>";

echo "<h3>Leaderboard Data:</h3>";
echo "<pre>";
print_r($leaderboard);
echo "</pre>";

echo "<h3>Available Backup Files:</h3>";
$backupDir = __DIR__ . '/../data/sales_backup';
$files = glob($backupDir . '/*.json');
foreach ($files as $file) {
    echo "<p>" . basename($file) . "</p>";
}
?>