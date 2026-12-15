<?php
// Mikrotik credentials
define('MT_SERVER', '192.168.88.1');//Mikrotik IP
define('MT_USERNAME', 'admin');//Mikrotik Username
define('MT_PASSWORD', 'CHANGE_ME'); //Mikrotik Password
define('MT_PORT', '8728'); //Mikrotik port

// RADIUS Configuration
define('RADIUS_SERVER', '192.168.88.1'); // RADIUS server IP (usually same as MikroTik)
define('RADIUS_PORT', '1812'); // RADIUS authentication port
define('RADIUS_SECRET', 'CHANGE_ME'); // RADIUS shared secret
define('RADIUS_TIMEOUT', '5'); // RADIUS timeout in seconds

//Settings
$CURRENCY = '₱';
$INTERFACE = "bridge.HS"; //Interface Data Usage
$REFRESH = 60000; //Topstats refreshh 15000 = 15sec
$SHARE = 70; //Max 100, examples: 70=70%, 50=50%

// Authentication credentials (stored in config file)
$AUTH_USERS = [
    'admin' => '$2y$10$oQNmAer7u5tQNczq.WAfUOwhAOZznzZ7UO3jZM7rLhJtPJitNs6Ke' // password: admin
];

// Function to verify user credentials
function authenticate_user($username, $password) {
    global $AUTH_USERS;
    
    // First try local authentication
    if (isset($AUTH_USERS[$username])) {
        if (password_verify($password, $AUTH_USERS[$username])) {
            return true;
        }
    }
    
    // If local authentication fails and RADIUS is enabled, try RADIUS authentication
    if (defined('RADIUS_SERVER') && defined('RADIUS_PORT') && defined('RADIUS_SECRET')) {
        return authenticate_radius_user($username, $password);
    }
    
    return false;
}

// Function to authenticate user via RADIUS
function authenticate_radius_user($username, $password) {
    // Check if RADIUS extension is available
    if (!extension_loaded('radius')) {
        error_log("RADIUS extension not available");
        return false;
    }
    
    // Create RADIUS connection
    $radius = radius_auth_open();
    
    if (!$radius) {
        error_log("Failed to create RADIUS handle");
        return false;
    }
    
    // Set RADIUS server
    if (!radius_add_server($radius, RADIUS_SERVER, (int)RADIUS_PORT, RADIUS_SECRET, (int)RADIUS_TIMEOUT, 3)) {
        error_log("RADIUS server setup failed: " . radius_strerror($radius));
        radius_close($radius);
        return false;
    }
    
    // Create RADIUS request
    if (!radius_create_request($radius, RADIUS_ACCESS_REQUEST)) {
        error_log("RADIUS request creation failed: " . radius_strerror($radius));
        radius_close($radius);
        return false;
    }
    
    // Add user credentials to request
    if (!radius_put_attr($radius, RADIUS_USER_NAME, $username)) {
        error_log("Failed to add username to RADIUS request: " . radius_strerror($radius));
        radius_close($radius);
        return false;
    }
    
    if (!radius_put_attr($radius, RADIUS_USER_PASSWORD, $password)) {
        error_log("Failed to add password to RADIUS request: " . radius_strerror($radius));
        radius_close($radius);
        return false;
    }
    
    // Send request and get response
    $response = radius_send_request($radius);
    
    if ($response === false) {
        error_log("RADIUS request send failed: " . radius_strerror($radius));
        radius_close($radius);
        return false;
    }
    
    if ($response === RADIUS_ACCESS_ACCEPT) {
        radius_close($radius);
        return true;
    } else {
        error_log("RADIUS authentication failed for user: " . $username . " Response code: " . $response);
        radius_close($radius);
        return false;
    }
}

// Function to check if username exists (local or RADIUS)
function user_exists($username) {
    global $AUTH_USERS;
    
    // Check local users first
    if (isset($AUTH_USERS[$username])) {
        return true;
    }
    
    // If RADIUS is enabled, we assume the user might exist on RADIUS
    // In a real implementation, you might want to check the RADIUS database
    if (defined('RADIUS_SERVER') && defined('RADIUS_PORT') && defined('RADIUS_SECRET')) {
        return true; // For now, assume RADIUS users exist
    }
    
    return false;
}

// Function to update user password
function update_user_password($username, $new_password) {
    global $AUTH_USERS;
    if (isset($AUTH_USERS[$username])) {
        $AUTH_USERS[$username] = password_hash($new_password, PASSWORD_DEFAULT);
        // Update config file
        return update_config_file();
    }
    return false;
}

// Function to update config file with new password
function update_config_file() {
    global $AUTH_USERS;
    $config_path = __DIR__ . '/../config/config.php';
    
    // Read current config
    $config_content = file_get_contents($config_path);
    
    // Build new AUTH_USERS array string
    $users_array = "\$AUTH_USERS = [\n";
    foreach ($AUTH_USERS as $usr => $hash) {
        $users_array .= "    '$usr' => '$hash',\n";
    }
    $users_array .= "];"; 
    
    // Replace the AUTH_USERS array in config
    $pattern = '/\$AUTH_USERS = \[[^\]]*\];/s';
    $config_content = preg_replace($pattern, $users_array, $config_content);
    
    return file_put_contents($config_path, $config_content) !== false;
}

// Define RADIUS attribute constants if not already defined
if (!defined('RADIUS_USER_NAME')) {
    define('RADIUS_USER_NAME', 1);
}
if (!defined('RADIUS_USER_PASSWORD')) {
    define('RADIUS_USER_PASSWORD', 2);
}
if (!defined('RADIUS_NAS_IP_ADDRESS')) {
    define('RADIUS_NAS_IP_ADDRESS', 4);
}
if (!defined('RADIUS_NAS_PORT')) {
    define('RADIUS_NAS_PORT', 5);
}
if (!defined('RADIUS_SERVICE_TYPE')) {
    define('RADIUS_SERVICE_TYPE', 6);
}
if (!defined('RADIUS_FRAMED_PROTOCOL')) {
    define('RADIUS_FRAMED_PROTOCOL', 7);
}
if (!defined('RADIUS_FRAMED_IP_ADDRESS')) {
    define('RADIUS_FRAMED_IP_ADDRESS', 8);
}
if (!defined('RADIUS_FRAMED_IP_NETMASK')) {
    define('RADIUS_FRAMED_IP_NETMASK', 9);
}

?>
