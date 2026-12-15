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

// Add debug to check if files exist
$debug_info = [];
$debug_info['api_file_exists'] = file_exists(__DIR__ . '/../api/routeros_api.class.php');
$debug_info['config_file_exists'] = file_exists(__DIR__ . '/../config/config.php');

try {
    require_once __DIR__ . '/../api/routeros_api.class.php';
    $debug_info['api_loaded'] = true;
} catch (Exception $e) {
    $debug_info['api_error'] = $e->getMessage();
}

try {
    require_once __DIR__ . '/../config/config.php';
    $debug_info['config_loaded'] = true;
    $debug_info['mt_server_defined'] = defined('MT_SERVER');
    $debug_info['mt_server_value'] = defined('MT_SERVER') ? MT_SERVER : 'NOT DEFINED';
} catch (Exception $e) {
    $debug_info['config_error'] = $e->getMessage();
}

$API = new RouterosAPI();
$API->debug = false;
$API->timeout = 3;
$API->attempts = 3;
$API->delay = 3;

$debug_info['connection_attempt'] = true;
$debug_info['mt_credentials'] = [
    'server' => defined('MT_SERVER') ? MT_SERVER : 'NOT DEFINED',
    'username' => defined('MT_USERNAME') ? MT_USERNAME : 'NOT DEFINED',
    'port' => defined('MT_PORT') ? MT_PORT : 'NOT DEFINED'
];

if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    echo json_encode([
        'error' => 'Failed to connect to Mikrotik',
        'debug' => $debug_info,
        'timestamp' => date('Y-m-d H:i:s'),
        'totalReminders' => 0,
        'reminders' => []
    ]);
    exit;
}

$debug_info['connection_success'] = true;

function checkPaymentReminders($API) {
    $reminders = [];
    $debugInfo = [];
    
    try {
        // Get PPPoE secrets for subscribers
        $pppoeUsers = $API->comm("/ppp/secret/print");
        
        $debugInfo['total_pppoe_users'] = count($pppoeUsers);
        $debugInfo['sample_users'] = array_slice($pppoeUsers, 0, 3); // First 3 users for debugging
        
        foreach ($pppoeUsers as $user) {
            // Display ALL PPP secrets, not just those with expiry dates
            $username = $user['name'] ?? 'Unknown';
            $profile = $user['profile'] ?? 'default';
            $service = $user['service'] ?? 'ppp';
            $disabled = isset($user['disabled']) && $user['disabled'] === 'true';
            
            // Parse comment for expiry date and payment info: format "expiry:YYYY-MM-DD,amount:XX,plan:XXX"
            $comment = $user['comment'] ?? '';
            $expiryDate = 'Not Set';
            $amount = 'Not Set';
            $plan = 'Not Set';
            $daysRemaining = 999;
            $status = 'No Expiry Info';
            $urgency = 'secondary';
            
            if (!empty($comment)) {
                $commentParts = explode(',', $comment);
                
                foreach ($commentParts as $part) {
                    $part = trim($part);
                    if (strpos($part, 'expiry:') === 0) {
                        $expiryDate = substr($part, 7); // Remove 'expiry:' prefix
                    } elseif (strpos($part, 'amount:') === 0) {
                        $amount = substr($part, 7); // Remove 'amount:' prefix
                    } elseif (strpos($part, 'plan:') === 0) {
                        $plan = substr($part, 5); // Remove 'plan:' prefix
                    }
                }
                
                // If valid expiry date found, calculate days remaining
                if ($expiryDate !== 'Not Set' && strtotime($expiryDate)) {
                    $expiry = strtotime($expiryDate);
                    $today = time();
                    $daysRemaining = floor(($expiry - $today) / (24 * 60 * 60));
                    
                    if ($daysRemaining < 0) {
                        $status = 'EXPIRED (' . abs($daysRemaining) . ' days ago)';
                        $urgency = 'danger';
                    } elseif ($daysRemaining <= 1) {
                        $status = 'EXPIRES TODAY/TOMORROW';
                        $urgency = 'danger';
                    } elseif ($daysRemaining <= 3) {
                        $status = 'CRITICAL - ' . $daysRemaining . ' days left';
                        $urgency = 'danger';
                    } elseif ($daysRemaining <= 7) {
                        $status = $daysRemaining . ' days remaining';
                        $urgency = 'warning';
                    } else {
                        $status = $daysRemaining . ' days remaining';
                        $urgency = 'info';
                    }
                } elseif ($expiryDate !== 'Not Set') {
                    $status = 'Invalid Date Format';
                    $urgency = 'warning';
                }
            }
            
            // Add ALL users to the reminders list
            $reminders[] = [
                'username' => $username,
                'profile' => $profile,
                'service' => $service,
                'plan' => $plan,
                'amount' => $amount,
                'expiryDate' => $expiryDate,
                'daysRemaining' => $daysRemaining,
                'status' => $status,
                'urgency' => $urgency,
                'disabled' => $disabled,
                'comment' => $comment // Include full comment for debugging
            ];
        }
        
        // Sort by urgency (most urgent first), then by days remaining
        usort($reminders, function($a, $b) {
            $urgencyOrder = ['danger' => 1, 'warning' => 2, 'info' => 3, 'secondary' => 4];
            $aUrgency = $urgencyOrder[$a['urgency']] ?? 5;
            $bUrgency = $urgencyOrder[$b['urgency']] ?? 5;
            
            if ($aUrgency === $bUrgency) {
                return $a['daysRemaining'] - $b['daysRemaining'];
            }
            return $aUrgency - $bUrgency;
        });
        
    } catch (Exception $e) {
        error_log('Payment reminder check failed: ' . $e->getMessage());
        return [
            'error' => 'Failed to check payment reminders: ' . $e->getMessage(),
            'debug' => $debugInfo
        ];
    }
    
    return [
        'reminders' => $reminders,
        'debug' => $debugInfo
    ];
}

// Get payment reminders
$result = checkPaymentReminders($API);
$API->disconnect();

// Handle the result
if (isset($result['error'])) {
    echo json_encode([
        'success' => false,
        'error' => $result['error'],
        'debug' => $result['debug'] ?? [],
        'timestamp' => date('Y-m-d H:i:s'),
        'totalReminders' => 0,
        'reminders' => []
    ]);
} else {
    $paymentReminders = $result['reminders'];
    $debugInfo = $result['debug'];
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'totalReminders' => count($paymentReminders),
        'reminders' => $paymentReminders,
        'debug' => array_merge($debug_info, $debugInfo)
    ]);
}
?>