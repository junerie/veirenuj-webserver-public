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
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(403);
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = $input['username'] ?? '';
$action = $input['action'] ?? ''; // 'disable' or 'enable'

if (empty($username) || empty($action)) {
    echo json_encode(["error" => "Username and action are required"]);
    exit;
}

if (!in_array($action, ['disable', 'enable'])) {
    echo json_encode(["error" => "Invalid action. Must be 'disable' or 'enable'"]);
    exit;
}

try {
    require_once __DIR__ . '/../api/routeros_api.class.php';
    require_once __DIR__ . '/../config/config.php';

    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 5;
    $API->attempts = 3;
    $API->delay = 3;

    if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
        throw new Exception('Failed to connect to MikroTik router');
    }

    // Find the PPP secret by username
    $pppSecrets = $API->comm("/ppp/secret/print", ["?name" => $username]);
    
    if (empty($pppSecrets)) {
        throw new Exception("PPP secret for username '$username' not found");
    }

    $secret = $pppSecrets[0];
    $secretId = $secret['.id'];

    // Perform the action
    if ($action === 'disable') {
        $result = $API->comm("/ppp/secret/disable", ["numbers" => $secretId]);
    } else {
        $result = $API->comm("/ppp/secret/enable", ["numbers" => $secretId]);
    }

    $API->disconnect();

    if ($result === false) {
        throw new Exception("Failed to $action PPP secret");
    }

    echo json_encode([
        "success" => true,
        "message" => "Successfully " . ($action === 'disable' ? 'disabled' : 'enabled') . " account for '$username'",
        "username" => $username,
        "action" => $action
    ]);

} catch (Exception $e) {
    if (isset($API)) {
        $API->disconnect();
    }
    
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>