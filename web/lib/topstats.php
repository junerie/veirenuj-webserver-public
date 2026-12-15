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

// Ensure API - Implement connection pooling with Optimized API
require_once __DIR__ . '/optimized_api.php';

if (!isset($API) || !is_object($API)) {
    $optAPI = new OptimizedMikroTikAPI(2); // 2 second timeout for faster response
    if (!$optAPI->connect()) {
        // Connection failed, use default values
        $mt = [];
        $hsActive = 0;
        $hsAllUsers = [];
        $pppoeActive = 0;
        $pppoeUsers = 0;
        $todayIncome = 0;
        $monthlyIncome = 0;
    } else {
        // system resource
        $stats = $optAPI->getSystemStats();
        $mt = !empty($stats[0]) ? $stats[0] : [];

        // hotspot info - using optimized methods
        $hsActive = $optAPI->comm("/ip/hotspot/active/print", ["count-only" => ""]);
        // Limit hotspot users to reduce data transfer
        $hsAllUsers = $optAPI->comm("/ip/hotspot/user/print", ["?limit" => "100"]); // Limit to 100 users
        $hsAllUsersCount = count($hsAllUsers);

        // PPPoE info - using optimized methods
        $pppoeActive = $optAPI->comm("/ppp/active/print", ["count-only" => ""]);
        // Limit PPPoE users to reduce data transfer
        $pppoeUsers = $optAPI->comm("/ppp/secret/print", ["count-only" => ""]); // Use count-only for total

        // ================= INCOME CALCULATION =================
        $todayIncome = 0;
        $monthlyIncome = 0;
        
        // Limit scripts retrieval to reduce data transfer
        $scripts = $optAPI->comm("/system/script/print", ["?limit" => "50"]); // Limit to 50 scripts
        
        // 1. Get vendor monthly revenues (from vendor#monthly scripts)
        $vendorMonthlyTotal = 0;
        foreach ($scripts as $s) {
            $name = $s['name'] ?? '';
            $source = isset($s['source']) ? (float)$s['source'] : 0;
            
            // Vendor monthly scripts (pattern: VENDORNAME#monthly)
            if (str_ends_with($name, '#monthly')) {
                $vendorMonthlyTotal += $source;
            }
            
            // Legacy today and monthly income scripts
            if (strtolower($name) === 'todayincome') {
                $todayIncome = $source;
            }
        }
        
        // 2. Get profile monthly revenues (from month-PROFILE scripts)
        $profileMonthlyTotal = 0;
        foreach ($scripts as $s) {
            $name = trim(strtolower($s['name'] ?? ''));
            $source = isset($s['source']) ? (float)$s['source'] : 0;
            
            // Profile monthly scripts (pattern: month-PROFILENAME)
            if (strpos($name, 'month-') === 0) {
                $profileMonthlyTotal += $source;
            }
        }
        
        // 3. Calculate total monthly income: vendors + profiles
        $monthlyIncome = $vendorMonthlyTotal + $profileMonthlyTotal;
        
        // Keep connection open for potential reuse in the same request
        // Don't disconnect immediately to allow connection reuse
    }
} else {
    // If API is already connected, just fetch the data
    // system resource
    $stats = $optAPI->getSystemStats();
    $mt = !empty($stats[0]) ? $stats[0] : [];

    // hotspot info - using optimized methods
    $hsActive = $optAPI->comm("/ip/hotspot/active/print", ["count-only" => ""]);
    // Limit hotspot users to reduce data transfer
    $hsAllUsers = $optAPI->comm("/ip/hotspot/user/print", ["?limit" => "100"]); // Limit to 100 users
    $hsAllUsersCount = count($hsAllUsers);

    // PPPoE info - using optimized methods
    $pppoeActive = $optAPI->comm("/ppp/active/print", ["count-only" => ""]);
    // Limit PPPoE users to reduce data transfer
    $pppoeUsers = $optAPI->comm("/ppp/secret/print", ["count-only" => ""]); // Use count-only for total

    // ================= INCOME CALCULATION =================
    $todayIncome = 0;
    $monthlyIncome = 0;
    
    // Limit scripts retrieval to reduce data transfer
    $scripts = $optAPI->comm("/system/script/print", ["?limit" => "50"]); // Limit to 50 scripts
    
    // 1. Get vendor monthly revenues (from vendor#monthly scripts)
    $vendorMonthlyTotal = 0;
    foreach ($scripts as $s) {
        $name = $s['name'] ?? '';
        $source = isset($s['source']) ? (float)$s['source'] : 0;
        
        // Vendor monthly scripts (pattern: VENDORNAME#monthly)
        if (str_ends_with($name, '#monthly')) {
            $vendorMonthlyTotal += $source;
        }
        
        // Legacy today and monthly income scripts
        if (strtolower($name) === 'todayincome') {
            $todayIncome = $source;
        }
    }
    
    // 2. Get profile monthly revenues (from month-PROFILE scripts)
    $profileMonthlyTotal = 0;
    foreach ($scripts as $s) {
        $name = trim(strtolower($s['name'] ?? ''));
        $source = isset($s['source']) ? (float)$s['source'] : 0;
        
        // Profile monthly scripts (pattern: month-PROFILENAME)
        if (strpos($name, 'month-') === 0) {
            $profileMonthlyTotal += $source;
        }
    }
    
    // 3. Calculate total monthly income: vendors + profiles
    $monthlyIncome = $vendorMonthlyTotal + $profileMonthlyTotal;
}

