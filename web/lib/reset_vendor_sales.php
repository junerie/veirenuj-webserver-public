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
    
    if (!isset($input['vendor'])) {
        throw new Exception('Vendor name is required');
    }
    
    $vendor = $input['vendor'];
    
    // Validate vendor name (basic security check)
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $vendor)) {
        throw new Exception('Invalid vendor name format');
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
    function backupMonthlySales($vendor, $currentSales) {
        // Create backup directory if it doesn't exist
        $backupDir = __DIR__ . '/../data/sales_backup';
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Create backup file with timestamp
        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $backupDir . '/' . $vendor . '_monthly_sales_' . $timestamp . '.json';
        
        // Prepare backup data
        $backupData = [
            'vendor' => $vendor,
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
    
    // Direct PHP approach - find and reset the script using RouterOS API
    $targetScriptName = $vendor . "#monthly";
    
    // Get all scripts and filter for monthly scripts by name pattern
    $allScripts = $API->comm("/system/script/print");
    
    // Find the target script
    $targetScript = null;
    foreach ($allScripts as $script) {
        $name = $script['name'] ?? '';
        if ($name === $targetScriptName) {
            $targetScript = $script;
            break;
        }
    }
    
    if ($targetScript) {
        $scriptId = $targetScript['.id'];
        $currentSales = isset($targetScript['source']) ? (float)$targetScript['source'] : 0;
        
        // Backup monthly sales data before reset
        $backupFile = backupMonthlySales($vendor, $currentSales);
        
        // Reset the script source to 0
        $API->comm("/system/script/set", [
            ".id" => $scriptId,
            "source" => "0"
        ]);
        
        $message = "Monthly sales for $vendor have been reset successfully! Backup saved to: " . basename($backupFile);
    } else {
        throw new Exception("Script $targetScriptName not found");
    }
    
    $API->disconnect();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'vendor' => $vendor
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>