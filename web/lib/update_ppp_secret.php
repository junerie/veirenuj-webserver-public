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
$originalUsername = $input['originalUsername'] ?? '';
$newData = $input['data'] ?? [];

if (empty($originalUsername) || empty($newData)) {
    echo json_encode(["error" => "Original username and data are required"]);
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

    // Find the PPP secret by original username
    $pppSecrets = $API->comm("/ppp/secret/print", ["?name" => $originalUsername]);
    
    if (empty($pppSecrets)) {
        throw new Exception("PPP secret for username '$originalUsername' not found");
    }

    $secret = $pppSecrets[0];
    $secretId = $secret['.id'];

    // If username is changing, check if new username already exists
    if (isset($newData['username']) && $newData['username'] !== $originalUsername) {
        $existingUsers = $API->comm("/ppp/secret/print", ["?name" => $newData['username']]);
        if (!empty($existingUsers)) {
            throw new Exception("Username '{$newData['username']}' already exists");
        }
    }

    // Prepare update parameters
    $updateParams = ['numbers' => $secretId];
    
    if (isset($newData['username'])) {
        $updateParams['name'] = $newData['username'];
    }
    if (isset($newData['password'])) {
        $updateParams['password'] = $newData['password'];
    }
    if (isset($newData['profile'])) {
        $updateParams['profile'] = $newData['profile'];
    }
    if (isset($newData['service'])) {
        $updateParams['service'] = $newData['service'];
    }
    if (isset($newData['localAddress']) && !empty($newData['localAddress'])) {
        $updateParams['local-address'] = $newData['localAddress'];
    }
    if (isset($newData['remoteAddress']) && !empty($newData['remoteAddress'])) {
        $updateParams['remote-address'] = $newData['remoteAddress'];
    }

    // Build comment with updated information
    $commentParts = [];
    if (isset($newData['expiryDate']) && !empty($newData['expiryDate'])) {
        $commentParts[] = "expiry:" . $newData['expiryDate'];
    }
    if (isset($newData['amount']) && !empty($newData['amount'])) {
        $commentParts[] = "amount:" . $newData['amount'];
    }
    if (isset($newData['plan']) && !empty($newData['plan'])) {
        $commentParts[] = "plan:" . $newData['plan'];
    }
    if (isset($newData['additionalComment']) && !empty($newData['additionalComment'])) {
        $commentParts[] = $newData['additionalComment'];
    }
    
    if (!empty($commentParts)) {
        $updateParams['comment'] = implode(',', $commentParts);
    }

    // Update the PPP secret
    $result = $API->comm("/ppp/secret/set", $updateParams);

    $API->disconnect();

    if ($result === false) {
        throw new Exception("Failed to update PPP secret");
    }

    echo json_encode([
        "success" => true,
        "message" => "Successfully updated PPP secret for '$originalUsername'",
        "originalUsername" => $originalUsername,
        "newUsername" => $newData['username'] ?? $originalUsername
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