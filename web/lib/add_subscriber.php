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
    header('location: ../login.php');
    exit;
}

// Check if request is AJAX
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Initialize variables
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_secret'])) {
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

        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $profile = trim($_POST['profile']);
        $service = $_POST['service'] ?? 'ppp';
        $plan = trim($_POST['plan']);
        $amount = trim($_POST['amount']);
        $expiry_date = $_POST['expiry_date'];
        $local_address = trim($_POST['local_address']);
        $remote_address = trim($_POST['remote_address']);
        $comment = trim($_POST['comment']);

        // Validation
        if (empty($username)) {
            throw new Exception('Username is required');
        }
        if (empty($password)) {
            throw new Exception('Password is required');
        }
        if (empty($profile)) {
            throw new Exception('Profile is required');
        }

        // Check if username already exists
        $existing = $API->comm("/ppp/secret/print", array("?name" => $username));
        if (!empty($existing)) {
            throw new Exception('Username already exists');
        }

        // Build comment with expiry and payment info
        $commentParts = [];
        if (!empty($expiry_date)) {
            $commentParts[] = "expiry:" . $expiry_date;
        }
        if (!empty($amount)) {
            $commentParts[] = "amount:" . $amount;
        }
        if (!empty($plan)) {
            $commentParts[] = "plan:" . $plan;
        }
        if (!empty($comment)) {
            $commentParts[] = $comment;
        }
        $fullComment = implode(',', $commentParts);

        // Prepare command
        $command = array(
            "name" => $username,
            "password" => $password,
            "profile" => $profile,
            "service" => $service
        );

        if (!empty($local_address)) {
            $command["local-address"] = $local_address;
        }
        if (!empty($remote_address)) {
            $command["remote-address"] = $remote_address;
        }
        if (!empty($fullComment)) {
            $command["comment"] = $fullComment;
        }

        // Create PPP secret
        $result = $API->comm("/ppp/secret/add", $command);

        if ($result === false) {
            throw new Exception('Failed to create PPP secret');
        }

        // Create expiry scheduler if expiry date is set
        if (!empty($expiry_date)) {
            // Use the single system script to create user-specific scheduler
            $onEventScript = "/system script run ppp-expire-handler $username \"$comment\" " . $expiry_date . "_23:59:59";
            
            // Create the scheduler that calls the system script
            $schedulerName = "ppp-exp-" . $username;
            $schedulerCommand = array(
                "name" => $schedulerName,
                "start-date" => $expiry_date,
                "start-time" => "23:59:59",
                "interval" => "0",
                "comment" => "Auto-expiry for PPP user: " . $username,
                "on-event" => $onEventScript
            );
            
            // Remove existing scheduler if any
            $API->comm("/system/scheduler/remove", array("?name" => $schedulerName));
            
            // Create the scheduler
            $schedulerResult = $API->comm("/system/scheduler/add", $schedulerCommand);
            
            if ($schedulerResult === false) {
                throw new Exception('PPP secret created but failed to create expiry scheduler');
            }
        }

        // Ensure NON-PAYMENT firewall NAT rule exists
        $natRules = $API->comm("/ip/firewall/nat/print", array(
            "?chain" => "dstnat", 
            "?src-address-list" => "NON-PAYMENT"
        ));
        
        if (empty($natRules)) {
            // Create the NAT rule for expired users
            $natCommand = array(
                "chain" => "dstnat",
                "src-address-list" => "NON-PAYMENT",
                "protocol" => "tcp",
                "dst-port" => "80",
                "action" => "dst-nat",
                "to-addresses" => $_SERVER['SERVER_ADDR'], // Use current server IP
                "to-ports" => "8080",
                "comment" => "Redirect expired users to portal"
            );
            
            $natResult = $API->comm("/ip/firewall/nat/add", $natCommand);
            
            if ($natResult === false) {
                // Don't throw error for NAT rule failure, just log it
                error_log("Warning: Failed to create NAT rule for NON-PAYMENT redirect");
            }
        }
        
        // Also ensure we have a rule for the expired_users list (for version 7)
        $expiredNatRules = $API->comm("/ip/firewall/nat/print", array(
            "?chain" => "dstnat", 
            "?src-address-list" => "expired_users"
        ));
        
        if (empty($expiredNatRules)) {
            // Create the NAT rule for expired users (version 7)
            $expiredNatCommand = array(
                "chain" => "dstnat",
                "src-address-list" => "expired_users",
                "protocol" => "tcp",
                "dst-port" => "80",
                "action" => "redirect",
                "to-ports" => "8080",
                "comment" => "Redirect expired PPP users to portal (v7)"
            );
            
            $expiredNatResult = $API->comm("/ip/firewall/nat/add", $expiredNatCommand);
            
            if ($expiredNatResult === false) {
                // Don't throw error for NAT rule failure, just log it
                error_log("Warning: Failed to create NAT rule for expired_users redirect");
            }
        }
        $API->disconnect();
        $success_message = "PPP secret for '$username' has been created successfully!";
        if (!empty($expiry_date)) {
            $success_message .= " Expiry scheduler set for $expiry_date.";
        }

    } catch (Exception $e) {
        if (isset($API)) {
            $API->disconnect();
        }
        $error_message = $e->getMessage();
    }
}

