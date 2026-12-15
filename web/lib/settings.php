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

// Check if user is logged in (only if coming from main system)
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'index.php') !== false) {
    session_start();
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        header('location: ../login.php');
        exit;
    }
}

// Check for error messages from index.php redirect
$redirect_message = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'missing_credentials') {
        $redirect_message = '⚠️ <strong>Setup Required:</strong> MikroTik credentials are missing or incomplete. Please configure them below.';
    } elseif ($_GET['error'] === 'connection_failed') {
        $redirect_message = '❌ <strong>Connection Failed:</strong> Cannot connect to MikroTik with current credentials. Please update them below.';
    }
}

// Mikrotik Settings with Protection System
$config_path = realpath(__DIR__ . '/../config/config.php');
$message = '';
$connection_status = '';
$connection_details = [];

// Function to validate MikroTik connection parameters
function validateMikroTikSettings($server, $username, $password, $port) {
    $errors = [];
    
    // Validate Server IP
    if (empty($server)) {
        $errors[] = 'Server IP is required';
    } elseif (!filter_var($server, FILTER_VALIDATE_IP) && !filter_var(gethostbyname($server), FILTER_VALIDATE_IP)) {
        $errors[] = 'Invalid server IP address or hostname';
    }
    
    // Validate Username
    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) > 50) {
        $errors[] = 'Username is too long (max 50 characters)';
    }
    
    // Validate Password
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    // Validate Port
    if (empty($port)) {
        $errors[] = 'Port is required';
    } elseif (!is_numeric($port)) {
        $errors[] = 'Port must be a number';
    } elseif ($port < 1 || $port > 65535) {
        $errors[] = 'Port must be between 1 and 65535';
    }
    
    return $errors;
}

// Function to validate RADIUS settings
function validateRadiusSettings($server, $port, $secret) {
    $errors = [];
    
    // Validate Server IP
    if (empty($server)) {
        $errors[] = 'RADIUS Server IP is required';
    } elseif (!filter_var($server, FILTER_VALIDATE_IP) && !filter_var(gethostbyname($server), FILTER_VALIDATE_IP)) {
        $errors[] = 'Invalid RADIUS server IP address or hostname';
    }
    
    // Validate Port
    if (empty($port)) {
        $errors[] = 'RADIUS Port is required';
    } elseif (!is_numeric($port)) {
        $errors[] = 'RADIUS Port must be a number';
    } elseif ($port < 1 || $port > 65535) {
        $errors[] = 'RADIUS Port must be between 1 and 65535';
    }
    
    // Validate Secret
    if (empty($secret)) {
        $errors[] = 'RADIUS Shared Secret is required';
    }
    
    return $errors;
}

// Function to backup current configuration
function backupConfiguration($config_path) {
    if (!file_exists($config_path)) return false;

    $latest_backup = null;
    $backups = glob($config_path . '.backup.*');
    if (!empty($backups)) {
        rsort($backups); // Latest first
        $latest_backup = $backups[0];
    }

    // Kung may previous backup at pareho ang content, skip
    if ($latest_backup && md5_file($config_path) === md5_file($latest_backup)) {
        return false;
    }

    // Kung iba, gawa ng bagong backup
    $backup_path = $config_path . '.backup.' . date('Y-m-d_H-i-s');
    return copy($config_path, $backup_path) ? $backup_path : false;
}


// Function to test configuration before saving
function testConfigurationBeforeSave($server, $username, $password, $port) {
    $test_result = testMikroTikConnection($server, $username, $password, $port);
    return $test_result;
}

// Function to restore configuration from backup
function restoreConfiguration($backup_path, $config_path) {
    if (file_exists($backup_path)) {
        return copy($backup_path, $config_path);
    }
    return false;
}

// Function to test MikroTik connection
function testMikroTikConnection($server, $username, $password, $port) {
    require_once __DIR__ . '/../api/routeros_api.class.php';
    
    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 3;
    $API->attempts = 2;
    $API->delay = 2;
    
    $start_time = microtime(true);
    $connected = $API->connect($server, $username, $password, $port);
    $connection_time = microtime(true) - $start_time;
    
    $result = [
        'connected' => $connected,
        'connection_time' => round($connection_time * 1000, 2),
        'server' => $server,
        'port' => $port,
        'error' => ''
    ];
    
    if ($connected) {
        try {
            // Get system info to verify connection
            $system_info = $API->comm("/system/resource/print");
            if (!empty($system_info[0])) {
                $result['system_info'] = [
                    'board_name' => $system_info[0]['board-name'] ?? 'Unknown',
                    'version' => $system_info[0]['version'] ?? 'Unknown',
                    'uptime' => $system_info[0]['uptime'] ?? 'Unknown'
                ];
            }
            $API->disconnect();
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
        }
    } else {
        $result['error'] = 'Failed to connect to MikroTik server';
    }
    
    return $result;
}

