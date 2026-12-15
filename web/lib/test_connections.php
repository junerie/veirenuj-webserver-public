<?php
require_once __DIR__ . '/../api/routeros_api.class.php';
require_once __DIR__ . '/safe_config_loader.php';

// Load configuration
$config = loadMikroTikConfig(__DIR__ . '/../config/config.php');

if (!$config) {
    echo "Configuration not found\n";
    exit;
}

// Connect to MikroTik
$API = new RouterosAPI();
$API->debug = false;
$API->timeout = 10;
$API->attempts = 3;

if (!$API->connect($config['MT_SERVER'], $config['MT_USERNAME'], $config['MT_PASSWORD'], $config['MT_PORT'])) {
    echo "Failed to connect to MikroTik\n";
    exit;
}

// Get firewall connections
$connections = $API->comm("/ip/firewall/connection/print");

echo "Total connections: " . count($connections) . "\n";

// Show first 5 connections
for ($i = 0; $i < min(5, count($connections)); $i++) {
    $conn = $connections[$i];
    echo "Connection $i:\n";
    echo "  src-address: " . ($conn['src-address'] ?? 'N/A') . "\n";
    echo "  dst-address: " . ($conn['dst-address'] ?? 'N/A') . "\n";
    echo "  dst-host: " . ($conn['dst-host'] ?? 'N/A') . "\n";
    echo "  protocol: " . ($conn['protocol'] ?? 'N/A') . "\n";
    echo "  bytes: " . ($conn['bytes'] ?? 'N/A') . "\n";
    echo "\n";
}

// Get active users
$activeUsers = $API->comm("/ip/hotspot/active/print");

echo "Total active users: " . count($activeUsers) . "\n";

// Show first 5 active users
for ($i = 0; $i < min(5, count($activeUsers)); $i++) {
    $user = $activeUsers[$i];
    echo "User $i:\n";
    echo "  user: " . ($user['user'] ?? 'N/A') . "\n";
    echo "  address: " . ($user['address'] ?? 'N/A') . "\n";
    echo "  mac-address: " . ($user['mac-address'] ?? 'N/A') . "\n";
    echo "  uptime: " . ($user['uptime'] ?? 'N/A') . "\n";
    echo "\n";
}

$API->disconnect();
?>