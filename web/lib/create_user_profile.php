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

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Check if this is an AJAX form submission
$is_ajax_form_submit = isset($_POST['ajax_submit']) && $_POST['ajax_submit'] === '1';

// Debug: Log all incoming requests
error_log("=== CREATE PROFILE PAGE ACCESS ===");
error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("POST keys: " . (empty($_POST) ? 'NONE' : implode(', ', array_keys($_POST))));
error_log("POST data: " . print_r($_POST, true));
if (isset($_POST['create_profile'])) {
    error_log("create_profile button was clicked!");
} else {
    error_log("create_profile button NOT detected in POST data");
}
if ($is_ajax_form_submit) {
    error_log("This is an AJAX form submit");
} else {
    error_log("This is NOT an AJAX form submit");
}

// Check if user is logged in
// When loaded via AJAX, we still need to start the session
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // If this is an AJAX request, return an error response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['error' => 'Session expired. Please refresh the page and log in again.']);
        exit;
    } else {
        header('location: ../login.php');
        exit;
    }
}

require_once __DIR__ . '/../api/routeros_api.class.php';
require_once __DIR__ . '/../config/config.php';

$API = new RouterosAPI();
$API->debug = false;
$API->timeout = 3;
$API->attempts = 3;
$API->delay = 3;

$message = '';
$message_type = '';
$connection_status = '';

// Test MikroTik connection
$connected = $API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);
if (!$connected) {
    $connection_status = 'error';
    $message = '❌ Failed to connect to MikroTik. Please check your settings.';
    $message_type = 'danger';
}

// Get existing pools for dropdown
$pools = [];
if ($connected) {
    try {
        $pools = $API->comm("/ip/pool/print");
    } catch (Exception $e) {
        // Continue even if pools fail to load
    }
}

