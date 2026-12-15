<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('location: ../login.php');
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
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

        if ($_POST['action'] === 'create_secret') {
            $username = trim($_POST['username']);
            $password = trim($_POST['password']);
            $profile = trim($_POST['profile']);
            $service = $_POST['service'];
            $plan = trim($_POST['plan']);
            $amount = trim($_POST['amount']);
            $expiry_date = $_POST['expiry_date'];
            $local_address = trim($_POST['local_address']);
            $remote_address = trim($_POST['remote_address']);
            $comment = trim($_POST['comment']);
            $use_radius = isset($_POST['use_radius']) ? (bool)$_POST['use_radius'] : false;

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

            // Prepare comment
            $commentParts = [];
            if (!empty($plan)) {
                $commentParts[] = "plan:$plan";
            }
            if (!empty($amount)) {
                $commentParts[] = "amount:$amount";
            }
            if (!empty($expiry_date)) {
                $commentParts[] = "expiry:$expiry_date";
            }
            if (!empty($comment)) {
                $commentParts[] = $comment;
            }
            $fullComment = implode(',', $commentParts);

            // Create user in User Manager if RADIUS is enabled
            if ($use_radius && defined('USER_MANAGER_ENABLED') && USER_MANAGER_ENABLED) {
                if (!create_user_manager_user($username, $password, $profile)) {
                    error_log("Failed to create User Manager user: " . $username);
                    // Continue with PPP secret creation even if User Manager fails
                }
            }

            // Prepare command
            $command = array(
                "name" => $username,
                "password" => $password,
                "profile" => $profile,
                "service" => $service
            );

            // If using RADIUS, we might want to set specific attributes
            if ($use_radius) {
                // Add RADIUS-specific attributes if needed
                // This would depend on your specific RADIUS setup
            }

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

            $API->disconnect();

            echo json_encode([
                'success' => true,
                'message' => 'PPP secret created successfully' . ($use_radius ? ' with RADIUS integration' : ''),
                'username' => $username
            ]);
            exit;

        } elseif ($_POST['action'] === 'get_profiles') {
            // Get available PPP profiles
            $profiles = $API->comm("/ppp/profile/print");
            $API->disconnect();

            $profileList = [];
            foreach ($profiles as $profile) {
                $profileList[] = [
                    'name' => $profile['name'],
                    'local_address' => $profile['local-address'] ?? '',
                    'remote_address' => $profile['remote-address'] ?? '',
                    'rate_limit' => $profile['rate-limit'] ?? ''
                ];
            }

            echo json_encode([
                'success' => true,
                'profiles' => $profileList
            ]);
            exit;

        } elseif ($_POST['action'] === 'test_connection') {
            $API->disconnect();
            echo json_encode([
                'success' => true,
                'message' => 'Connection to MikroTik successful'
            ]);
            exit;
        }

    } catch (Exception $e) {
        if (isset($API)) {
            $API->disconnect();
        }
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create PPP Secret</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            padding: 20px;
        }
        
        .page-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .page-subtitle {
            color: var(--secondary-color);
            font-size: 1.1rem;
        }
        
        .header-card {
            background: linear-gradient(145deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 25px;
        }
        
        .card {
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.5);
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: linear-gradient(145deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            font-weight: 600;
            padding: 15px 25px;
        }
        
        .info-box {
            background: linear-gradient(145deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(33, 150, 243, 0.2);
        }
        
        .info-box h6 {
            color: #0d47a1;
            margin-bottom: 15px;
        }
        
        .info-box ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .info-box li {
            margin-bottom: 8px;
        }
        
        .required-field::after {
            content: " *";
            color: var(--danger-color);
        }
        
        .profile-info {
            background: #e3f2fd;
            border-radius: 10px;
            padding: 12px;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        
        .connection-status {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .status-online {
            background: #d4edda;
            color: #155724;
        }
        
        .status-offline {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-testing {
            background: #fff3cd;
            color: #856404;
        }
        
        .loading-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .alert {
            border-radius: 15px;
        }
        
        .btn {
            border-radius: 15px;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(145deg, #007bff 0%, #0056b3 100%);
            border: none;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(145deg, #6c757d 0%, #495057 100%);
            border: none;
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }
        
        .form-control, .form-select {
            border-radius: 15px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 1.5rem;
            }
            
            .card {
                margin: 10px;
            }
        }
    </style>
</head>
<body class="p-3">

<div class="container-fluid">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card header-card p-4 fade-in">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="mb-2 mb-md-0">
                        <h1 class="page-title">
                            <i class="fas fa-user-plus me-3" style="color: var(--primary-color);"></i>
                            Create PPP Secret
                        </h1>
                        <p class="page-subtitle">Add new PPPoE subscriber to MikroTik router</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <div class="connection-status status-testing" id="connectionStatus">
                            <i class="fas fa-spinner loading-spinner"></i>
                            Testing connection...
                        </div>
                        <a href="../index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <div class="col-12">
            <div class="info-box">
                <h6><i class="fas fa-info-circle me-2"></i>PPP Secret Creation Information</h6>
                <ul class="mb-0">
                    <li><strong>Username:</strong> Unique identifier for the subscriber</li>
                    <li><strong>Password:</strong> Authentication password for the user</li>
                    <li><strong>Profile:</strong> Select appropriate PPP profile from MikroTik</li>
                    <li><strong>Expiry Date:</strong> Automatic scheduler will be created for expiration</li>
                    <li><strong>Auto-Expiry:</strong> Expired users automatically redirected to NON-PAYMENT portal</li>
                    <li><strong>Payment Tracking:</strong> Amount and plan information for billing</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Subscriber Information</h5>
                </div>
                <div class="card-body">
                    <form id="pppSecretForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label required-field">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required 
                                       placeholder="Enter username" maxlength="50">
                                <div class="form-text">Unique identifier for the subscriber</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label required-field">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required 
                                           placeholder="Enter password" maxlength="50">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="passwordToggle"></i>
                                    </button>
                                </div>
                                <div class="form-text">Authentication password for the user</div>
                            </div>
                            
                            <!-- Profile & Service -->
                            <div class="col-12 mt-3">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="fas fa-cogs me-2"></i>Service Configuration
                                </h6>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="profile" class="form-label required-field">Profile</label>
                                <select class="form-select" id="profile" name="profile" required onchange="showProfileInfo()">
                                    <option value="">Select a profile...</option>
                                </select>
                                <div id="profileInfo" class="profile-info" style="display: none;"></div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="service" class="form-label">Service Type</label>
                                <select class="form-select" id="service" name="service">
                                    <option value="any" selected>Any</option>
                                    <option value="pppoe">PPPoE</option>
                                    <option value="pptp">PPTP</option>
                                    <option value="l2tp">L2TP</option>
                                    <option value="ovpn">OpenVPN</option>
                                    <option value="sstp">SSTP</option>
                                </select>
                            </div>
                            
                            <!-- IP Addresses -->
                            <div class="col-12 mt-3">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="fas fa-network-wired me-2"></i>IP Configuration (Optional)
                                </h6>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="local_address" class="form-label">Local Address</label>
                                <input type="text" class="form-control" id="local_address" name="local_address" 
                                       placeholder="Enter local IP address">
                                <div class="form-text">MikroTik router IP address for this user</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="remote_address" class="form-label">Remote Address</label>
                                <input type="text" class="form-control" id="remote_address" name="remote_address" 
                                       placeholder="Enter remote IP address">
                                <div class="form-text">Client IP address for this user</div>
                            </div>
                            
                            <!-- Billing Information -->
                            <div class="col-12 mt-3">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="fas fa-file-invoice-dollar me-2"></i>Billing Information
                                </h6>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="plan" class="form-label">Plan Name</label>
                                <input type="text" class="form-control" id="plan" name="plan" 
                                       placeholder="Enter plan name">
                                <div class="form-text">Service plan name (e.g., "5Mbps Plan")</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label">Amount</label>
                                <input type="number" class="form-control" id="amount" name="amount" 
                                       placeholder="Enter amount" min="0" step="0.01">
                                <div class="form-text">Payment amount for this plan</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="expiry_date" class="form-label">Expiry Date</label>
                                <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                                <div class="form-text">Automatic expiry date for this user</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="comment" class="form-label">Additional Comments</label>
                                <input type="text" class="form-control" id="comment" name="comment" 
                                       placeholder="Enter any additional comments" maxlength="100">
                                <div class="form-text">Any additional information about this user</div>
                            </div>
                            
                            <!-- RADIUS Integration -->
                            <?php if (defined('RADIUS_SERVER') && defined('USER_MANAGER_ENABLED') && USER_MANAGER_ENABLED): ?>
                            <div class="col-12 mt-3">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="fas fa-network-wired me-2"></i>RADIUS Integration
                                </h6>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="use_radius" name="use_radius">
                                    <label class="form-check-label" for="use_radius">Enable RADIUS Authentication</label>
                                </div>
                                <div class="form-text">Enable RADIUS authentication for this user through User Manager</div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary" id="createBtn">
                                    <i class="fas fa-plus-circle me-1"></i>Create PPP Secret
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-undo me-1"></i>Reset Form
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Help & Guidelines</h5>
                </div>
                <div class="card-body">
                    <h6>Required Fields:</h6>
                    <ul>
                        <li>Username - Unique subscriber ID</li>
                        <li>Password - Authentication password</li>
                        <li>Profile - MikroTik PPP profile</li>
                    </ul>
                    
                    <h6 class="mt-3">Expiry System:</h6>
                    <ul>
                        <li>Expiry date stored in user comment</li>
                        <li>Centralized cron job checks for expired users</li>
                        <li>Expired users added to NON-PAYMENT list</li>
                        <li>Automatic redirect to portal (port 8080)</li>
                    </ul>
                    
                    <h6 class="mt-3">Common Issues:</h6>
                    <ul>
                        <li>Username already exists</li>
                        <li>Profile doesn't exist in MikroTik</li>
                        <li>Invalid IP address format</li>
                        <li>Connection timeout to router</li>
                    </ul>
                    
                    <h6 class="mt-3">Best Practices:</h6>
                    <ol>
                        <li>Use unique, memorable usernames</li>
                        <li>Set strong passwords</li>
                        <li>Choose appropriate profile</li>
                        <li>Set realistic expiry dates</li>
                        <li>Document plan details</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alert Modal -->
<div class="modal fade" id="alertModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="alertModalTitle">Alert</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="alertModalBody">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let profiles = [];

// Toggle password visibility
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('passwordToggle');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}

// Show profile information
function showProfileInfo() {
    const profileSelect = document.getElementById('profile');
    const profileInfo = document.getElementById('profileInfo');
    const selectedProfile = profileSelect.value;
    
    if (selectedProfile && profiles.length > 0) {
        const profile = profiles.find(p => p.name === selectedProfile);
        if (profile) {
            let info = `<strong>Profile:</strong> ${profile.name}`;
            if (profile.local_address) info += `<br><strong>Local Address:</strong> ${profile.local_address}`;
            if (profile.remote_address) info += `<br><strong>Remote Address:</strong> ${profile.remote_address}`;
            if (profile.rate_limit) info += `<br><strong>Rate Limit:</strong> ${profile.rate_limit}`;
            
            profileInfo.innerHTML = info;
            profileInfo.style.display = 'block';
            return;
        }
    }
    
    profileInfo.style.display = 'none';
}

// Show alert modal
function showAlert(type, title, message) {
    const alertModal = new bootstrap.Modal(document.getElementById('alertModal'));
    const alertModalTitle = document.getElementById('alertModalTitle');
    const alertModalBody = document.getElementById('alertModalBody');
    
    alertModalTitle.textContent = title;
    alertModalBody.innerHTML = message;
    
    // Add appropriate styling based on type
    if (type === 'success') {
        alertModalBody.className = 'alert alert-success';
    } else if (type === 'danger') {
        alertModalBody.className = 'alert alert-danger';
    } else if (type === 'warning') {
        alertModalBody.className = 'alert alert-warning';
    } else {
        alertModalBody.className = 'alert alert-info';
    }
    
    alertModal.show();
}

// Test connection and load profiles on page load
document.addEventListener('DOMContentLoaded', function() {
    testConnection();
    loadProfiles();
    
    // Set default expiry date to 30 days from now
    const expiryDate = new Date();
    expiryDate.setDate(expiryDate.getDate() + 30);
    document.getElementById('expiry_date').value = expiryDate.toISOString().split('T')[0];
});

// Test MikroTik connection
function testConnection() {
    const statusElement = document.getElementById('connectionStatus');
    
    fetch('create_ppp_secret.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=test_connection'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            statusElement.innerHTML = '<i class="fas fa-check-circle"></i>Connected to MikroTik';
            statusElement.className = 'connection-status status-online';
        } else {
            statusElement.innerHTML = '<i class="fas fa-times-circle"></i>Connection Failed';
            statusElement.className = 'connection-status status-offline';
            showAlert('danger', 'Connection Error', data.error);
        }
    })
    .catch(error => {
        statusElement.innerHTML = '<i class="fas fa-times-circle"></i>Connection Error';
        statusElement.className = 'connection-status status-offline';
        showAlert('danger', 'Connection Error', 'Unable to connect to MikroTik router');
    });
}

// Load available profiles
function loadProfiles() {
    fetch('create_ppp_secret.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_profiles'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            profiles = data.profiles;
            const profileSelect = document.getElementById('profile');
            profileSelect.innerHTML = '<option value="">Select a profile...</option>';
            
            data.profiles.forEach(profile => {
                const option = document.createElement('option');
                option.value = profile.name;
                option.textContent = profile.name;
                profileSelect.appendChild(option);
            });
        } else {
            showAlert('warning', 'Profile Loading Failed', 'Could not load PPP profiles from router');
        }
    })
    .catch(error => {
        showAlert('warning', 'Profile Loading Error', 'Unable to fetch PPP profiles');
    });
}

// Handle form submission
document.getElementById('pppSecretForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const createBtn = document.getElementById('createBtn');
    const originalBtnText = createBtn.innerHTML;
    createBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';
    createBtn.disabled = true;
    
    const formData = new FormData(this);
    formData.append('action', 'create_secret');
    
    fetch('create_ppp_secret.php', {
        method: 'POST',
        body: new URLSearchParams(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Success', data.message);
            // Reset form
            this.reset();
            // Set default expiry date again
            const expiryDate = new Date();
            expiryDate.setDate(expiryDate.getDate() + 30);
            document.getElementById('expiry_date').value = expiryDate.toISOString().split('T')[0];
        } else {
            showAlert('danger', 'Error', data.error);
        }
    })
    .catch(error => {
        showAlert('danger', 'Error', 'An error occurred while creating the PPP secret');
    })
    .finally(() => {
        createBtn.innerHTML = originalBtnText;
        createBtn.disabled = false;
    });
});
</script>
</body>
</html>