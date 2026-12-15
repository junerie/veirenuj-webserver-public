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
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response

try {
    // Get the JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['profile'])) {
        throw new Exception('Profile name is required');
    }
    
    $profile = $input['profile'];
    
    // Validate profile name (basic security check)
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $profile)) {
        throw new Exception('Invalid profile name format');
    }
    
    // Load MikroTik configuration
    require_once '../config/config.php';
    require_once '../api/routeros_api.class.php';
    
    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 5;
    $API->attempts = 3;
    $API->delay = 3;
    
    // Connect to MikroTik
    if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
        throw new Exception('Failed to connect to MikroTik server');
    }
    
    // Verify connection by testing a simple command
    $identity = $API->comm("/system/identity/print");
    if (empty($identity)) {
        throw new Exception('Connection established but no response from MikroTik');
    }
    
    // Function to backup monthly sales data before reset
    function backupMonthlySales($profile, $currentSales) {
        // Create backup directory if it doesn't exist
        $backupDir = __DIR__ . '/../data/profile_sales_backup';
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Create backup file with timestamp
        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $backupDir . '/' . $profile . '_monthly_sales_' . $timestamp . '.json';
        
        // Prepare backup data
        $backupData = [
            'profile' => $profile,
            'sales_amount' => $currentSales,
            'backup_timestamp' => $timestamp,
            'backup_date' => date('Y-m-d'),
            'backup_time' => date('H:i:s'),
            'reset_reason' => 'Manual reset via dashboard'
        ];
        
        // Save backup data as JSON
        file_put_contents($backupFile, json_encode($backupData, JSON_PRETTY_PRINT));
        
        return $backupFile;
    }
    
    // Direct PHP approach - find and reset the profile monthly script
    $targetScriptName = "month-" . strtolower($profile);
    
    // Get all scripts and find the target profile script
    $allScripts = $API->comm("/system/script/print");
    
    // Find the target script
    $targetScript = null;
    foreach ($allScripts as $script) {
        $name = strtolower($script['name'] ?? '');
        if ($name === $targetScriptName) {
            $targetScript = $script;
            break;
        }
    }
    
    if ($targetScript) {
        $scriptId = $targetScript['.id'];
        $currentSales = isset($targetScript['source']) ? (float)$targetScript['source'] : 0;
        
        // Backup monthly sales data before reset
        $backupFile = backupMonthlySales($profile, $currentSales);
        
        // Reset the script source to 0
        $API->comm("/system/script/set", [
            ".id" => $scriptId,
            "source" => "0"
        ]);
        
        $message = "Monthly sales for $profile have been reset successfully! Backup saved to: " . basename($backupFile);
    } else {
        throw new Exception("Script $targetScriptName not found");
    }
    
    $API->disconnect();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'profile' => $profile
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>