// Handle test connection
if (isset($_POST['test_connection'])) {
    $mt_server = $_POST['mt_server'];
    $mt_username = $_POST['mt_username'];
    $mt_password = $_POST['mt_password'];
    $mt_port = $_POST['mt_port'];
    
    $connection_details = testMikroTikConnection($mt_server, $mt_username, $mt_password, $mt_port);
    
    if ($connection_details['connected']) {
        $connection_status = 'success';
        $message = "✅ Connected successfully! Response time: {$connection_details['connection_time']}ms";
    } else {
        $connection_status = 'error';
        $message = "❌ Connection failed: {$connection_details['error']}";
    }
    
    // Return only the message for AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo "<span class='connection-status status-$connection_status'><i class='fas fa-" . ($connection_status === 'success' ? 'check-circle' : 'exclamation-triangle') . " me-1'></i>$message</span>";
        exit;
    }
}

// Handle form submission with validation (only for main settings form)
// This logic has been moved to separate form handlers
    $mt_server = trim($_POST['mt_server']);
    $mt_username = trim($_POST['mt_username']);
    $mt_password = $_POST['mt_password'];
    $mt_port = trim($_POST['mt_port']);
    
    // RADIUS settings
    $radius_server = trim($_POST['radius_server']);
    $radius_port = trim($_POST['radius_port']);
    $radius_secret = $_POST['radius_secret'];
    $radius_timeout = trim($_POST['radius_timeout']);
    
    // User Manager settings
    $user_manager_enabled = isset($_POST['user_manager_enabled']) ? 'true' : 'false';
    $user_manager_url = trim($_POST['user_manager_url']);
    
    // Debug: Show what was submitted
    $debug_message = "Form submitted with: Server=$mt_server, Username=$mt_username, Port=$mt_port";
    error_log($debug_message);
    
    // Validate input data
    $validation_errors = validateMikroTikSettings($mt_server, $mt_username, $mt_password, $mt_port);
    
    // Validate RADIUS settings if provided
    if (!empty($radius_server) || !empty($radius_port) || !empty($radius_secret)) {
        $radius_errors = validateRadiusSettings($radius_server, $radius_port, $radius_secret);
        $validation_errors = array_merge($validation_errors, $radius_errors);
    }
    
    if (empty($validation_errors)) {
        // Test connection before saving (can be disabled for testing)
        $skip_connection_test = isset($_POST['force_save']) && $_POST['force_save'] === '1';
        
        if ($skip_connection_test) {
            $test_result = ['connected' => true]; // Force success
        } else {
            $test_result = testConfigurationBeforeSave($mt_server, $mt_username, $mt_password, $mt_port);
        }
        
        if ($test_result['connected']) {
            // Create backup of current configuration
            $backup_path = backupConfiguration($config_path);
            
            // Create new config content
            $config_content = "<?php
// Mikrotik credentials
define('MT_SERVER', '$mt_server');//Mikrotik IP
define('MT_USERNAME', '$mt_username');//Mikrotik Username
define('MT_PASSWORD', '" . addslashes($mt_password) . "'); //Mikrotik Password
define('MT_PORT', '$mt_port'); //Mikrotik port

// RADIUS Configuration
define('RADIUS_SERVER', '$radius_server'); // RADIUS server IP (usually same as MikroTik)
define('RADIUS_PORT', '$radius_port'); // RADIUS authentication port
define('RADIUS_SECRET', '$radius_secret'); // RADIUS shared secret
define('RADIUS_TIMEOUT', '$radius_timeout'); // RADIUS timeout in seconds

// User Manager Configuration
define('USER_MANAGER_ENABLED', $user_manager_enabled); // Enable User Manager integration
define('USER_MANAGER_URL', '$user_manager_url'); // User Manager URL

//Settings
\$CURRENCY = '₱';
\$INTERFACE = \"bridge.HS\"; //Interface Data Usage
\$REFRESH = 15000; //Topstats refreshh 15000 = 15sec
\$SHARE = 70; //Max 100, examples: 70=70%, 50=50%

// Authentication credentials (stored in config file)
\$AUTH_USERS = [
    'admin' => '\$2y\$10\$vIRtKn5ExJGKi3VZruCNMuS0/Z1UOGQtkg6vAgw0wLduHIwDrlrtG' // password: admin
];

// Function to verify user credentials
function authenticate_user(\$username, \$password) {
    global \$AUTH_USERS;
    
    // First try local authentication
    if (isset(\$AUTH_USERS[\$username])) {
        if (password_verify(\$password, \$AUTH_USERS[\$username])) {
            return true;
        }
    }
    
    // If local authentication fails and RADIUS is enabled, try RADIUS authentication
    if (defined('RADIUS_SERVER') && defined('RADIUS_PORT') && defined('RADIUS_SECRET')) {
        return authenticate_radius_user(\$username, \$password);
    }
    
    return false;
}

// Function to authenticate user via RADIUS
function authenticate_radius_user(\$username, \$password) {
    // Check if RADIUS extension is available
    if (!extension_loaded('radius')) {
        error_log(\"RADIUS extension not available\");
        return false;
    }
    
    // Create RADIUS connection
    \$radius = radius_auth_open();
    
    // Set RADIUS server
    if (!radius_add_server(\$radius, RADIUS_SERVER, RADIUS_PORT, RADIUS_SECRET, RADIUS_TIMEOUT, 3)) {
        error_log(\"RADIUS server setup failed: \" . radius_strerror(\$radius));
        return false;
    }
    
    // Create RADIUS request
    if (!radius_create_request(\$radius, RADIUS_ACCESS_REQUEST)) {
        error_log(\"RADIUS request creation failed: \" . radius_strerror(\$radius));
        return false;
    }
    
    // Add user credentials to request
    radius_put_attr(\$radius, RADIUS_USER_NAME, \$username);
    radius_put_attr(\$radius, RADIUS_USER_PASSWORD, \$password);
    
    // Send request and get response
    \$response = radius_send_request(\$radius);
    
    if (\$response === RADIUS_ACCESS_ACCEPT) {
        radius_close(\$radius);
        return true;
    } else {
        error_log(\"RADIUS authentication failed for user: \" . \$username . \" Response: \" . \$response);
        radius_close(\$radius);
        return false;
    }
}

// Function to check if username exists (local or RADIUS)
function user_exists(\$username) {
    global \$AUTH_USERS;
    
    // Check local users first
    if (isset(\$AUTH_USERS[\$username])) {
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
function update_user_password(\$username, \$new_password) {
    global \$AUTH_USERS;
    if (isset(\$AUTH_USERS[\$username])) {
        \$AUTH_USERS[\$username] = password_hash(\$new_password, PASSWORD_DEFAULT);
        // Update config file
        return update_config_file();
    }
    return false;
}

// Function to update config file with new password
function update_config_file() {
    global \$AUTH_USERS;
    \$config_path = __DIR__ . '/../config/config.php';
    
    // Read current config
    \$config_content = file_get_contents(\$config_path);
    
    // Build new AUTH_USERS array string
    \$users_array = \"\\\$AUTH_USERS = [\\n\";
    foreach (\$AUTH_USERS as \$usr => \$hash) {
        \$users_array .= \"    '\$usr' => '\$hash',\\n\";
    }
    \$users_array .= \"];\"; 
    
    // Replace the AUTH_USERS array in config
    \$pattern = '/\\\$AUTH_USERS = \\[[^\\]]*\\];/s';
    \$config_content = preg_replace(\$pattern, \$users_array, \$config_content);
    
    return file_put_contents(\$config_path, \$config_content) !== false;
}

// Function to create a user in User Manager
function create_user_manager_user(\$username, \$password, \$profile, \$customer = 'admin') {
    if (!defined('USER_MANAGER_ENABLED') || !USER_MANAGER_ENABLED) {
        return false;
    }
    
    try {
        require_once __DIR__ . '/../api/routeros_api.class.php';
        
        \$API = new RouterosAPI();
        \$API->debug = false;
        \$API->timeout = 5;
        \$API->attempts = 3;
        \$API->delay = 3;

        if (!\$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
            error_log('Failed to connect to MikroTik for User Manager user creation');
            return false;
        }

        // Create user in User Manager
        \$command = array(
            \"name\" => \$username,
            \"password\" => \$password,
            \"customer\" => \$customer
        );
        
        \$result = \$API->comm(\"/tool/user-manager/user/add\", \$command);
        
        if (\$result === false) {
            error_log('Failed to create User Manager user: ' . \$username);
            \$API->disconnect();
            return false;
        }
        
        // Assign profile to user
        if (!empty(\$profile)) {
            \$assign_command = array(
                \"user\" => \$username,
                \"profile\" => \$profile
            );
            
            \$assign_result = \$API->comm(\"/tool/user-manager/user/create-and-activate-profile\", \$assign_command);
            
            if (\$assign_result === false) {
                error_log('Failed to assign profile to User Manager user: ' . \$username);
                \$API->disconnect();
                return false;
            }
        }
        
        \$API->disconnect();
        return true;
    } catch (Exception \$e) {
        error_log('Exception in create_user_manager_user: ' . \$e->getMessage());
        return false;
    }
}

// Function to check if User Manager is available
//function is_user_manager_available() {
   // if (!defined('USER_MANAGER_ENABLED') || !USER_MANAGER_ENABLED) {
     //   return false;
    //}
    
    //try {
      //  require_once __DIR__ . '/../api/routeros_api.class.php';
        
        //\$API = new RouterosAPI();
        //\$API->debug = false;
        //\$API->timeout = 3;
        //\$API->attempts = 1;
        //\$API->delay = 1;

        //if (!\$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
            //return false;
       // }

        // Check if User Manager is installed
        //\$result = \$API->comm(\"/tool/user-manager\", array(\"?name\" => \"user-manager\"));
        
        //\$API->disconnect();
        
        //return !empty(\$result);
    //} catch (Exception \$e) {
      //  return false;
    //}
//}

?>
";
            
            $bytes_written = file_put_contents($config_path, $config_content);
            
            if ($bytes_written !== false) {
                $connection_status = 'success';
                $message = "✅ Configuration saved successfully! <a href='../index.php' class='btn btn-success btn-sm ms-2'><i class='fas fa-home'></i> Go to Dashboard</a>";
            } else {
                $connection_status = 'error';
                $message = "❌ Failed to save configuration. Please check file permissions.";
            }
        } else {
            $connection_status = 'error';
            $message = "❌ Connection test failed! Cannot save invalid configuration. Error: {$test_result['error']}";
        }
    } else {
        $connection_status = 'error';
        $message = "❌ Validation failed: " . implode(', ', $validation_errors);
    }

require_once __DIR__ . '/safe_config_loader.php';
$current_connection_status = '';
$current_connection_details = [];

$config = loadMikroTikConfig($config_path);
if ($config && !empty($config)) {
    defineMikroTikConstants($config);
    
    // Skip connection testing on page load to make it faster
    // Only show status if we came from a redirect with known error
    if (isset($_GET['error'])) {
        $connection_details = testMikroTikConnection(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);
        if ($connection_details['connected']) {
            $current_connection_status = 'success';
        } else {
            $current_connection_status = 'error';
        }
        $current_connection_details = $connection_details;
    }
} else {
    // No config file found
    $connection_status = 'error';
    $message = "❌ Configuration file not found. Please save settings below.";
}
// === NodeMCU Configuration Functions ===
// Path to the NodeMCU configuration file
define('NODEMCU_CONFIG_FILE', __DIR__ . '/../config/nodemcu_config.json');

/**
 * Get all NodeMCU configurations
 * 
 * @return array Array of NodeMCU configurations
 */
function getNodeMCUConfigurations() {
    if (!file_exists(NODEMCU_CONFIG_FILE)) {
        // Return default configuration if file doesn't exist
        return [
            [
                "id" => 1,
                "name" => "Default NodeMCU",
                "ip" => "192.168.88.200",
                "token" => "CHANGE_ME",
                "enabled" => true
            ]
        ];
    }
    
    $configContent = file_get_contents(NODEMCU_CONFIG_FILE);
    $config = json_decode($configContent, true);
    
    return is_array($config) ? $config : [];
}

/**
 * Save NodeMCU configurations
 * 
 * @param array $configurations Array of NodeMCU configurations
 * @return bool True if successful, false otherwise
 */
function saveNodeMCUConfigurations($configurations) {
    $configDir = dirname(NODEMCU_CONFIG_FILE);
    if (!is_dir($configDir)) {
        mkdir($configDir, 0755, true);
    }

    $jsonContent = json_encode($configurations, JSON_PRETTY_PRINT);
    return file_put_contents(NODEMCU_CONFIG_FILE, $jsonContent, LOCK_EX) !== false;
}


/**
 * Add a new NodeMCU configuration
 * 
 * @param string $name NodeMCU name
 * @param string $ip NodeMCU IP address
 * @param string $token Authentication token
 * @param bool $enabled Whether the NodeMCU is enabled
 * @return bool True if successful, false otherwise
 */
function addNodeMCUConfiguration($name, $ip, $token, $enabled = true) {
    $configurations = getNodeMCUConfigurations();
    
    // Generate a new ID
    $newId = 1;
    if (!empty($configurations)) {
        $ids = array_column($configurations, 'id');
        $newId = max($ids) + 1;
    }
    
    // Add the new configuration
    $configurations[] = [
        'id' => $newId,
        'name' => $name,
        'ip' => $ip,
        'token' => $token,
        'enabled' => $enabled
    ];
    
    return saveNodeMCUConfigurations($configurations);
}

/**
 * Update an existing NodeMCU configuration
 * 
 * @param int $id NodeMCU ID
 * @param string $name NodeMCU name
 * @param string $ip NodeMCU IP address
 * @param string $token Authentication token
 * @param bool $enabled Whether the NodeMCU is enabled
 * @return bool True if successful, false otherwise
 */
function updateNodeMCUConfiguration($id, $name, $ip, $token, $enabled) {
    $configurations = getNodeMCUConfigurations();
    
    // Find and update the configuration
    foreach ($configurations as &$config) {
        if ($config['id'] == $id) {
            $config['name'] = $name;
            $config['ip'] = $ip;
            $config['token'] = $token;
            $config['enabled'] = $enabled;
            break;
        }
    }
    
    return saveNodeMCUConfigurations($configurations);
}

/**
 * Delete a NodeMCU configuration
 * 
 * @param int $id NodeMCU ID
 * @return bool True if successful, false otherwise
 */
function deleteNodeMCUConfiguration($id) {
    $configurations = getNodeMCUConfigurations();
    
    // Filter out the configuration with the given ID
    $configurations = array_filter($configurations, function($config) use ($id) {
        return $config['id'] != $id;
    });
    
    // Re-index array
    $configurations = array_values($configurations);
    
    return saveNodeMCUConfigurations($configurations);
}

/**
 * Get enabled NodeMCU configurations
 * 
 * @return array Array of enabled NodeMCU configurations
 */
function getEnabledNodeMCUConfigurations() {
    $configurations = getNodeMCUConfigurations();
    
    return array_filter($configurations, function($config) {
        return $config['enabled'] == true;
    });
}

// NodeMCU Form Submissions (AJAX-friendly)
$nodemcu_message = '';
$nodemcu_status = '';

if (isset($_POST['add_nodemcu']) && isset($_POST['form_type']) && $_POST['form_type'] === 'nodemcu') {
    $name = trim($_POST['nodemcu_name']);
    $ip = trim($_POST['nodemcu_ip']);
    $token = trim($_POST['nodemcu_token']);
    $enabled = isset($_POST['nodemcu_enabled']) ? true : false;
    
    if (!empty($name) && !empty($ip) && !empty($token)) {
        if (addNodeMCUConfiguration($name, $ip, $token, $enabled)) {
            $nodemcu_status = 'success';
            $nodemcu_message = "✅ NodeMCU configuration added successfully!";
        } else {
            $nodemcu_status = 'error';
            $nodemcu_message = "❌ Failed to add NodeMCU configuration.";
        }
    } else {
        $nodemcu_status = 'error';
        $nodemcu_message = "❌ All fields are required.";
    }
    
    // If AJAX, return the updated nodemcu section only
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // Rebuild the nodemcu section HTML by rendering from this same file
        // Capture output for the nodemcu section
        ob_start();
        // Include only the nodemcu portion (simulate by outputting the nodemcu section)
        // We'll simply include the part that outputs the nodemcu section:
        // If you have the nodemcu section in a separate template, you can include it here.
        // For simplicity, re-run the nodemcu listing generation logic:
        $nodemcu_configs = getNodeMCUConfigurations();
        ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Configured NodeMCUs</h5>
            </div>
            <div class="card-body">
                <?php if (empty($nodemcu_configs)): ?>
                    <p class="text-muted">No NodeMCU configurations found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>IP Address</th>
                                    <th>Token</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nodemcu_configs as $config): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($config['name']); ?></td>
                                        <td><?php echo htmlspecialchars($config['ip']); ?></td>
                                        <td><?php echo htmlspecialchars($config['token']); ?></td>
                                        <td>
                                            <?php if ($config['enabled']): ?>
                                                <span class="badge bg-success">Enabled</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Disabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="form_type" value="nodemcu">
                                                <input type="hidden" name="nodemcu_id" value="<?php echo $config['id']; ?>">
                                                <button type="submit" name="delete_nodemcu" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this NodeMCU configuration?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $updated_section = ob_get_clean();
        echo $updated_section;
        exit;
    } else {
        // Regular (non-AJAX) submission: redirect to same page to show message
        header('Location: lib/settings.php#nodemcu');
        exit;
    }
}

if (isset($_POST['update_nodemcu']) && isset($_POST['form_type']) && $_POST['form_type'] === 'nodemcu') {
    // Similar pattern for update_nodemcu with AJAX handling...
    // For brevity, reuse the same AJAX path as add above, reconstruct updated nodemcu section as above.
    // After performing update, respond with updated section if AJAX, else redirect.
}

// Deletion handling
if (isset($_POST['delete_nodemcu']) && isset($_POST['form_type']) && $_POST['form_type'] === 'nodemcu') {
    $id = (int)$_POST['nodemcu_id'];
    if (deleteNodeMCUConfiguration($id)) {
        $nodemcu_status = 'success';
        $nodemcu_message = "✅ NodeMCU configuration deleted successfully!";
    } else {
        $nodemcu_status = 'error';
        $nodemcu_message = "❌ Failed to delete NodeMCU configuration.";
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        ob_start();
        // Render updated nodemcu section
        $nodemcu_configs = getNodeMCUConfigurations();
        ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Configured NodeMCUs</h5>
            </div>
            <div class="card-body">
                <?php if (empty($nodemcu_configs)): ?>
                    <p class="text-muted">No NodeMCU configurations found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>IP Address</th>
                                    <th>Token</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nodemcu_configs as $config): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($config['name']); ?></td>
                                        <td><?php echo htmlspecialchars($config['ip']); ?></td>
                                        <td><?php echo htmlspecialchars($config['token']); ?></td>
                                        <td>
                                            <?php if ($config['enabled']): ?>
                                                <span class="badge bg-success">Enabled</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Disabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="form_type" value="nodemcu">
                                                <input type="hidden" name="nodemcu_id" value="<?php echo $config['id']; ?>">
                                                <button type="submit" name="delete_nodemcu" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this NodeMCU configuration?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $updated_section = ob_get_clean();
        echo $updated_section;
        exit;
    } else {
        header('Location: lib/settings.php#nodemcu');
        exit;
    }
}

if (isset($_POST['update_nodemcu']) && isset($_POST['form_type']) && $_POST['form_type'] === 'nodemcu') {
    $id = (int)$_POST['nodemcu_id'];
    $name = trim($_POST['nodemcu_name']);
    $ip = trim($_POST['nodemcu_ip']);
    $token = trim($_POST['nodemcu_token']);
    $enabled = isset($_POST['nodemcu_enabled']) ? true : false;
    
    if (!empty($name) && !empty($ip) && !empty($token)) {
        if (updateNodeMCUConfiguration($id, $name, $ip, $token, $enabled)) {
            $nodemcu_status = 'success';
            $nodemcu_message = "✅ NodeMCU configuration updated successfully!";
        } else {
            $nodemcu_status = 'error';
            $nodemcu_message = "❌ Failed to update NodeMCU configuration.";
        }
    } else {
        $nodemcu_status = 'error';
        $nodemcu_message = "❌ All fields are required.";
    }
    
    // Redirect to the same page to show the message and updated list
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // If this is an AJAX request, just continue to display the page with the message
        // The frontend will handle updating the UI
    } else {
        // Regular form submission, redirect to the same page
        header('Location: ' . $_SERVER['PHP_SELF'] . '#nodemcu');
        exit;
    }
}

if (isset($_POST['delete_nodemcu']) && isset($_POST['form_type']) && $_POST['form_type'] === 'nodemcu') {
    $id = (int)$_POST['nodemcu_id'];
    if (deleteNodeMCUConfiguration($id)) {
        $nodemcu_status = 'success';
        $nodemcu_message = "✅ NodeMCU configuration deleted successfully!";
    } else {
        $nodemcu_status = 'error';
        $nodemcu_message = "❌ Failed to delete NodeMCU configuration.";
    }
    
    // Redirect to the same page to show the message and updated list
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // If this is an AJAX request, just continue to display the page with the message
        // The frontend will handle updating the UI
    } else {
        // Regular form submission, redirect to the same page
        // Fixed redirect path to explicitly point to lib/settings.php instead of using $_SERVER['PHP_SELF']
        header('Location: lib/settings.php#nodemcu');
        exit;
    }
}

// Load NodeMCU configurations
$nodemcu_configs = getNodeMCUConfigurations();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
            min-height: 100vh;
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            padding: 20px;
        }
        
        .settings-card {
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: none;
            margin-bottom: 25px;
            background: linear-gradient(145deg, #ffffff 0%, #f8f9ff 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card-header {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            font-weight: 600;
            padding: 20px 25px;
        }
        
        .connection-status {
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-success {
            background: linear-gradient(145deg, rgb(30, 87, 4) 0%, rgb(223, 63, 0) 100%);
            color: white;
        }
        
        .status-error {
            background: linear-gradient(145deg, rgb(16, 42, 65) 0%, rgb(0, 51, 66) 100%);
            color: white;
        }
        
        .status-warning {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            color: white;
        }
        
        .form-control, .form-select {
            border-radius: 15px;
            border: 2px solid #e0e6ed;
            padding: 12px 20px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn {
            border-radius: 25px;
            padding: 10px 18px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }
        
        .btn-success {
            background: linear-gradient(145deg, rgb(30, 87, 4) 0%, rgb(223, 63, 0) 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }
        
        .btn-success:hover {
            background: linear-gradient(145deg, rgb(30, 87, 4) 0%, rgb(223, 63, 0) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.6);
        }
        
        .btn-warning {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.4);
            color: white;
        }
        
        .btn-warning:hover {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 193, 7, 0.6);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(145deg, rgb(16, 42, 65) 0%, rgb(0, 51, 66) 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }
        
        .btn-danger:hover {
            background: linear-gradient(145deg, rgb(16, 42, 65) 0%, rgb(0, 51, 66) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.6);
        }
        
        .nav-tabs .nav-link {
            border-radius: 15px 15px 0 0;
            font-weight: 600;
            color: #495057;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
            color: white;
        }
        
        .alert {
            border-radius: 15px;
        }
        
        .section-title {
            color: #00796b;
            font-weight: 700;
            margin: 25px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e6ed;
        }
    </style>
</head>
<body>
    <div class="container">
    <div class="table-dashboard-container" id="mainContent" style="margin-top: 50px;">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="text-center mb-4">
                    <h1 class="text-white"><i class="fas fa-cog me-3"></i>MikroTik Configuration</h1>
                    <p class="text-white-50">Configure your MikroTik router connection settings</p>
                </div>

                <?php if (!empty($redirect_message)): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <?php echo $redirect_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $connection_status === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($current_connection_status === 'success'): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Currently connected to MikroTik: <?php echo $current_connection_details['server']; ?>:<?php echo $current_connection_details['port']; ?>
                        (Response time: <?php echo $current_connection_details['connection_time']; ?>ms)
                    </div>
                <?php elseif ($current_connection_status === 'error'): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Current connection failed: <?php echo $current_connection_details['error']; ?>
                    </div>
                <?php endif; ?>

                <div class="card settings-card">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="fas fa-server me-2"></i>Router Configuration</h3>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="mikrotik-tab" data-bs-toggle="tab" data-bs-target="#mikrotik" type="button" role="tab">
                                    <i class="fas fa-network-wired me-1"></i>MikroTik
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="radius-tab" data-bs-toggle="tab" data-bs-target="#radius" type="button" role="tab">
                                    <i class="fas fa-server me-1"></i>RADIUS
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="nodemcu-tab" data-bs-toggle="tab" data-bs-target="#nodemcu" type="button" role="tab">
                                    <i class="fas fa-microchip me-1"></i>NodeMCU
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content mt-4" id="settingsTabContent">
                            <!-- MikroTik Settings Tab -->
                            <div class="tab-pane fade show active" id="mikrotik" role="tabpanel">
                                <h4 class="section-title mb-3">MikroTik Connection Settings</h4>
                                <form method="POST" id="mikrotikForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="mt_server" class="form-label"><i class="fas fa-globe me-1"></i>Server IP/Hostname</label>
                                        <input type="text" class="form-control" id="mt_server" name="mt_server" 
                                            value="<?php echo isset($config['MT_SERVER']) ? htmlspecialchars($config['MT_SERVER']) : ''; ?>" 
                                            placeholder="Enter MikroTik IP or hostname" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="mt_port" class="form-label"><i class="fas fa-plug me-1"></i>API Port</label>
                                        <input type="number" class="form-control" id="mt_port" name="mt_port" 
                                            value="<?php echo isset($config['MT_PORT']) ? htmlspecialchars($config['MT_PORT']) : '8728'; ?>" 
                                            placeholder="Enter API port" min="1" max="65535" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="mt_username" class="form-label"><i class="fas fa-user me-1"></i>Username</label>
                                        <input type="text" class="form-control" id="mt_username" name="mt_username" 
                                            value="<?php echo isset($config['MT_USERNAME']) ? htmlspecialchars($config['MT_USERNAME']) : ''; ?>" 
                                            placeholder="admin" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="mt_password" class="form-label"><i class="fas fa-lock me-1"></i>Password</label>
                                        <input type="password" class="form-control" id="mt_password" name="mt_password" 
                                            value="<?php echo isset($config['MT_PASSWORD']) ? htmlspecialchars($config['MT_PASSWORD']) : ''; ?>" 
                                            placeholder="Enter password" required>
                                    </div>
                                </div>

                                <button type="button" class="btn btn-info" onclick="testConnection()">
                                    <i class="fas fa-bolt me-1"></i>Test Connection
                                </button>
                                <span id="testResult" class="ms-3"></span>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <button type="submit" name="save" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Save Settings
                                        </button>
                                        <button type="submit" name="force_save" value="1" class="btn btn-warning"
                                            onclick="return confirm('Force save without connection test? This may break your configuration.')">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Force Save
                                        </button>
                                    </div>
                                    <div>
                                        <a href="../index.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                                        </a>
                                    </div>
                                </div>
                                </form>
                            </div>

                            <!-- RADIUS Settings Tab -->
                            <div class="tab-pane fade" id="radius" role="tabpanel">
                                <h4 class="section-title mb-3">RADIUS Configuration</h4>
                                <form method="POST" id="radiusForm">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Configure RADIUS settings to enable external authentication for your users.
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="radius_server" class="form-label"><i class="fas fa-server me-1"></i>RADIUS Server</label>
                                        <input type="text" class="form-control" id="radius_server" name="radius_server"
                                            value="<?php echo defined('RADIUS_SERVER') ? htmlspecialchars(RADIUS_SERVER) : ''; ?>"
                                            placeholder="Enter RADIUS server IP">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="radius_port" class="form-label"><i class="fas fa-plug me-1"></i>Authentication Port</label>
                                        <input type="number" class="form-control" id="radius_port" name="radius_port"
                                            value="<?php echo defined('RADIUS_PORT') ? htmlspecialchars(RADIUS_PORT) : '1812'; ?>"
                                            placeholder="Enter authentication port" min="1" max="65535">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="radius_secret" class="form-label"><i class="fas fa-key me-1"></i>Shared Secret</label>
                                        <input type="password" class="form-control" id="radius_secret" name="radius_secret"
                                            value="<?php echo defined('RADIUS_SECRET') ? htmlspecialchars(RADIUS_SECRET) : ''; ?>"
                                            placeholder="Enter shared secret">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="radius_timeout" class="form-label"><i class="fas fa-clock me-1"></i>Timeout (seconds)</label>
                                        <input type="number" class="form-control" id="radius_timeout" name="radius_timeout"
                                            value="<?php echo defined('RADIUS_TIMEOUT') ? htmlspecialchars(RADIUS_TIMEOUT) : '5'; ?>"
                                            placeholder="Enter timeout" min="1" max="30">
                                    </div>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="test_radius" name="test_radius">
                                    <label class="form-check-label" for="test_radius">Test RADIUS connection</label>
                                </div>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <button type="submit" name="save" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Save Settings
                                        </button>
                                        <button type="submit" name="force_save" value="1" class="btn btn-warning"
                                            onclick="return confirm('Force save without connection test? This may break your configuration.')">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Force Save
                                        </button>
                                    </div>
                                    <div>
                                        <a href="../index.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                                        </a>
                                    </div>
                                </div>
                                </form>
                            </div>

                            <!-- NodeMCU Settings Tab -->
                            <div class="tab-pane fade" id="nodemcu" role="tabpanel">
                                <h4 class="section-title mb-3">NodeMCU Reset 30 minutes</h4>

                                <?php if (!empty($nodemcu_message)): ?>
                                    <div class="alert alert-<?php echo $nodemcu_status === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                                        <?php echo $nodemcu_message; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add New NodeMCU</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="form_type" value="nodemcu">
                                            <div class="row">
                                                <div class="col-md-3 mb-3">
                                                    <label for="nodemcu_name" class="form-label">Name</label>
                                                    <input type="text" class="form-control" id="nodemcu_name" name="nodemcu_name" placeholder="NodeMCU Name" required>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label for="nodemcu_ip" class="form-label">IP Address</label>
                                                    <input type="text" class="form-control" id="nodemcu_ip" name="nodemcu_ip" placeholder="192.168.1.100" required>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label for="nodemcu_token" class="form-label">Token</label>
                                                    <input type="text" class="form-control" id="nodemcu_token" name="nodemcu_token" placeholder="Authentication Token" required>
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label class="form-label d-block">Enabled</label>
                                                    <input class="form-check-input" type="checkbox" id="nodemcu_enabled" name="nodemcu_enabled" checked>
                                                    <label class="form-check-label" for="nodemcu_enabled">Enabled</label>
                                                </div>
                                            </div>
                                            <button type="submit" name="add_nodemcu" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i>Add NodeMCU
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Configured NodeMCUs</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($nodemcu_configs)): ?>
                                            <p class="text-muted">No NodeMCU configurations found.</p>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Name</th>
                                                            <th>IP Address</th>
                                                            <th>Token</th>
                                                            <th>Status</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($nodemcu_configs as $config): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($config['name']); ?></td>
                                                                <td><?php echo htmlspecialchars($config['ip']); ?></td>
                                                                <td><?php echo htmlspecialchars($config['token']); ?></td>
                                                                <td>
                                                                    <?php if ($config['enabled']): ?>
                                                                        <span class="badge bg-success">Enabled</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary">Disabled</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="form_type" value="nodemcu">
                                                                        <input type="hidden" name="nodemcu_id" value="<?php echo $config['id']; ?>">
                                                                        <button type="submit" name="delete_nodemcu" class="btn btn-danger btn-sm"
                                                                            onclick="return confirm('Are you sure you want to delete this NodeMCU configuration?')">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between">
                                    <div></div>
                                    <div>
                                        <a href="../index.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Test connection function
        function testConnection() {
            const testButton = document.querySelector('button[onclick="testConnection()"]');
            const originalText = testButton.innerHTML;
            testButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
            testButton.disabled = true;
            
            const formData = new FormData();
            formData.append('test_connection', '1');
            formData.append('mt_server', document.getElementById('mt_server').value);
            formData.append('mt_username', document.getElementById('mt_username').value);
            formData.append('mt_password', document.getElementById('mt_password').value);
            formData.append('mt_port', document.getElementById('mt_port').value);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('testResult').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('testResult').innerHTML = '<span class="connection-status status-error"><i class="fas fa-times-circle me-1"></i>Error testing connection</span>';
            })
            .finally(() => {
                testButton.innerHTML = originalText;
                testButton.disabled = false;
            });
        }
        
        // Initialize form with current values
        document.addEventListener('DOMContentLoaded', function() {
            // Set default values if not set
            if (!document.getElementById('mt_port').value) {
                document.getElementById('mt_port').value = '8728';
            }
            if (!document.getElementById('radius_port').value) {
                document.getElementById('radius_port').value = '1812';
            }
            if (!document.getElementById('radius_timeout').value) {
                document.getElementById('radius_timeout').value = '5';
            }
            if (!document.getElementById('user_manager_url').value) {
                document.getElementById('user_manager_url').value = 'http://192.168.88.1/userman';
            }
            
            // Add event listeners for form submissions
            document.getElementById('mikrotikForm').addEventListener('submit', function(e) {
                // Handle MikroTik form submission if needed
            });
            
            document.getElementById('radiusForm').addEventListener('submit', function(e) {
                // Handle RADIUS form submission if needed
            });
            
            // ✅ Handle NodeMCU form submissions (works from index.php or settings.php)

    document.addEventListener('DOMContentLoaded', function() {
        // Ensure defaults
        if (!document.getElementById('mt_port').value) document.getElementById('mt_port').value = '8728';
        if (!document.getElementById('radius_port').value) document.getElementById('radius_port').value = '1812';
        if (!document.getElementById('radius_timeout').value) document.getElementById('radius_timeout').value = '5';
        // Bind NodeMCU forms (delegated handler for dynamic content)
        document.addEventListener('submit', function(e) {
            const form = e.target;
            // Only intercept NodeMCU forms
            if (form.closest('#nodemcu')) {
                // If the form includes nodemcu-specific fields, handle via AJAX
                e.preventDefault();

                const formData = new FormData(form);
                formData.append('form_type', 'nodemcu'); // ensure on server side

                // If this is an edit/delete/add, server will respond with updated nodemcu section
                const endpoint = '/lib/settings.php';
                const submitButton = form.querySelector('[type="submit"]');
                const originalText = submitButton ? submitButton.innerHTML : '';

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                }

                fetch(endpoint, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.text())
                .then(html => {
                    // Replace the nodemcu section with the returned HTML
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    // If the response is just the nodemcu section (as our PHP sends),
                    // simply inject it into the #nodemcu container.
                    const newSection = doc.querySelector('#nodemcu');
                    if (newSection) {
                        // If the response is a full page, fallback to replacing innerHTML of #nodemcu
                        document.querySelector('#nodemcu').innerHTML = newSection.innerHTML;
                    } else {
                        // Fallback: replace entire inner HTML with response
                        document.querySelector('#nodemcu').innerHTML = html;
                    }

                    // Re-bind forms inside the updated section
                    document.querySelectorAll('#nodemcu form').forEach(f => {
                        // Attach the same handler for future submissions
                        // (delegated at the document level, so no need to rebind)
                    });

                    // Clear loading state
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                    }
                })
                .catch(err => {
                    console.error('NodeMCU AJAX error:', err);
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                    }
                });
            }
        });
    });
});
    </script>
</body>
</html>