// Get profiles for dropdown
$profiles = [];
try {
    require_once __DIR__ . '/../api/routeros_api.class.php';
    require_once __DIR__ . '/../config/config.php';

    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 5;

    if ($API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
        $profileData = $API->comm("/ppp/profile/print");
        foreach ($profileData as $profile) {
            $profiles[] = $profile['name'];
        }
        $API->disconnect();
    }
} catch (Exception $e) {
    // Silently fail for profile loading
}

// Set default expiry date to 30 days from now
$default_expiry = date('Y-m-d', strtotime('+30 days'));

// If this is an AJAX request, we only need to return the content, not the full HTML structure
if ($is_ajax) {
    // Include only the content part for AJAX loading
    ?>
    <div class="container-fluid mt-4">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <!-- Header -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>Create PPP Secret - PPPoE Subscriber
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 text-muted">Add new PPPoE subscriber to MikroTik router</p>
                            </div>
                            <div>
                                <button class="btn btn-outline-secondary" onclick="loadContent('lib/payment_reminders.php', this)">
                                    <i class="fas fa-arrow-left me-2"></i>Back to List
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
        
                <!-- Messages -->
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success:</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Information Box -->
                <div class="info-box">
                    <h6><i class="fas fa-info-circle me-2"></i>PPP Secret Creation Information</h6>
                    <ul class="mb-0">
                        <li><strong>Profile:</strong> Select appropriate PPP profile from MikroTik</li>
                        <li><strong>Expiry Date:</strong> Stored in user comment for centralized expiration checking</li>
                        <li><strong>Auto-Expiry:</strong> Expired users automatically redirected to NON-PAYMENT portal</li>
                        <li><strong>Payment Tracking:</strong> Amount and plan information for billing</li>
                    </ul>
                </div>

                <!-- Form and Help Section -->
                <div class="row">
                    <!-- PPP Secret Form -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-form me-2"></i>PPP Secret Configuration</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="pppForm">
                                    <div class="row">
                                        <!-- Basic Information -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="username" class="form-label">
                                                    <i class="fas fa-user me-1"></i>Username *
                                                </label>
                                                <input type="text" class="form-control" id="username" name="username" required 
                                                       placeholder="Enter username" maxlength="50" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                                <div class="form-text">Unique identifier for the subscriber</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password" class="form-label">
                                                    <i class="fas fa-lock me-1"></i>Password *
                                                </label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control" id="password" name="password" required 
                                                           placeholder="Enter password" maxlength="50" value="<?php echo htmlspecialchars($_POST['password'] ?? ''); ?>">
                                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                        <i class="fas fa-eye" id="passwordToggle"></i>
                                                    </button>
                                                </div>
                                                <div class="form-text">Authentication password for the user</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Profile & Service -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="profile" class="form-label">
                                                    <i class="fas fa-id-card me-1"></i>Profile *
                                                </label>
                                                <select class="form-select" id="profile" name="profile" required>
                                                    <option value="">Select a profile...</option>
                                                    <?php foreach ($profiles as $profile): ?>
                                                        <option value="<?php echo htmlspecialchars($profile); ?>" 
                                                                <?php echo (($_POST['profile'] ?? '') === $profile) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($profile); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text">Select PPP profile from router</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="service" class="form-label">
                                                    <i class="fas fa-cogs me-1"></i>Service Type
                                                </label>
                                                <select class="form-select" id="service" name="service">
                                                    <option value="ppp" <?php echo (($_POST['service'] ?? 'ppp') === 'ppp') ? 'selected' : ''; ?>>PPP (Default)</option>
                                                    <option value="async" <?php echo (($_POST['service'] ?? '') === 'async') ? 'selected' : ''; ?>>Async</option>
                                                    <option value="sync" <?php echo (($_POST['service'] ?? '') === 'sync') ? 'selected' : ''; ?>>Sync</option>
                                                    <option value="isdn" <?php echo (($_POST['service'] ?? '') === 'isdn') ? 'selected' : ''; ?>>ISDN</option>
                                                </select>
                                                <div class="form-text">Type of PPP service</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Subscription Details -->
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="plan" class="form-label">
                                                    <i class="fas fa-tags me-1"></i>Plan Name
                                                </label>
                                                <input type="text" class="form-control" id="plan" name="plan" 
                                                       placeholder="e.g., Basic Plan" maxlength="50" value="<?php echo htmlspecialchars($_POST['plan'] ?? ''); ?>">
                                                <div class="form-text">Subscription plan name</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="amount" class="form-label">
                                                    <i class="fas fa-peso-sign me-1"></i>Amount (₱)
                                                </label>
                                                <input type="number" class="form-control" id="amount" name="amount" 
                                                       placeholder="0.00" min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>">
                                                <div class="form-text">Monthly subscription fee</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="expiry_date" class="form-label">
                                                    <i class="fas fa-calendar me-1"></i>Expiry Date
                                                </label>
                                                <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                                                       value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? $default_expiry); ?>">
                                                <div class="form-text">When subscription expires</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Advanced Settings -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="local_address" class="form-label">
                                                    <i class="fas fa-server me-1"></i>Local Address
                                                </label>
                                                <input type="text" class="form-control" id="local_address" name="local_address" 
                                                       placeholder="e.g., 192.168.1.1" value="<?php echo htmlspecialchars($_POST['local_address'] ?? ''); ?>">
                                                <div class="form-text">Server IP address (optional)</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="remote_address" class="form-label">
                                                    <i class="fas fa-desktop me-1"></i>Remote Address
                                                </label>
                                                <input type="text" class="form-control" id="remote_address" name="remote_address" 
                                                       placeholder="e.g., 192.168.1.100" value="<?php echo htmlspecialchars($_POST['remote_address'] ?? ''); ?>">
                                                <div class="form-text">Client IP address (optional)</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="comment" class="form-label">
                                                    <i class="fas fa-comment me-1"></i>Additional Comments
                                                </label>
                                                <textarea class="form-control" id="comment" name="comment" rows="2" 
                                                          placeholder="Enter any additional notes..." maxlength="200"><?php echo htmlspecialchars($_POST['comment'] ?? ''); ?></textarea>
                                                <div class="form-text">Optional notes about this subscriber</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                            <i class="fas fa-undo me-1"></i>Reset Form
                                        </button>
                                        <button type="submit" name="create_secret" class="btn btn-success">
                                            <i class="fas fa-plus me-1"></i>Create PPP Secret
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Help Section -->
                    <div class="col-md-4">
                        <div class="help-card">
                            <h6><i class="fas fa-question-circle me-2"></i>PPP Secret Help & Guidelines</h6>
                            <div class="mb-4">
                                <h6>Required Fields:</h6>
                                <ul>
                                    <li>Username - Unique subscriber ID</li>
                                    <li>Password - Authentication password</li>
                                    <li>Profile - MikroTik PPP profile</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Expiry System:</h6>
                                <ul>
                                    <li>Auto-scheduler created for expiry date</li>
                                    <li>Expired users added to NON-PAYMENT list</li>
                                    <li>Automatic redirect to portal (port 8080)</li>
                                    <li>Session termination on expiry</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Common Issues:</h6>
                                <ul>
                                    <li>Username already exists</li>
                                    <li>Profile doesn't exist in MikroTik</li>
                                    <li>Invalid IP address format</li>
                                    <li>Connection timeout to router</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Best Practices:</h6>
                                <ol>
                                    <li>Use unique, memorable usernames</li>
                                    <li>Set strong passwords</li>
                                    <li>Choose appropriate profile</li>
                                    <li>Set realistic expiry dates</li>
                                    <li>Document plan details</li>
                                </ol>
                            </div>
                            
                            <div class="mb-4">
                                <h6>IP Address Examples:</h6>
                                <ul>
                                    <li><code>192.168.1.1</code> - Local address</li>
                                    <li><code>10.0.0.1</code> - Router gateway</li>
                                    <li><code>172.16.1.100</code> - Client IP</li>
                                </ul>
                            </div>
                            
                            <div>
                                <h6>Service Types:</h6>
                                <ul>
                                    <li><code>PPP</code> - Standard PPPoE (most common)</li>
                                    <li><code>Async</code> - Asynchronous connection</li>
                                    <li><code>Sync</code> - Synchronous connection</li>
                                    <li><code>ISDN</code> - ISDN connection</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
    </div>

    <script>
        // Make sure we have access to the profiles data
        <?php if (!empty($profiles)): ?>
        const profiles = <?php echo json_encode($profiles); ?>;
        <?php endif; ?>
        
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('passwordToggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
        
        function resetForm() {
            if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                document.querySelector('form').reset();
            }
        }
        
        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        
        // Initialize any Bootstrap components that might need it
        document.addEventListener('DOMContentLoaded', function() {
            // Make sure Bootstrap components are properly initialized
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
    <?php
    exit;
}

// For direct access (non-AJAX), show the full page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create PPP Secret - JuanFi Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, rgb(16, 16, 17), rgb(57, 59, 63));
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            color: #2d3748;
        }
        .container { max-width: 1400px; }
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
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }
        .card-header.bg-primary {
        border-radius: 20px 20px 0 0 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
         } 
        .form-control, .form-select, .form-control:focus, .form-select:focus {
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
        .btn-outline-secondary {
            border: 2px solid #6c757d;
            color: #6c757d;
            background: transparent;
        }
        .btn-outline-secondary:hover {
            background: #6c757d;
            color: white;
            transform: translateY(-2px);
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
        .form-text {
            font-size: 0.875rem;
            color: #6c757d;
        }
        .required::after {
            content: ' *';
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <!-- Header -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>Create PPP Secret - PPPoE Subscriber
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 text-muted">Add new PPPoE subscriber to MikroTik router</p>
                            </div>
                            <div>
                                <a href="#" onclick="closeAndReturn()" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to List
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
        
                <!-- Messages -->
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success:</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Information Box -->
                <div class="info-box">
                    <h6><i class="fas fa-info-circle me-2"></i>PPP Secret Creation Information</h6>
                    <ul class="mb-0">
                        <li><strong>Profile:</strong> Select appropriate PPP profile from MikroTik</li>
                        <li><strong>Expiry Date:</strong> Stored in user comment for centralized expiration checking</li>
                        <li><strong>Auto-Expiry:</strong> Expired users automatically redirected to NON-PAYMENT portal</li>
                        <li><strong>Payment Tracking:</strong> Amount and plan information for billing</li>
                    </ul>
                </div>

                <!-- Form and Help Section -->
                <div class="row">
                    <!-- PPP Secret Form -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-form me-2"></i>PPP Secret Configuration</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="pppForm">
                                    <div class="row">
                                        <!-- Basic Information -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="username" class="form-label">
                                                    <i class="fas fa-user me-1"></i>Username *
                                                </label>
                                                <input type="text" class="form-control" id="username" name="username" required 
                                                       placeholder="Enter username" maxlength="50" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                                <div class="form-text">Unique identifier for the subscriber</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password" class="form-label">
                                                    <i class="fas fa-lock me-1"></i>Password *
                                                </label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control" id="password" name="password" required 
                                                           placeholder="Enter password" maxlength="50" value="<?php echo htmlspecialchars($_POST['password'] ?? ''); ?>">
                                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                        <i class="fas fa-eye" id="passwordToggle"></i>
                                                    </button>
                                                </div>
                                                <div class="form-text">Authentication password for the user</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Profile & Service -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="profile" class="form-label">
                                                    <i class="fas fa-id-card me-1"></i>Profile *
                                                </label>
                                                <select class="form-select" id="profile" name="profile" required>
                                                    <option value="">Select a profile...</option>
                                                    <?php foreach ($profiles as $profile): ?>
                                                        <option value="<?php echo htmlspecialchars($profile); ?>" 
                                                                <?php echo (($_POST['profile'] ?? '') === $profile) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($profile); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text">Select PPP profile from router</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="service" class="form-label">
                                                    <i class="fas fa-cogs me-1"></i>Service Type
                                                </label>
                                                <select class="form-select" id="service" name="service">
                                                    <option value="ppp" <?php echo (($_POST['service'] ?? 'ppp') === 'ppp') ? 'selected' : ''; ?>>PPP (Default)</option>
                                                    <option value="async" <?php echo (($_POST['service'] ?? '') === 'async') ? 'selected' : ''; ?>>Async</option>
                                                    <option value="sync" <?php echo (($_POST['service'] ?? '') === 'sync') ? 'selected' : ''; ?>>Sync</option>
                                                    <option value="isdn" <?php echo (($_POST['service'] ?? '') === 'isdn') ? 'selected' : ''; ?>>ISDN</option>
                                                </select>
                                                <div class="form-text">Type of PPP service</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Subscription Details -->
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="plan" class="form-label">
                                                    <i class="fas fa-tags me-1"></i>Plan Name
                                                </label>
                                                <input type="text" class="form-control" id="plan" name="plan" 
                                                       placeholder="e.g., Basic Plan" maxlength="50" value="<?php echo htmlspecialchars($_POST['plan'] ?? ''); ?>">
                                                <div class="form-text">Subscription plan name</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="amount" class="form-label">
                                                    <i class="fas fa-peso-sign me-1"></i>Amount (₱)
                                                </label>
                                                <input type="number" class="form-control" id="amount" name="amount" 
                                                       placeholder="0.00" min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>">
                                                <div class="form-text">Monthly subscription fee</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="expiry_date" class="form-label">
                                                    <i class="fas fa-calendar me-1"></i>Expiry Date
                                                </label>
                                                <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                                                       value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? $default_expiry); ?>">
                                                <div class="form-text">When subscription expires</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Advanced Settings -->
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="local_address" class="form-label">
                                                    <i class="fas fa-server me-1"></i>Local Address
                                                </label>
                                                <input type="text" class="form-control" id="local_address" name="local_address" 
                                                       placeholder="e.g., 192.168.1.1" value="<?php echo htmlspecialchars($_POST['local_address'] ?? ''); ?>">
                                                <div class="form-text">Server IP address (optional)</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="remote_address" class="form-label">
                                                    <i class="fas fa-desktop me-1"></i>Remote Address
                                                </label>
                                                <input type="text" class="form-control" id="remote_address" name="remote_address" 
                                                       placeholder="e.g., 192.168.1.100" value="<?php echo htmlspecialchars($_POST['remote_address'] ?? ''); ?>">
                                                <div class="form-text">Client IP address (optional)</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="comment" class="form-label">
                                                    <i class="fas fa-comment me-1"></i>Additional Comments
                                                </label>
                                                <textarea class="form-control" id="comment" name="comment" rows="2" 
                                                          placeholder="Enter any additional notes..." maxlength="200"><?php echo htmlspecialchars($_POST['comment'] ?? ''); ?></textarea>
                                                <div class="form-text">Optional notes about this subscriber</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                            <i class="fas fa-undo me-1"></i>Reset Form
                                        </button>
                                        <button type="submit" name="create_secret" class="btn btn-success">
                                            <i class="fas fa-plus me-1"></i>Create PPP Secret
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Help Section -->
                    <div class="col-md-4">
                        <div class="help-card">
                            <h6><i class="fas fa-question-circle me-2"></i>PPP Secret Help & Guidelines</h6>
                            <div class="mb-4">
                                <h6>Required Fields:</h6>
                                <ul>
                                    <li>Username - Unique subscriber ID</li>
                                    <li>Password - Authentication password</li>
                                    <li>Profile - MikroTik PPP profile</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Expiry System:</h6>
                                <ul>
                                    <li>Auto-scheduler created for expiry date</li>
                                    <li>Expired users added to NON-PAYMENT list</li>
                                    <li>Automatic redirect to portal (port 8080)</li>
                                    <li>Session termination on expiry</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Common Issues:</h6>
                                <ul>
                                    <li>Username already exists</li>
                                    <li>Profile doesn't exist in MikroTik</li>
                                    <li>Invalid IP address format</li>
                                    <li>Connection timeout to router</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Best Practices:</h6>
                                <ol>
                                    <li>Use unique, memorable usernames</li>
                                    <li>Set strong passwords</li>
                                    <li>Choose appropriate profile</li>
                                    <li>Set realistic expiry dates</li>
                                    <li>Document plan details</li>
                                </ol>
                            </div>
                            
                            <div class="mb-4">
                                <h6>IP Address Examples:</h6>
                                <ul>
                                    <li><code>192.168.1.1</code> - Local address</li>
                                    <li><code>10.0.0.1</code> - Router gateway</li>
                                    <li><code>172.16.1.100</code> - Client IP</li>
                                </ul>
                            </div>
                            
                            <div>
                                <h6>Service Types:</h6>
                                <ul>
                                    <li><code>PPP</code> - Standard PPPoE (most common)</li>
                                    <li><code>Async</code> - Asynchronous connection</li>
                                    <li><code>Sync</code> - Synchronous connection</li>
                                    <li><code>ISDN</code> - ISDN connection</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('passwordToggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
        
        function resetForm() {
            if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                document.querySelector('form').reset();
            }
        }
        
        function closeAndReturn() {
            // Check if we were opened from another page
            if (window.opener && !window.opener.closed) {
                // Close this window and return to the opener
                window.close();
            } else if (document.referrer.includes('index.php')) {
                // If came from dashboard, go back to dashboard with PPP section
                window.location.href = '../index.php';
            } else {
                // Fallback: go to payment reminders page
                window.location.href = 'payment_reminders.php';
            }
        }
        
        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>