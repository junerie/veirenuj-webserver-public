<?php
header('Content-Type: application/json');
session_start();

// Basic security check
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

require_once __DIR__ . '/../api/routeros_api.class.php';
require_once __DIR__ . '/safe_config_loader.php';

// Load MikroTik config safely
$config = loadMikroTikConfig();
if (!$config) {
    echo json_encode([
        'connected' => false,
        'error' => 'Configuration file not found or invalid',
        'status' => 'error'
    ]);
    exit;
}

// Define constants safely
defineMikroTikConstants($config);

// Check if MikroTik constants are defined
if (!defined('MT_SERVER') || !defined('MT_USERNAME') || !defined('MT_PASSWORD') || !defined('MT_PORT')) {
    echo json_encode([
        'connected' => false,
        'error' => 'MikroTik configuration incomplete',
        'status' => 'error'
    ]);
    exit;
}

function testMikroTikConnection($server, $username, $password, $port) {
    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 3;
    $API->attempts = 2;
    $API->delay = 1;
    
    $start_time = microtime(true);
    $connected = $API->connect($server, $username, $password, $port);
    $connection_time = microtime(true) - $start_time;
    
    $result = [
        'connected' => $connected,
        'connection_time' => round($connection_time * 1000, 2),
        'server' => $server,
        'port' => $port,
        'timestamp' => date('Y-m-d H:i:s'),
        'error' => ''
    ];
    
    if ($connected) {
        try {
            // Get basic system info
            $system_info = $API->comm("/system/resource/print");
            if (!empty($system_info[0])) {
                $result['system_info'] = [
                    'board_name' => $system_info[0]['board-name'] ?? 'Unknown',
                    'version' => $system_info[0]['version'] ?? 'Unknown',
                    'uptime' => $system_info[0]['uptime'] ?? 'Unknown',
                    'cpu_load' => $system_info[0]['cpu-load'] ?? 'Unknown'
                ];
            }
            
            // Get hotspot active users count
            $hsActive = $API->comm("/ip/hotspot/active/print", ["count-only" => ""]);
            $result['hotspot_active'] = is_numeric($hsActive) ? (int)$hsActive : 0;
            
            // Get total hotspot users count
            $hsUsers = $API->comm("/ip/hotspot/user/print", ["count-only" => ""]);
            $result['hotspot_total'] = is_numeric($hsUsers) ? (int)$hsUsers : 0;
            
            $result['status'] = 'connected';
            $API->disconnect();
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
            $result['status'] = 'error';
        }
    } else {
        $result['error'] = 'Failed to connect to MikroTik server';
        $result['status'] = 'disconnected';
    }
    
    return $result;
}

// Test the connection
$connection_result = testMikroTikConnection(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);

echo json_encode($connection_result);
?>