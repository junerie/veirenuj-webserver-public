<?php
/**
 * NodeMCU Restart Script
 * Sends HTTP POST request to restart NodeMCU via MikroTik API
 * Author: Junerie N. Vicoy
 */

// Include required configuration
require_once __DIR__ . '/../config/config.php';

// Include NodeMCU configuration functions
require_once __DIR__ . '/nodemcu_config.php';

/**
 * Add a log entry to MikroTik
 * 
 * @param string $message Log message
 * @param string $topics Log topics (e.g., "info", "warning", "error")
 * @return bool True if successful, false otherwise
 */
function addMikroTikLog($message, $topics = "info") {
    try {
        // Include the RouterOS API class
        require_once __DIR__ . '/../api/routeros_api.class.php';
        
        // Connect to MikroTik
        $API = new RouterosAPI();
        $API->debug = false;
        $API->timeout = 3;
        
        if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
            error_log("Failed to connect to MikroTik for logging: " . $message);
            return false;
        }
        
        // Add log entry
        $logCommand = [
            'topics' => $topics,
            'message' => $message
        ];
        
        $result = $API->comm("/log/add", $logCommand);
        $API->disconnect();
        
        return $result !== false;
    } catch (Exception $e) {
        error_log("Exception in addMikroTikLog: " . $e->getMessage());
        return false;
    }
}

/**
 * Restart a specific NodeMCU by sending HTTP POST request
 * 
 * @param string $ip NodeMCU IP address
 * @param string $token Authentication token
 * @return bool True if successful, false otherwise
 */
function restartNodeMCU($ip, $token) {
    try {
        // Target URL for restart command
        $url = "http://$ip/admin/api/restartSystem";
        
        // X-TOKEN header for authentication
        $headers = [
            'X-TOKEN: ' . $token,
            'Content-Type: application/json'
        ];
        
        // Initialize cURL
        $ch = curl_init();
        
        // Set cURL options
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        // Close cURL
        curl_close($ch);
        
        // Check for cURL errors
        if ($error) {
            error_log("cURL Error in restartNodeMCU: " . $error);
            return false;
        }
        
        // Log the response for debugging
        error_log("NodeMCU restart response - IP: $ip, HTTP Code: " . $httpCode . ", Response: " . $response);
        
        // Consider successful if we get a 2xx response
        if ($httpCode >= 200 && $httpCode < 300) {
            error_log("NodeMCU restart command sent successfully to $ip");
            // Add log entry to MikroTik
            addMikroTikLog("NodeMCU restart command sent successfully to $ip", "info");
            return true;
        } else {
            error_log("NodeMCU restart failed for $ip with HTTP code: " . $httpCode);
            addMikroTikLog("NodeMCU restart failed for $ip with HTTP code: " . $httpCode, "error");
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Exception in restartNodeMCU: " . $e->getMessage());
        addMikroTikLog("Exception in restartNodeMCU for $ip: " . $e->getMessage(), "error");
        return false;
    }
}

/**
 * Restart all enabled NodeMCUs
 * 
 * @return array Results for each NodeMCU
 */
function restartAllEnabledNodeMCUs() {
    $enabledConfigs = getEnabledNodeMCUConfigurations();
    $results = [];
    
    foreach ($enabledConfigs as $config) {
        $result = restartNodeMCU($config['ip'], $config['token']);
        $results[] = [
            'name' => $config['name'],
            'ip' => $config['ip'],
            'success' => $result
        ];
    }
    
    return $results;
}

/**
 * Main execution function
 */
function executeRestart() {
    echo "Starting NodeMCU restart process...\n";
    
    $results = restartAllEnabledNodeMCUs();
    
    $successCount = 0;
    foreach ($results as $result) {
        if ($result['success']) {
            echo "✅ Successfully sent restart command to {$result['name']} ({$result['ip']})\n";
            $successCount++;
        } else {
            echo "❌ Failed to send restart command to {$result['name']} ({$result['ip']})\n";
        }
    }
    
    echo "\nCompleted: $successCount/" . count($results) . " NodeMCUs restarted successfully.\n";
    
    // Add summary log to MikroTik
    if ($successCount > 0) {
        addMikroTikLog("NodeMCU restart process completed: $successCount/" . count($results) . " devices restarted successfully", "info");
    } else {
        addMikroTikLog("NodeMCU restart process completed with no successful restarts", "warning");
    }
    
    return $successCount == count($results);
}

// Run the restart function if this script is executed directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $success = executeRestart();
    exit($success ? 0 : 1);
}
?>