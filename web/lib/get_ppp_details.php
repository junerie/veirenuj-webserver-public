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

$username = $_GET['username'] ?? '';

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

    // Get PPP secret details
    $pppSecrets = $API->comm("/ppp/secret/print", ["?name" => $username]);
    
    if (empty($pppSecrets)) {
        throw new Exception("PPP secret for username '$username' not found");
    }

    $secret = $pppSecrets[0];
    
    // Parse comment for additional info
    $comment = $secret['comment'] ?? '';
    $expiryDate = 'Not Set';
    $amount = 'Not Set';
    $plan = 'Not Set';
    
    if (!empty($comment)) {
        $commentParts = explode(',', $comment);
        
        foreach ($commentParts as $part) {
            $part = trim($part);
            if (strpos($part, 'expiry:') === 0) {
                $expiryDate = substr($part, 7);
            } elseif (strpos($part, 'amount:') === 0) {
                $amount = substr($part, 7);
            } elseif (strpos($part, 'plan:') === 0) {
                $plan = substr($part, 5);
            }
        }
    }
    
    // Calculate days remaining if expiry date is set
    $daysRemaining = 'N/A';
    if ($expiryDate !== 'Not Set' && strtotime($expiryDate)) {
        $expiry = strtotime($expiryDate);
        $today = time();
        $daysRemaining = floor(($expiry - $today) / (24 * 60 * 60));
    }
    
    // Get active sessions for this user
    $activeSessions = [];
    try {
        $sessions = $API->comm("/ppp/active/print", ["?name" => $username]);
        $activeSessions = $sessions;
    } catch (Exception $e) {
        // Continue even if sessions can't be retrieved
    }

    $API->disconnect();

    $details = [
        'username' => $secret['name'] ?? 'N/A',
        'password' => $secret['password'] ?? 'N/A',
        'profile' => $secret['profile'] ?? 'N/A',
        'service' => $secret['service'] ?? 'ppp',
        'localAddress' => $secret['local-address'] ?? 'N/A',
        'remoteAddress' => $secret['remote-address'] ?? 'N/A',
        'disabled' => isset($secret['disabled']) && $secret['disabled'] === 'true',
        'comment' => $comment,
        'plan' => $plan,
        'amount' => $amount,
        'expiryDate' => $expiryDate,
        'daysRemaining' => $daysRemaining,
        'activeSessions' => count($activeSessions),
        'sessionDetails' => $activeSessions
    ];

    echo json_encode([
        "success" => true,
        "details" => $details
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