// Handle form submission
if (isset($_POST['create_profile']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log form submission for debugging
    error_log("FORM SUBMITTED: create_profile button clicked");
    error_log("POST data: " . print_r($_POST, true));
    error_log("Is AJAX submit: " . ($is_ajax_form_submit ? 'YES' : 'NO'));
    
    if (!$connected) {
        $message = '❌ Cannot create profile: Not connected to MikroTik. Please check your connection settings.';
        $message_type = 'danger';
        error_log("ERROR: Form submitted but not connected to MikroTik");
    } else {
        // Get form data with proper defaults
        $profile_name = trim($_POST['profile_name'] ?? '');
        $profile_address_pool = trim($_POST['address_pool'] ?? '');
        $idle_timeout = '00:05:00'; // Fixed as per requirement
        $keepalive_timeout = '00:10:00'; // Fixed as per requirement
        $shared_users = (int)($_POST['shared_users'] ?? 1);
        $rate_limit = trim($_POST['rate_limit'] ?? '');
        
        // Log form data for debugging
        error_log("Form data - Name: $profile_name, Pool: $profile_address_pool, Users: $shared_users, Rate: $rate_limit");
        
        // Validation
        $errors = [];
        
        if (empty($profile_name)) {
            $errors[] = 'Profile name is required';
        } elseif (!preg_match('/^[a-zA-Z0-9_-]+$/', $profile_name)) {
            $errors[] = 'Profile name can only contain letters, numbers, underscore, and dash';
        }
        
        if (empty($profile_address_pool)) {
            $errors[] = 'Address pool is required';
        }
        
        if ($shared_users < 1 || $shared_users > 100) {
            $errors[] = 'Shared users must be between 1 and 100';
        }
        
        if (!empty($rate_limit)) {
            // Validate rate limit format (e.g., "1M/1M", "512k/512k")
            if (!preg_match('/^\d+[kmgKMG]?\/\d+[kmgKMG]?$/', $rate_limit)) {
                $errors[] = 'Rate limit must be in format like "1M/1M" or "512k/512k"';
            }
        }
        
        // Check if profile already exists
        if (empty($errors)) {
            try {
                $existing_profiles = $API->comm("/ip/hotspot/user/profile/print", [".proplist" => "name", "?name" => $profile_name]);
                if (is_array($existing_profiles) && !empty($existing_profiles)) {
                    $errors[] = "Profile '$profile_name' already exists. Please choose a different name.";
                    error_log("ERROR: Profile $profile_name already exists");
                    
                    // If this is an AJAX form submission, return JSON response immediately
                    if ($is_ajax_form_submit) {
                        if ($connected) {
                            $API->disconnect();
                        }
                        echo json_encode([
                            'success' => false,
                            'message' => "❌ Profile '$profile_name' already exists. Please choose a different name."
                        ]);
                        exit;
                    }
                }
            } catch (Exception $e) {
                error_log("ERROR: Failed to check existing profiles: " . $e->getMessage());
                // Continue anyway, the add command will fail if it exists
            }
        }
        
        if (empty($errors)) {
            try {
                // Create profile parameters
                $params = [
                    'name' => $profile_name,
                    'idle-timeout' => $idle_timeout,
                    'keepalive-timeout' => $keepalive_timeout,
                    'shared-users' => (string)$shared_users
                ];
                
                // Add pool if available
                if (!empty($profile_address_pool)) {
                    $params['address-pool'] = $profile_address_pool;
                }
                
                // Add rate limit if specified
                if (!empty($rate_limit)) {
                    $params['rate-limit'] = $rate_limit;
                }
                
                // Try to load scripts but don't fail if they don't work
                $onlogin_script = '';
                $onlogout_script = '';
                
                if (file_exists(__DIR__ . '/login_script.txt')) {
                    $onlogin_script = file_get_contents(__DIR__ . '/login_script.txt');
                }
                if (file_exists(__DIR__ . '/logout_script.txt')) {
                    $onlogout_script = file_get_contents(__DIR__ . '/logout_script.txt');
                }
                
                // Only add scripts if they're not empty AND user wants them
                $add_scripts = isset($_POST['include_scripts']) && $_POST['include_scripts'] === '1';
                
                if ($add_scripts) {
                    if ($onlogin_script && strlen(trim($onlogin_script)) > 0) {
                        // Properly format the script for MikroTik API
                        $formatted_login_script = format_script_for_mikrotik($onlogin_script);
                        $params['on-login'] = $formatted_login_script;
                    }
                    if ($onlogout_script && strlen(trim($onlogout_script)) > 0) {
                        // Properly format the script for MikroTik API
                        $formatted_logout_script = format_script_for_mikrotik($onlogout_script);
                        $params['on-logout'] = $formatted_logout_script;
                    }
                }
                
                // Log parameters being sent
                error_log("Creating profile with params: " . print_r($params, true));
                
                // Create the profile
                $response = $API->comm("/ip/hotspot/user/profile/add", $params);
                
                // Log API response for debugging
                error_log("API Response: " . print_r($response, true));
                error_log("Response type: " . gettype($response));
                
                // Verify profile was created by checking if it exists
                $verify_profile = $API->comm("/ip/hotspot/user/profile/print", [".proplist" => "name", "?name" => $profile_name]);
                $profile_exists = is_array($verify_profile) && !empty($verify_profile);
                
                error_log("Profile verification: " . ($profile_exists ? "EXISTS" : "NOT FOUND"));
                
                // Check if profile was actually created (improved logic)
                if ($profile_exists) {
                    $message = "✅ User profile '$profile_name' created successfully!";
                    $message_type = 'success';
                    error_log("SUCCESS: Profile '$profile_name' created and verified");
                    
                    // If this is an AJAX form submission, return JSON response
                    if ($is_ajax_form_submit) {
                        if ($connected) {
                            $API->disconnect();
                        }
                        echo json_encode([
                            'success' => true,
                            'message' => $message,
                            'profile_name' => $profile_name
                        ]);
                        exit;
                    }
                    
                    // Clear form values after success
                    $profile_name = '';
                    $profile_address_pool = '';
                    $shared_users = 1;
                    $rate_limit = '';
                } else {
                    // Check for specific API errors
                    if (isset($response['!trap'])) {
                        $error_msg = isset($response['!trap'][0]['message']) ? $response['!trap'][0]['message'] : 'Unknown API error';
                        $message = "❌ MikroTik API Error: $error_msg";
                        error_log("API ERROR: " . $error_msg);
                    } elseif ($response === false) {
                        $message = "❌ Failed to create user profile: API call returned false. Check MikroTik connection.";
                        error_log("ERROR: API call returned false");
                    } else {
                        $message = "❌ Profile creation failed - profile not found after creation attempt.";
                        error_log("ERROR: Profile not found after creation attempt");
                    }
                    $message_type = 'danger';
                    
                    // If this is an AJAX form submission, return JSON response
                    if ($is_ajax_form_submit) {
                        if ($connected) {
                            $API->disconnect();
                        }
                        echo json_encode([
                            'success' => false,
                            'message' => $message
                        ]);
                        exit;
                    }
                }
                
            } catch (Exception $e) {
                $message = "❌ Error creating profile: " . $e->getMessage();
                $message_type = 'danger';
                error_log("EXCEPTION: " . $e->getMessage());
                
                // If this is an AJAX form submission, return JSON response
                if ($is_ajax_form_submit) {
                    if ($connected) {
                        $API->disconnect();
                    }
                    echo json_encode([
                        'success' => false,
                        'message' => $message
                    ]);
                    exit;
                }
            }
        } else {
            $message = "❌ Validation errors: " . implode(', ', $errors);
            $message_type = 'danger';
            error_log("VALIDATION ERRORS: " . implode(', ', $errors));
            
            // If this is an AJAX form submission, return JSON response
            if ($is_ajax_form_submit) {
                if ($connected) {
                    $API->disconnect();
                }
                echo json_encode([
                    'success' => false,
                    'message' => $message
                ]);
                exit;
            }
        }
    }
}

if ($connected) {
    $API->disconnect();
}

// If this is an AJAX form submission that didn't process, return error
if ($is_ajax_form_submit) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Form submission not processed'
    ]);
    exit;
}

