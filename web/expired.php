<?php
// Handle expired user redirects for MikroTik version 7
// This script will be called when users are in the NON-PAYMENT or expired_users list

// Get the client IP
$client_ip = $_SERVER['REMOTE_ADDR'];

// Log the access for debugging
error_log("Expired user access from IP: " . $client_ip . " at " . date('Y-m-d H:i:s'));

// You can add more sophisticated logic here, such as:
// 1. Checking if the IP is actually in the expired list
// 2. Showing customized messages based on user data
// 3. Integrating with a database for more detailed information

// For now, just include the expired.html page
include 'web/expired_portal.php';
?>