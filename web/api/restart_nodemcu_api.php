<?php
/**
 * NodeMCU Restart API Endpoint
 * Provides HTTP endpoint to restart NodeMCU
 * Author: Junerie N. Vicoy
 */

// Include required configuration and functions
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/nodemcu_restart.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

// Optional: Add authentication check here if needed
// For example, check for a secret token in the request
/*
$authToken = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($authToken !== 'Bearer your-secret-token') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
*/

// Execute the restart function for all enabled NodeMCUs
try {
    $results = restartAllEnabledNodeMCUs();
    
    // Check if any restart was successful
    $anySuccess = false;
    foreach ($results as $result) {
        if ($result['success']) {
            $anySuccess = true;
            break;
        }
    }
    
    if ($anySuccess) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'NodeMCU restart command(s) sent successfully',
            'details' => $results
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to send NodeMCU restart command(s)',
            'details' => $results
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Exception occurred: ' . $e->getMessage()
    ]);
}
?>