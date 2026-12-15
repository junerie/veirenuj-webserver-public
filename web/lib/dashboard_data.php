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

// Check if we're triggering the user activity collection
if (isset($_GET['trigger_activity_collection'])) {
    header('Content-Type: application/json');
    
    // Collect user activity data directly from MikroTik
    require_once __DIR__ . '/optimized_api.php';
    require_once __DIR__ . '/safe_config_loader.php';
    
    // Load configuration
    $config = loadMikroTikConfig(__DIR__ . '/../config/config.php');
    
    if (!$config) {
        echo json_encode([
            'success' => false,
            'message' => 'Configuration not found'
        ]);
        exit;
    }
    
    // Connect to MikroTik using optimized API
    $optAPI = new OptimizedMikroTikAPI(3); // 3 second timeout
    if (!$optAPI->connect()) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to connect to MikroTik'
        ]);
        exit;
    }
    
    try {
        // Get ALL active users to ensure none are missed
        $activeUsers = $optAPI->comm("/ip/hotspot/active/print");
        
        // Limit firewall connections to reduce processing but get more connections
        $connections = $optAPI->comm("/ip/firewall/connection/print", [
            '?limit' => '200' // Increased from 100 to 200 connections
        ]);
        
        // Create a map of active user IPs for quick lookup
        $activeUserIPs = [];
        foreach ($activeUsers as $user) {
            if (!empty($user['address'])) {
                $activeUserIPs[$user['address']] = $user;
            }
        }
        
        // Process connections to extract application activity
        $userActivities = [];
        
        // Common application port mappings
        $appPorts = [
            '53' => 'DNS',
            '80' => 'HTTP/Web',
            '443' => 'HTTPS/Web',
            '5222' => 'WhatsApp/Messenger',
            '5223' => 'WhatsApp/Messenger',
            '5228' => 'Google Services',
            '5242' => 'Viber',
            '3478' => 'Discord/STUN',
            '3479' => 'Discord',
            '19302' => 'Google Meet',
            '19303' => 'Google Meet',
            '5060' => 'VoIP/SIP',
            '5061' => 'VoIP/SIP'
        ];
        
        // Common application hostnames with more specific patterns
        $appHosts = [
            // Social Media
            'facebook' => 'Facebook',
            'fbcdn' => 'Facebook',
            'instagram' => 'Instagram',
            'whatsapp' => 'WhatsApp',
            'messenger' => 'Facebook Messenger',
            
            // Video/Streaming
            'youtube' => 'YouTube',
            'youtu.be' => 'YouTube',
            'netflix' => 'Netflix',
            'spotify' => 'Spotify',
            'twitch' => 'Twitch',
            
            // Google Services
            'google' => 'Google Services',
            'gmail' => 'Gmail',
            'gstatic' => 'Google Services',
            'gvt1' => 'Google Services',
            'gvt2' => 'Google Services',
            
            // Twitter/X
            'twitter' => 'Twitter/X',
            'x.com' => 'Twitter/X',
            
            // TikTok
            'tiktok' => 'TikTok',
            'tiktokcdn' => 'TikTok',
            
            // Snapchat
            'snapchat' => 'Snapchat',
            
            // Discord
            'discord' => 'Discord',
            
            // Telegram
            'telegram' => 'Telegram',
            
            // Skype
            'skype' => 'Skype',
            
            // Zoom
            'zoom' => 'Zoom',
            
            // Microsoft
            'microsoft' => 'Microsoft Services',
            'office' => 'Microsoft Office',
            'onedrive' => 'OneDrive',
            'live.com' => 'Microsoft Services',
            
            // Apple
            'apple' => 'Apple Services',
            'icloud' => 'iCloud',
            
            // Amazon
            'amazon' => 'Amazon Services',
            'aws' => 'Amazon Web Services'
        ];
        
        foreach ($connections as $conn) {
            // Get source IP (remove port)
            $srcAddress = isset($conn['src-address']) ? explode(':', $conn['src-address'])[0] : '';
            $dstAddress = $conn['dst-address'] ?? '';
            $dstHost = $conn['dst-host'] ?? '';
            $protocol = strtoupper($conn['protocol'] ?? 'unknown');
            
            // Extract IP and port from destination address
            $dstIP = '';
            $dstPort = '';
            if (!empty($dstAddress) && strpos($dstAddress, ':') !== false) {
                $parts = explode(':', $dstAddress);
                $dstIP = $parts[0];
                $dstPort = $parts[1];
            } else if (!empty($dstAddress)) {
                $dstIP = $dstAddress;
            }
            
            // Only process outbound connections from ACTIVE users
            if (!empty($srcAddress) && isset($activeUserIPs[$srcAddress])) {
                // Identify application
                $appName = 'Unknown Application';
                
                // Check hostname-based identification first
                if (!empty($dstHost)) {
                    $hostLower = strtolower($dstHost);
                    foreach ($appHosts as $keyword => $name) {
                        if (strpos($hostLower, $keyword) !== false) {
                            $appName = $name;
                            break;
                        }
                    }
                }
                
                // If not identified by hostname, check for known service IPs
                if ($appName === 'Unknown Application' && !empty($dstIP)) {
                    // Check for known service IP patterns
                    if ($dstIP === '8.8.8.8' || $dstIP === '8.8.4.4') {
                        $appName = 'Google DNS';
                    } else if ($dstIP === '1.1.1.1' || $dstIP === '1.0.0.1') {
                        $appName = 'Cloudflare DNS';
                    } else if (strpos($dstIP, '142.250.') === 0 || strpos($dstIP, '172.217.') === 0 || strpos($dstIP, '74.125.') === 0) {
                        // Google IP ranges
                        $appName = 'Google Services';
                    } else if (strpos($dstIP, '157.240.') === 0 || strpos($dstIP, '31.13.') === 0) {
                        // Facebook IP ranges
                        $appName = 'Facebook';
                    } else if (strpos($dstIP, '185.60.') === 0) {
                        // Instagram IP ranges
                        $appName = 'Instagram';
                    } else if (strpos($dstIP, '18.208.') === 0) {
                        // WhatsApp IP ranges
                        $appName = 'WhatsApp';
                    } else if (strpos($dstIP, '104.18.') === 0 || strpos($dstIP, '104.19.') === 0) {
                        // Cloudflare (used by many services)
                        $appName = 'Web Service';
                    }
                }
                
                // If not identified by IP, check port with more detailed logic
                if ($appName === 'Unknown Application' && !empty($dstPort)) {
                    // More detailed port-based identification
                    switch ($dstPort) {
                        case '53':
                            $appName = 'DNS';
                            break;
                        case '80':
                            $appName = 'HTTP/Web';
                            break;
                        case '443':
                            $appName = 'HTTPS/Web';
                            break;
                        case '5222':
                        case '5223':
                            $appName = 'WhatsApp/Messenger';
                            break;
                        case '5228':
                            $appName = 'Google Services';
                            break;
                        case '5242':
                            $appName = 'Viber';
                            break;
                        case '3478':
                        case '3479':
                            $appName = 'Discord/STUN';
                            break;
                        case '19302':
                        case '19303':
                            $appName = 'Google Meet';
                            break;
                        case '5060':
                        case '5061':
                            $appName = 'VoIP/SIP';
                            break;
                        default:
                            // For common application ports, provide more specific names
                            if ($dstPort >= '52000' && $dstPort <= '52999') {
                                $appName = 'Gaming/Streaming';
                            } else if ($dstPort >= '1024' && $dstPort <= '65535') {
                                $appName = "Port {$dstPort} Service";
                            } else {
                                $appName = "Port {$dstPort} Service";
                            }
                    }
                }
                
                // If still not identified, use port number
                if ($appName === 'Unknown Application' && !empty($dstPort)) {
                    $appName = "Port {$dstPort} Service";
                }
                
                // Initialize user activity array if not exists
                if (!isset($userActivities[$srcAddress])) {
                    $userActivities[$srcAddress] = [];
                }
                
                // Limit to 30 activities per user to avoid huge data (increased from 20)
                if (count($userActivities[$srcAddress]) < 30) {
                    $userActivities[$srcAddress][] = [
                        'application' => $appName,
                        'dst_host' => $dstHost ?: 'N/A',
                        'dst_address' => $dstAddress,
                        'dst_port' => $dstPort,
                        'dst_ip' => $dstIP,
                        'protocol' => $protocol,
                        'bytes' => $conn['orig-bytes'] ?? $conn['bytes'] ?? '0',
                        'packets' => $conn['orig-packets'] ?? $conn['packets'] ?? '0',
                        'time' => date('H:i:s')
                    ];
                }
            }
        }
        
        // Prepare final data structure
        $activityData = [
            'timestamp' => date('c'),
            'active_users' => $activeUsers,
            'application_activity' => $userActivities
        ];
        
        // Save to file
        $outputFile = __DIR__ . '/user_activity_data.json';
        if (file_put_contents($outputFile, json_encode($activityData, JSON_PRETTY_PRINT))) {
            echo json_encode([
                'success' => true,
                'message' => 'User activity data collected and saved successfully',
                'users_tracked' => count($activeUsers),
                'connections_processed' => count($connections)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save activity data to file'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error collecting user activity: ' . $e->getMessage()
        ]);
    }
    
    $optAPI->disconnect();
    exit;
}

