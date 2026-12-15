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

if (empty($username)) {
    echo json_encode(["error" => "Username is required"]);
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

    // Check if user has active sessions and disconnect them first
    try {
        $activeSessions = $API->comm("/ppp/active/print", ["?name" => $username]);
        if (!empty($activeSessions)) {
            // Disconnect active sessions
            foreach ($activeSessions as $session) {
                $sessionId = $session['.id'];
                $API->comm("/ppp/active/remove", ["numbers" => $sessionId]);
            }
        }
    } catch (Exception $e) {
        // Continue even if session disconnection fails
        error_log("Warning: Could not disconnect active sessions for $username: " . $e->getMessage());
    }

    // Remove the PPP secret
    $result = $API->comm("/ppp/secret/remove", ["numbers" => $secretId]);

    $API->disconnect();

    if ($result === false) {
        throw new Exception("Failed to remove PPP secret");
    }

    echo json_encode([
        "success" => true,
        "message" => "Successfully removed subscriber '$username' and disconnected any active sessions",
        "username" => $username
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