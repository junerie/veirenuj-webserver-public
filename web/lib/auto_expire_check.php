<?php
/**
 * Automatic PPP Expiration Checker
 * Checks for expired PPP users and adds them to NON-PAYMENT list
 * Author: Junerie N. Vicoy
 */

// Include required configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../api/routeros_api.class.php';

/**
 * Check for expired PPP users and add them to NON-PAYMENT list
 */
function checkAndProcessExpiredPPPUsers() {
    try {
        // Connect to MikroTik
        $API = new RouterosAPI();
        $API->debug = false;
        $API->timeout = 5;
        
        if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
            error_log("Failed to connect to MikroTik for expiration check");
            return false;
        }
        
        // Get all PPP secrets
        $pppSecrets = $API->comm("/ppp/secret/print");
        
        $expiredUsers = [];
        $currentTime = time();
        
        foreach ($pppSecrets as $secret) {
            $name = $secret['name'] ?? '';
            $comment = $secret['comment'] ?? '';
            $disabled = isset($secret['disabled']) && $secret['disabled'] === 'true';
            
            // Skip if already disabled
            if ($disabled) {
                continue;
            }
            
            // Parse comment for expiry date
            $expiryDate = parseExpiryDateFromComment($comment);
            
            // If we have an expiry date and it's in the past
            if ($expiryDate && strtotime($expiryDate) <= $currentTime) {
                // Check if user is already in NON-PAYMENT list
                if (!isUserInNonPaymentList($API, $name)) {
                    // Add user to NON-PAYMENT list
                    if (addUserToNonPaymentList($API, $name, $comment)) {
                        // Disable the PPP secret
                        $API->comm("/ppp/secret/disable", array(".id" => $name));
                        
                        $expiredUsers[] = $name;
                        error_log("User $name added to NON-PAYMENT list and disabled due to expiration");
                    }
                }
            }
        }
        
        $API->disconnect();
        
        if (count($expiredUsers) > 0) {
            error_log("Processed " . count($expiredUsers) . " expired PPP users: " . implode(', ', $expiredUsers));
        }
        
        return $expiredUsers;
        
    } catch (Exception $e) {
        error_log("Error in checkAndProcessExpiredPPPUsers: " . $e->getMessage());
        if (isset($API)) {
            $API->disconnect();
        }
        return false;
    }
}

/**
 * Parse expiry date from comment
 * @param string $comment
 * @return string|null Expiry date in Y-m-d format or null
 */
function parseExpiryDateFromComment($comment) {
    if (empty($comment)) {
        return null;
    }
    
    // Look for "expiry:YYYY-MM-DD" pattern
    if (preg_match('/expiry:(\d{4}-\d{2}-\d{2})/', $comment, $matches)) {
        return $matches[1];
    }
    
    return null;
}

/**
 * Check if user is already in NON-PAYMENT list
 * @param RouterosAPI $API
 * @param string $username
 * @return bool
 */
function isUserInNonPaymentList($API, $username) {
    $addressLists = $API->comm("/ip/firewall/address-list/print", array(
        "?list" => "NON-PAYMENT",
        "?comment" => "Expired PPP: " . $username
    ));
    
    return !empty($addressLists);
}

/**
 * Add user to NON-PAYMENT list
 * @param RouterosAPI $API
 * @param string $username
 * @param string $comment
 * @return bool
 */
function addUserToNonPaymentList($API, $username, $comment) {
    try {
        // Try to get user's IP from active sessions
        $activeSessions = $API->comm("/ppp/active/print", array("?name" => $username));
        $userIP = '';
        
        if (!empty($activeSessions)) {
            $userIP = $activeSessions[0]['address'] ?? '';
        }
        
        // If we have an IP, add to NON-PAYMENT list
        if (!empty($userIP)) {
            $command = array(
                "list" => "NON-PAYMENT",
                "address" => $userIP,
                "comment" => "Expired PPP: " . $username,
                "timeout" => "7d"
            );
            
            $result = $API->comm("/ip/firewall/address-list/add", $command);
            return $result !== false;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error adding user $username to NON-PAYMENT list: " . $e->getMessage());
        return false;
    }
}

// Run the check if this script is executed directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $result = checkAndProcessExpiredPPPUsers();
    
    if ($result !== false) {
        if (count($result) > 0) {
            echo "Successfully processed " . count($result) . " expired users:\n";
            foreach ($result as $user) {
                echo "- $user\n";
            }
        } else {
            echo "No expired users found.\n";
        }
    } else {
        echo "Error processing expired users.\n";
        exit(1);
    }
}
?>