header('Content-Type: application/json');
require_once __DIR__ . '/optimized_api.php';

// Simple cache system - cache data for 15 seconds instead of 5
$cacheFile = __DIR__ . '/cache_dashboard.json';
$cacheTime = 15; // Increased cache time to reduce API calls

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
    // Return cached data
    echo file_get_contents($cacheFile);
    exit;
}

// Connect to MikroTik using optimized API
$optAPI = new OptimizedMikroTikAPI(3); // 3 second timeout
if (!$optAPI->connect()) {
    echo json_encode(['error'=>'Failed to connect to Mikrotik']);
    exit;
}

// --- Mikrotik Logs --- Get more logs to ensure comprehensive data
$logs = $optAPI->getLogs(15); // Increased from 10 to 15 logs

// --- Hotspot users (to get limits) --- Get more users to ensure comprehensive data
$hotspotUsers = $optAPI->comm("/ip/hotspot/user/print", [
    '?limit' => '100' // Increased from 50 to 100 users
]);
$userLimits = [];
foreach ($hotspotUsers as $user) {
    $userLimits[$user['name']] = [
        'limit_uptime' => $user['limit-uptime'] ?? 'No Limit',
        'limit_bytes_in' => $user['limit-bytes-in'] ?? 'No Limit',
        'limit_bytes_out' => $user['limit-bytes-out'] ?? 'No Limit'
    ];
}