// Function to properly format scripts for MikroTik API - EXACT COPY PASTE
function format_script_for_mikrotik($script) {
    // Remove ONLY the first line if it's a PHP opening tag (for .txt files that might have been saved with <?php)
    $lines = explode("\n", $script);
    if (isset($lines[0]) && (trim($lines[0]) === '<?php' || trim($lines[0]) === '<?')) {
        array_shift($lines);
    }
    
    // Process lines to convert ### comments to # comments for MikroTik compatibility
    $processed_lines = [];
    foreach ($lines as $line) {
        // Convert ### comment lines to # comment lines
        if (preg_match('/^\s*###[^#]*###\s*$/', $line)) {
            // This is a ### --- comment --- ### line, convert to # comment
            $line = preg_replace('/^\s*###[^#]*###\s*$/', '# ' . trim($line, '# \t'), $line);
        } elseif (preg_match('/^\s*#+/', $line)) {
            // This is any other comment line starting with #, ensure it starts with single #
            $line = preg_replace('/^(\s*)#+/', '$1#', $line);
        }
        $processed_lines[] = $line;
    }
    
    // Join all lines back together with newlines (exact copy paste)
    $formatted_script = implode("\n", $processed_lines);
    
    // Escape only the necessary characters for MikroTik API
    $formatted_script = str_replace('"', '\"', $formatted_script);
    $formatted_script = str_replace('$', '\$', $formatted_script);
    
    // Additional escaping for MikroTik API
    $formatted_script = str_replace('[', '\[', $formatted_script);
    $formatted_script = str_replace(']', '\]', $formatted_script);
    
    return $formatted_script;
}

// If this is an AJAX form submission, we should have already returned JSON by now
// If we reach here with AJAX submission, something went wrong
if ($is_ajax_form_submit) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Unexpected form processing error'
    ]);
    exit;
}
?> 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User Profile - JuanFi Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
</head>
<body>