// memory percent
$memperc = 0;
if (isset($mt['free-memory']) && isset($mt['total-memory']) && $mt['total-memory'] > 0) {
    $memperc = (1 - ($mt['free-memory'] / $mt['total-memory'])) * 100;
}
$mem = round($memperc, 2);
?>

<div class="container-fluid mt-1 px-2">
    <div class="row g-3">

        <!-- Hotspot Info -->
        <div class="col-lg-6 col-xl-3">
            <div class="card text-white shadow-sm h-100 rounded-3" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;">
                <div class="card-body text-center">
                    <i class="fas fa-wifi fa-2x mb-2"></i>
                    <h6 class="fw-bold">Hotspot Active</h6>
                    <h2 class="fw-bold"><?= $hsActive ?? 0; ?></h2>
                    <hr class="my-2 border-light">
                    <i class="fas fa-ticket-alt fa-lg mb-1"></i>
                    <h6 class="fw-bold">Vouchers</h6>
                    <h2 class="fw-bold"><?= $hsAllUsersCount ?? 0; ?></h2>
                </div>
            </div>
        </div>

        <!-- Income (Today + Monthly) -->
        <!-- Income (Monthly + Today) -->
<div class="col-lg-6 col-xl-3">
    <div class="card text-white shadow-sm h-100 rounded-3" style="background: linear-gradient(135deg, #007bff 0%, #6610f2 100%) !important;">
        <div class="card-body text-center">
            <i class="fas fa-chart-line fa-2x mb-2"></i>
            <h6 class="fw-bold">Monthly Income</h6>
            <h3 class="fw-bold mb-3">
                <?= ($CURRENCY ?? '') . number_format($monthlyIncome, 2); ?>
            </h3>
            <hr class="my-2 border-light">
            <i class="fas fa-coins fa-2x mb-2"></i>
            <h6 class="fw-bold">Today Income</h6>
            <h3 class="fw-bold mb-0">
                <?= ($CURRENCY ?? '') . number_format($todayIncome, 2); ?>
            </h3>
        </div>
    </div>
</div>

        <!-- PPPoE -->
        <div class="col-lg-6 col-xl-3">
            <div class="card text-white shadow-sm h-100 rounded-3" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%) !important;">
                <div class="card-body text-center">
                    <i class="fas fa-user-friends fa-2x mb-2"></i>
                    <h6 class="fw-bold">Active Subscribers</h6>
                    <h2 class="fw-bold"><?= $pppoeActive ?? 0; ?></h2>
                    <hr class="my-2 border-light">
                    <i class="fas fa-users fa-lg mb-1"></i>
                    <h6 class="fw-bold">Total Subscribers</h6>
                    <h2 class="fw-bold"><?= $pppoeUsers ?? 0; ?></h2>
                </div>
            </div>
        </div>

        <!-- System Stats -->
        <div class="col-lg-6 col-xl-3">
            <div class="card text-white shadow-sm h-100 rounded-3" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%) !important;">
                <div class="card-body text-center">
                    <i class="fas fa-microchip fa-2x mb-2"></i>
                    <h6 class="fw-bold">CPU</h6>
                    <h2 class="fw-bold">
                        <?= isset($mt['cpu-load']) ? $mt['cpu-load'] . " %" : "0 %" ?>
                    </h2>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-light" role="progressbar"
                            style="width: <?= isset($mt['cpu-load']) ? $mt['cpu-load'] : 0; ?>%">
                        </div>
                    </div>
                    <hr class="my-2 border-light">
                    <i class="fas fa-memory fa-lg mb-1"></i>
                    <h6 class="fw-bold">RAM</h6>
                    <h2 class="fw-bold"><?= $mem . "%" ?></h2>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-light" role="progressbar"
                            style="width: <?= $mem ?>%">
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>  
</div>