// --- Hotspot user profiles to get limits --- Get more profiles to ensure comprehensive data
$profiles = $optAPI->comm("/ip/hotspot/user/profile/print", [
    '?limit' => '50' // Increased from 20 to 50 profiles
]);
$profileLimits = [];
foreach ($profiles as $profile) {
    $profileLimits[$profile['name']] = [
        'session_timeout' => $profile['session-timeout'] ?? 'No Limit',
        'idle_timeout' => $profile['idle-timeout'] ?? 'No Limit',
        'keepalive_timeout' => $profile['keepalive-timeout'] ?? 'No Limit'
    ];
}

// --- Hotspot active users --- Get ALL active users to ensure none are missed
$users = $optAPI->comm("/ip/hotspot/active/print"); // Removed limit to get all active users

$totalRx = 0;
$totalTx = 0;
$activeUsers = []; // Initialize the array

foreach ($users as $u) {
    $rx = isset($u['bytes-in']) ? (int)$u['bytes-in'] : 0;
    $tx = isset($u['bytes-out']) ? (int)$u['bytes-out'] : 0;
    $totalRx += $rx;
    $totalTx += $tx;

    // Parse comment for amount, extend, profile, vendo - handle 2 different formats
    $amount = 'Unknown';
    $extend_time = 'Unknown';
    $profile_name = '';
    $vendo_name = 'Unknown';
    $comment_type = 'unknown';
    
    if (!empty($u['comment'])) {
        $comment = trim($u['comment']);
        
        // Check if it's voucher format (contains |)
        if (strpos($comment, '|') !== false) {
            // Voucher format: profile_name|amount|duration|validity
            $comment_type = 'voucher';
            $parts = explode('|', $comment);
            $profile_name = trim($parts[0] ?? '');
            $amount = trim($parts[1] ?? 'Unknown');
            $extend_time = trim($parts[2] ?? 'Unknown'); // duration
            $vendo_name = 'Voucher System'; // Indicate this is from voucher
        } else {
            // Vendo format: minutes,price,extent,vendo name (e.g., 300m,5,0,VENDO 1)
            $comment_type = 'vendo';
            $parts = explode(',', $comment);
            $extend_time = trim($parts[0] ?? 'Unknown'); // minutes
            $amount = trim($parts[1] ?? 'Unknown'); // price
            $profile_name = trim($parts[2] ?? ''); // extent
            $vendo_name = trim($parts[3] ?? 'Unknown'); // vendo name
            
            // Fix for vendo users showing as "Unknown"
            // If vendo_name is empty but we have a user name, use that as fallback
            if (($vendo_name === '' || $vendo_name === 'Unknown') && !empty($u['user'])) {
                $vendo_name = $u['user'];
            }
        }
        
        // Format amount properly
        if ($amount === '' || $amount === '0' || $amount === 'Unknown') {
            $amount = 'Unknown';
        } else {
            $amount = '₱' . $amount; // Add peso sign
        }
        
        // Ensure vendo name is not empty
        if ($vendo_name === '' || $vendo_name === '0') {
            // Use the actual user name as fallback for vendo users
            if (!empty($u['user']) && $comment_type === 'vendo') {
                $vendo_name = $u['user'];
            } else {
                $vendo_name = 'Unknown';
            }
        }
        
        // Ensure extend time is not empty
        if ($extend_time === '' || $extend_time === '0') {
            $extend_time = 'Unknown';
        }
    } else {
        // If no comment, use user name as vendo name for vendo users
        if (!empty($u['user'])) {
            $vendo_name = $u['user'];
        }
    }

    // Determine the best profile name to display - prioritize MikroTik profile
    $final_profile = 'Unknown';
    if (!empty($u['profile'])) {
        $final_profile = $u['profile']; // Use MikroTik profile first
    } elseif (!empty($profile_name) && $profile_name !== '0') {
        $final_profile = $profile_name; // Fallback to comment profile
    }
    
    // Get proper uptime limit from multiple sources - improved logic
    $uptime_limit = 'No Limit';
    
    // First check the active user directly for limit-uptime (most accurate for current session)
    if (!empty($u['limit-uptime']) && $u['limit-uptime'] !== '0s' && $u['limit-uptime'] !== '00:00:00') {
        $uptime_limit = $u['limit-uptime'];
    }
    // Check session-timeout as fallback
    elseif (!empty($u['session-timeout']) && $u['session-timeout'] !== '0s' && $u['session-timeout'] !== '00:00:00') {
        $uptime_limit = $u['session-timeout'];
    }
    // Check hotspot user limits (this is where the Limit tab settings are stored)
    elseif (!empty($u['user']) && isset($userLimits[$u['user']])) {
        $userLimit = $userLimits[$u['user']];
        if ($userLimit['limit_uptime'] !== 'No Limit' && $userLimit['limit_uptime'] !== '0s' && $userLimit['limit_uptime'] !== '00:00:00' && !empty($userLimit['limit_uptime'])) {
            $uptime_limit = $userLimit['limit_uptime'];
        }
    }
    // Check profile limits if user has a profile
    elseif (!empty($u['profile']) && isset($profileLimits[$u['profile']])) {
        $profileLimit = $profileLimits[$u['profile']];
        if ($profileLimit['session_timeout'] !== 'No Limit' && $profileLimit['session_timeout'] !== '0s') {
            $uptime_limit = $profileLimit['session_timeout'];
        }
    }
    
    $activeUsers[] = [
        'name' => $u['user'] ?? 'Unknown',
        'profile' => $u['profile'] ?? 'Unknown', // Keep original MikroTik profile
        'profile_name' => $final_profile, // Display the actual user profile
        'ip' => $u['address'] ?? 'Unknown',
        'mac' => $u['mac-address'] ?? 'Unknown',
        'session_time' => $u['uptime'] ?? 'Unknown',
        'limit_uptime' => $uptime_limit, // Show proper uptime limit
        'rx' => $rx,
        'tx' => $tx,
        'amount' => $amount,
        'extend_time' => $extend_time,
        'vendo_name' => $vendo_name,
        'comment_type' => $comment_type // Track whether it's vendo or voucher
    ];
}

// --- Top 20 users by bandwidth --- Increased from 10 to 20 to show more users
usort($activeUsers, function ($a, $b) {
    return ($b['rx'] + $b['tx']) - ($a['rx'] + $a['tx']);
});
$topUsers = array_slice($activeUsers, 0, 20); // Increased from 10 to 20

// --- JSON Output ---
$output = json_encode([
    'logs' => $logs,
    'totalRx' => $totalRx,
    'totalTx' => $totalTx,
    'activeUsers' => $activeUsers,
    'topUsers' => $topUsers,
    'lastUpdate' => date('Y-m-d H:i:s'),
    'totalActive' => count($activeUsers)
]);

// Save to cache
file_put_contents($cacheFile, $output);

echo $output;
?>