<!-- Create User Profile Content -->
<style>
    body {
        background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
        min-height: 100vh;
        font-family: 'Segoe UI', Roboto, Arial, sans-serif;
        padding: 20px;
    }
    .card { 
        background: linear-gradient(145deg, #ffffff 0%, #f8f9ff 100%);
        border: none;
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .card:hover { 
        transform: translateY(-8px) scale(1.02);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    }
    .card-header.bg-primary {
        border-radius: 20px 20px 0 0 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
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
    .btn-secondary {
        background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
        border: none;
        box-shadow: 0 4px 12px rgba(79, 172, 254, 0.4);
        color: white;
    }
    .btn-secondary:hover {
        background: linear-gradient(145deg, rgb(50, 87, 119) 0%, rgb(6, 138, 145) 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(79, 172, 254, 0.6);
        color: white;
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
    .info-box {
        background: linear-gradient(145deg, rgb(16, 42, 65) 0%, rgb(0, 51, 66) 100%);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
    }
    .readonly-field {
        background-color: #f8f9fa;
        color: #6c757d;
    }
    .help-card {
        background: linear-gradient(145deg, rgb(16, 42, 65) 0%, rgb(0, 51, 66) 100%);
        color: white;
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        height: 100%;
    }
    .help-card h6 {
        color: #66ccff;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        padding-bottom: 8px;
        margin-bottom: 15px;
    }
    .help-card ul, .help-card ol {
        padding-left: 20px;
    }
    .help-card li {
        margin-bottom: 8px;
        transition: all 0.3s ease;
    }
    .help-card li:hover {
        padding-left: 5px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
    }
    .help-card code {
        background: rgba(0, 0, 0, 0.3);
        padding: 2px 6px;
        border-radius: 4px;
    }
    /* Fix z-index to appear above navbar if any (navbar has z-index: 1030) */
    .modal {
        z-index: 1055 !important;
    }
    
    .modal-backdrop {
        z-index: 1050 !important;
    }
</style>
<div class="container mt-2">
    <div class="row justify-content-center">
        <div class="col-md-12">
                <!-- Header -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>Create MikroTik User Profile
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- Connection Status -->
                        <?php if ($connection_status === 'error'): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Cannot connect to MikroTik. Please check your settings in 
                                <a href="settings.php" class="alert-link">Settings</a>.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Connected to MikroTik successfully.
                            </div>
                        <?php endif; ?>
                        
                        <!-- Navigation -->
                        <div class="d-flex gap-2 mb-3">
                            <a href="../index.php" class="btn btn-secondary">
                                <i class="fas fa-home me-1"></i>Dashboard
                            </a>
                            <a href="settings.php" class="btn btn-secondary">
                                <i class="fas fa-cog me-1"></i>Settings
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Messages -->
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Information Box -->
                <div class="info-box">
                    <h6><i class="fas fa-info-circle me-2"></i>Profile Creation Information</h6>
                    <ul class="mb-0">
                        <li><strong>Idle Timeout:</strong> Fixed at 00:05:00 (5 minutes)</li>
                        <li><strong>Keepalive Timeout:</strong> Fixed at 00:10:00 (10 minutes)</li>
                        <li><strong>Scripts:</strong> Optional - can be added later if needed</li>
                    </ul>
                </div>

                <!-- Form and Help Section -->
                <?php if ($connected): ?>
                <div class="row">
                    <!-- Profile Form -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Profile Details</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" id="profileForm">
                                    <!-- Hidden field to detect AJAX submission -->
                                    <input type="hidden" name="ajax_submit" id="ajax_submit" value="0">
                                    
                                    <div class="row">
                                        <!-- Profile Name -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="profile_name" class="form-label">
                                                    <i class="fas fa-user me-1"></i>Profile Name *
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="profile_name" 
                                                       name="profile_name" 
                                                       value="<?php echo htmlspecialchars($profile_name ?? ''); ?>" 
                                                       placeholder="e.g., Premium,Juan,Staff"
                                                       pattern="[a-zA-Z0-9_\-]+"
                                                       title="Only letters, numbers, underscore, and dash allowed"
                                                       required>
                                                <div class="form-text">Only letters, numbers, underscore, and dash allowed</div>
                                            </div>
                                        </div>

                                        <!-- Address Pool -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="address_pool" class="form-label">
                                                    <i class="fas fa-network-wired me-1"></i>Address Pool *
                                                </label>
                                                <select class="form-select" id="address_pool" name="address_pool" required>
                                                    <option value="">Select an IP Pool</option>
                                                    <?php foreach ($pools as $pool): ?>
                                                        <option value="<?php echo htmlspecialchars($pool['name']); ?>"
                                                            <?php echo (isset($profile_address_pool) && $profile_address_pool === $pool['name']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($pool['name']); ?> 
                                                            (<?php echo htmlspecialchars($pool['ranges'] ?? 'No range specified'); ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text">
                                                    <?php echo count($pools); ?> pool(s) available. 
                                                    <?php if (count($pools) === 0): ?>
                                                        <span class="text-warning">No pools found - create IP pools in MikroTik first.</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Idle Timeout (Fixed) -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="idle_timeout" class="form-label">
                                                    <i class="fas fa-clock me-1"></i>Idle Timeout
                                                </label>
                                                <input type="text" 
                                                       class="form-control readonly-field" 
                                                       id="idle_timeout" 
                                                       value="00:05:00" 
                                                       readonly>
                                                <div class="form-text">Fixed at 5 minutes as per requirement</div>
                                            </div>
                                        </div>

                                        <!-- Keepalive Timeout (Fixed) -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="keepalive_timeout" class="form-label">
                                                    <i class="fas fa-heartbeat me-1"></i>Keepalive Timeout
                                                </label>
                                                <input type="text" 
                                                       class="form-control readonly-field" 
                                                       id="keepalive_timeout" 
                                                       value="00:10:00" 
                                                       readonly>
                                                <div class="form-text">Fixed at 10 minutes as per requirement</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Shared Users -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="shared_users" class="form-label">
                                                    <i class="fas fa-users me-1"></i>Shared Users *
                                                </label>
                                                <input type="number" 
                                                       class="form-control" 
                                                       id="shared_users" 
                                                       name="shared_users" 
                                                       value="<?php echo htmlspecialchars($shared_users ?? 1); ?>" 
                                                       min="1" 
                                                       max="100" 
                                                       required>
                                                <div class="form-text">Number of concurrent users allowed (1-100)</div>
                                            </div>
                                        </div>

                                        <!-- Rate Limit -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="rate_limit" class="form-label">
                                                    <i class="fas fa-tachometer-alt me-1"></i>Rate Limit
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="rate_limit" 
                                                       name="rate_limit" 
                                                       value="<?php echo htmlspecialchars($rate_limit ?? ''); ?>" 
                                                       placeholder="e.g., 1M/1M or 512k/512k"
                                                       pattern="^\d+[kmgKMG]?/\d+[kmgKMG]?$"
                                                       title="Format: upload/download like 1M/1M or 512k/512k">
                                                <div class="form-text">Optional. Format: upload/download (e.g., 1M/1M, 512k/512k)</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Scripts Option -->
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="1" id="include_scripts" name="include_scripts">
                                                    <label class="form-check-label" for="include_scripts">
                                                        <i class="fas fa-code me-1"></i>Include Login/Logout Scripts
                                                    </label>
                                                </div>
                                                <div class="form-text">
                                                    Check this to include login/logout scripts. Leave unchecked for basic profile creation.
                                                    <?php if (file_exists(__DIR__ . '/login_script.txt') && file_exists(__DIR__ . '/logout_script.txt')): ?>
                                                        <span class="text-success">✅ Scripts available</span>
                                                    <?php else: ?>
                                                        <span class="text-warning">⚠️ Scripts not found</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                            <i class="fas fa-undo me-1"></i>Reset Form
                                        </button>
                                        <div class="btn-group" role="group">
                                            <button type="submit" name="create_profile" class="btn btn-primary" 
                                                    onclick="console.log('Create Profile button clicked'); console.log('Button name:', this.name); console.log('Button type:', this.type);">
                                                <i class="fas fa-plus me-1"></i>Create Profile
                                            </button>
                                            <button type="button" class="btn btn-success" onclick="showScriptModal();">
                                                <i class="fas fa-code me-1"></i>Script
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Help Section -->
                    <div class="col-md-4">
                        <div class="help-card">
                            <h6><i class="fas fa-question-circle me-2"></i>Troubleshooting & Help</h6>
                            <div class="mb-4">
                                <h6>Common Issues:</h6>
                                <ul>
                                    <li>Profile name already exists</li>
                                    <li>Selected pool doesn't exist</li>
                                    <li>Invalid rate limit format</li>
                                    <li>MikroTik API connection timeout</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Solutions:</h6>
                                <ul>
                                    <li>Use unique profile names</li>
                                    <li>Verify pool exists in MikroTik</li>
                                    <li>Use format: "1M/1M"</li>
                                    <li>Check MikroTik API service</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Debug Steps:</h6>
                                <ol>
                                    <li>Check MikroTik connection</li>
                                    <li>Verify IP pools exist</li>
                                    <li>Test with simple profile first</li>
                                    <li>Check MikroTik logs</li>
                                </ol>
                            </div>
                            
                            <div>
                                <h6>Rate Limit Examples:</h6>
                                <ul>
                                    <li><code>1M/1M</code> - 1 Megabit up/down</li>
                                    <li><code>512k/512k</code> - 512 Kilobit up/down</li>
                                    <li><code>2M/1M</code> - 2M up, 1M down</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script Preview Modal -->
    <div class="modal fade" id="scriptModal" tabindex="-1" aria-labelledby="scriptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="scriptModalLabel"><i class="fas fa-code me-2"></i>Script Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <p>This is the script that will be added to the user profile.</p>
                    </div>
                    <div id="scriptContentContainer" class="border p-3 bg-light" style="max-height: 500px; overflow-y: auto;">
                        <div id="scriptContent"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Debug: Log when script is loaded
        console.log('Create User Profile script loaded');
        
        // Reset form function
        function resetForm() {
            if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                document.getElementById('profileForm').reset();
                
                // Remove validation classes
                const inputs = document.querySelectorAll('.form-control');
                inputs.forEach(input => {
                    input.classList.remove('is-valid', 'is-invalid');
                });
            }
        }
        
        // Form validation
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            console.log('=== FORM SUBMIT EVENT TRIGGERED ===');
            console.log('Event target:', e.target);
            console.log('Submit button clicked');
            
            // Check if we're in the dashboard (loaded via AJAX)
            const isInDashboard = Boolean(
                window.location.pathname.includes('index.php') || 
                document.getElementById('mainContent') ||
                (window.parent && window.parent !== window && window.parent.document.getElementById('mainContent'))
            );
            
            console.log('Is in dashboard:', isInDashboard);
            console.log('Current URL:', window.location.href);
            console.log('Form action:', this.action || 'default');
            
            // Log form data
            const formData = new FormData(this);
            console.log('Form fields:');
            for (let [key, value] of formData.entries()) {
                console.log(`  ${key}: ${value}`);
            }
            
            if (!validateForm()) {
                console.log('Form validation failed - preventing submission');
                e.preventDefault();
                return false;
            }
            
            console.log('Form validation passed');
            
            // If we're in the dashboard, handle via AJAX
            if (isInDashboard) {
                e.preventDefault();
                console.log('Handling form submission via AJAX');
                
                // Prevent double submission
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn.disabled) {
                    console.log('Form already being submitted, ignoring duplicate submission');
                    return false;
                }
                
                // Set AJAX flag
                document.getElementById('ajax_submit').value = '1';
                console.log('Set ajax_submit flag to 1');
                
                // Show loading state
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating Profile...';
                submitBtn.disabled = true;
                
                // Submit via AJAX
                const formData = new FormData(this);
                
                // Explicitly add the create_profile button since it might not be included in FormData
                formData.set('create_profile', '1');
                
                console.log('Submitting via AJAX to: lib/create_user_profile.php');
                console.log('Final FormData entries:');
                for (let [key, value] of formData.entries()) {
                    console.log(`  ${key}: ${value}`);
                }
                
                fetch('lib/create_user_profile.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    console.log('AJAX response received:', response);
                    return response.json();
                })
                .then(data => {
                    console.log('AJAX JSON data:', data);
                    
                    // Remove existing alerts
                    document.querySelectorAll('.alert').forEach(alert => {
                        if (alert.classList.contains('alert-success') || alert.classList.contains('alert-danger')) {
                            alert.remove();
                        }
                    });
                    
                    // Show message
                    const messageType = data.success ? 'success' : 'danger';
                    const messageHtml = `
                        <div class="alert alert-${messageType} alert-dismissible fade show" role="alert">
                            ${data.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    
                    // Insert message at the top of the form card
                    const cardBody = document.querySelector('.card-body');
                    cardBody.insertAdjacentHTML('afterbegin', messageHtml);
                    
                    // If success, clear form
                    if (data.success) {
                        this.reset();
                        console.log('Form cleared after success');
                    }
                    
                    // Restore button
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    
                    // Scroll to message
                    document.querySelector('.alert').scrollIntoView({ behavior: 'smooth', block: 'center' });
                })
                .catch(error => {
                    console.error('AJAX error:', error);
                    
                    // Show error message
                    const messageHtml = `
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            ❌ Error submitting form: ${error.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    
                    const cardBody = document.querySelector('.card-body');
                    cardBody.insertAdjacentHTML('afterbegin', messageHtml);
                    
                    // Restore button
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
                
                return false;
            } else {
                // Normal form submission for direct access
                console.log('Handling normal form submission');
                console.log('Allowing form to submit naturally');
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating Profile...';
                    submitBtn.disabled = true;
                }
                
                // Let the form submit normally
                return true;
            }
        });
        
        // Client-side form validation
        function validateForm() {
            console.log('Validating form');
            const profileName = document.getElementById('profile_name').value.trim();
            const addressPool = document.getElementById('address_pool').value;
            const sharedUsers = parseInt(document.getElementById('shared_users').value);
            const rateLimit = document.getElementById('rate_limit').value.trim();
            
            console.log('Form values:', {
                profileName: profileName,
                addressPool: addressPool,
                sharedUsers: sharedUsers,
                rateLimit: rateLimit
            });
            
            let errors = [];
            
            // Validate Profile Name
            if (!profileName) {
                errors.push('Profile name is required');
            } else if (!/^[a-zA-Z0-9_-]+$/.test(profileName)) {
                errors.push('Profile name can only contain letters, numbers, underscore, and dash');
            }
            
            // Validate Address Pool
            if (!addressPool) {
                errors.push('Address pool is required');
            }
            
            // Validate Shared Users
            if (isNaN(sharedUsers) || sharedUsers < 1 || sharedUsers > 100) {
                errors.push('Shared users must be a number between 1 and 100');
            }
            
            // Validate Rate Limit (if provided)
            if (rateLimit && !/^\d+[kmgKMG]?\/\d+[kmgKMG]?$/.test(rateLimit)) {
                errors.push('Rate limit must be in format like "1M/1M" or "512k/512k"');
            }
            
            console.log('Validation errors:', errors);
            
            if (errors.length > 0) {
                showValidationErrors(errors);
                return false;
            }
            
            return true;
        }
        
        function validateField(field, pattern, errorMessage) {
            const isValid = typeof pattern === 'function' ? pattern() : pattern.test(field.value);
            if (!isValid && field.value !== '') {
                field.classList.add('is-invalid');
                // Add error message if not already present
                if (!field.parentNode.querySelector('.invalid-feedback')) {
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'invalid-feedback';
                    errorDiv.textContent = errorMessage;
                    field.parentNode.appendChild(errorDiv);
                }
            } else {
                field.classList.remove('is-invalid');
                // Remove error message
                const errorDiv = field.parentNode.querySelector('.invalid-feedback');
                if (errorDiv) {
                    errorDiv.remove();
                }
            }
        }
        
        function showValidationErrors(errors) {
            console.log('Showing validation errors:', errors);
            // Remove any existing error messages
            const existingErrors = document.querySelector('.alert-danger');
            if (existingErrors) {
                existingErrors.remove();
            }
            
            const errorHtml = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Validation Error:</strong><br>
                    ${errors.map(error => `• ${error}`).join('<br>')}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Insert new error message at the top of the form
            const formCard = document.querySelector('.card-body');
            const form = document.getElementById('profileForm');
            
            // Check if elements exist before trying to insert
            if (formCard && form) {
                // Create element from HTML
                const errorElement = createElementFromHTML(errorHtml);
                // Insert at the beginning of the form card
                formCard.insertBefore(errorElement, formCard.firstChild);
            } else if (formCard) {
                // If form doesn't exist, just append to formCard
                formCard.insertAdjacentHTML('afterbegin', errorHtml);
            } else {
                // Fallback: show alert
                alert('Validation errors: ' + errors.join(', '));
            }
        }
        
        function createElementFromHTML(htmlString) {
            const div = document.createElement('div');
            div.innerHTML = htmlString.trim();
            return div.firstChild;
        }
        
        // Real-time field validation
        document.getElementById('profile_name').addEventListener('input', function(e) {
            validateField(e.target, /^[a-zA-Z0-9_-]+$/, 'Only letters, numbers, underscore, and dash allowed');
        });
        
        document.getElementById('shared_users').addEventListener('input', function(e) {
            const value = parseInt(e.target.value);
            const isValid = !isNaN(value) && value >= 1 && value <= 100;
            validateField(e.target, () => isValid, 'Shared users must be between 1 and 100');
        });
        
        document.getElementById('rate_limit').addEventListener('input', function(e) {
            const value = e.target.value.trim();
            const isValid = value === '' || /^\d+[kmgKMG]?\/\d+[kmgKMG]?$/.test(value);
            validateField(e.target, () => isValid, 'Format: upload/download like 1M/1M or 512k/512k');
        });
        
        // Initialize validation on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM content loaded - initializing form validation');
            
            // Check if we're in dashboard context
            const isInDashboard = Boolean(
                window.location.pathname.includes('index.php') || 
                document.getElementById('mainContent') ||
                (window.parent && window.parent !== window && window.parent.document.getElementById('mainContent'))
            );
            console.log('Page loaded in dashboard context:', isInDashboard);
        });
        
        // Also initialize when script loads (for AJAX loading)
        console.log('Script loaded - initializing form validation');
        // Add any initialization code here if needed
        // Fix for offcanvas backdrop issue
        function closeSidebar() {
            const sidebarEl = document.getElementById('sidebarMenu');
            if (sidebarEl && typeof bootstrap !== 'undefined') {
                let sidebarOffcanvas = bootstrap.Offcanvas.getInstance(sidebarEl);
                if (!sidebarOffcanvas) {
                    sidebarOffcanvas = new bootstrap.Offcanvas(sidebarEl);
                }
                sidebarOffcanvas.hide();
            }

            // Force cleanup of any leftover backdrop elements
            setTimeout(() => {
                document.querySelectorAll('.offcanvas-backdrop').forEach(backdrop => {
                    backdrop.remove();
                });
                // Also remove any leftover backdrop classes from body
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            }, 300); // Wait for Bootstrap's hide animation to complete

            // Option 2: remove focus/active from all sidebar buttons
            document.querySelectorAll('.sidebar .btn').forEach(btn => {
                btn.blur();                // remove focus outline
                btn.classList.remove('active'); // ensure active class is removed
            });
        }
        
        // Ensure backdrop is removed when page loads
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                document.querySelectorAll('.offcanvas-backdrop').forEach(backdrop => {
                    backdrop.remove();
                });
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            }, 100);
        });
        
        // Function to show script modal
        function showScriptModal() {
            // Use an absolute path from the web root
            const scriptPath = '/lib/scripts.php';
            
            // Load script content via AJAX
            fetch(scriptPath)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok: ' + response.status + ' ' + response.statusText);
                    }
                    return response.text();
                })
                .then(data => {
                    // Check if the response contains an error message
                    if (data.includes('No input file specified') || data.includes('404')) {
                        document.getElementById('scriptContent').textContent = 'Error: scripts.php file not found. Please check if the file exists in the lib directory.';
                    } else {
                        // Insert the HTML content directly
                        document.getElementById('scriptContent').innerHTML = data;
                    }
                    var scriptModal = new bootstrap.Modal(document.getElementById('scriptModal'));
                    scriptModal.show();
                })
                .catch(error => {
                    console.error('Error loading script:', error);
                    document.getElementById('scriptContent').textContent = 'Error loading script content: ' + error.message;
                    var scriptModal = new bootstrap.Modal(document.getElementById('scriptModal'));
                    scriptModal.show();
                });
        }
        
        // Function to copy script content to clipboard
        function copyScript(elementId) {
            const element = document.getElementById(elementId);
            if (!element) {
                alert('Script content not found');
                return;
            }
            
            const text = element.textContent;
            if (!text) {
                alert('No script content to copy');
                return;
            }
            
            // Try modern clipboard API first
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text)
                    .then(() => {
                        alert('Script copied to clipboard!');
                    })
                    .catch(err => {
                        console.error('Failed to copy script: ', err);
                        fallbackCopyTextToClipboard(text);
                    });
            } else {
                // Fallback for older browsers
                fallbackCopyTextToClipboard(text);
            }
        }
        
        // Fallback function for older browsers
        function fallbackCopyTextToClipboard(text) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            
            // Avoid scrolling to bottom
            textArea.style.top = "0";
            textArea.style.left = "0";
            textArea.style.position = "fixed";
            textArea.style.opacity = "0";
            
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    alert('Script copied to clipboard!');
                } else {
                    alert('Failed to copy script to clipboard');
                }
            } catch (err) {
                console.error('Fallback: Oops, unable to copy', err);
                alert('Failed to copy script to clipboard');
            }
            
            document.body.removeChild(textArea);
        }
        
        // Helper function to create elements from HTML
        function createElementFromHTML(htmlString) {
            const div = document.createElement('div');
            div.innerHTML = htmlString.trim();
            return div.firstChild;
        }
    </script>
</div>
</div>
</div>

</body>
</html>