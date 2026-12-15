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

require_once __DIR__ . '/../config/config.php';

$result = null;
$test_username = '';
$test_password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_username = trim($_POST['username']);
    $test_password = trim($_POST['password']);
    
    if (!empty($test_username) && !empty($test_password)) {
        // Test RADIUS authentication
        if (defined('RADIUS_SERVER') && !empty(RADIUS_SERVER)) {
            $result = authenticate_radius_user($test_username, $test_password);
        } else {
            $result = "RADIUS is not configured";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RADIUS Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a2a6c, #2a4d69, #4b86b4);
            min-height: 100vh;
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            padding: 20px;
        }
        
        .test-card {
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border: none;
            margin-bottom: 25px;
            background: rgba(255, 255, 255, 0.95);
        }
        
        .card-header {
            background: linear-gradient(145deg, #007bff, #0056b3);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            font-weight: 600;
            padding: 20px 25px;
        }
        
        .form-control {
            border-radius: 15px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        
        .btn {
            border-radius: 15px;
            font-weight: 600;
            padding: 10px 20px;
        }
        
        .btn-primary {
            background: linear-gradient(145deg, #007bff, #0056b3);
            border: none;
        }
        
        .result-box {
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .result-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .result-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .result-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="text-center mb-4">
                    <h1 class="text-white"><i class="fas fa-server me-3"></i>RADIUS Test</h1>
                    <p class="text-white-50">Test RADIUS authentication functionality</p>
                </div>
                
                <div class="card test-card">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="fas fa-vial me-2"></i>RADIUS Authentication Test</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label"><i class="fas fa-user me-1"></i>Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($test_username); ?>" 
                                       placeholder="Enter test username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label"><i class="fas fa-lock me-1"></i>Password</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       value="<?php echo htmlspecialchars($test_password); ?>" 
                                       placeholder="Enter test password" required>
                            </div>
                            
                            <div class="mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-bolt me-1"></i>Test Authentication
                                </button>
                                <a href="settings.php" class="btn btn-secondary">
                                    <i class="fas fa-cog me-1"></i>Configure RADIUS
                                </a>
                                <a href="../index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Back
                                </a>
                            </div>
                        </form>
                        
                        <?php if ($result !== null): ?>
                            <div class="result-box <?php echo is_bool($result) && $result ? 'result-success' : (is_string($result) ? 'result-info' : 'result-error'); ?>">
                                <h5><i class="fas <?php echo is_bool($result) && $result ? 'fa-check-circle text-success' : (is_string($result) ? 'fa-info-circle text-info' : 'fa-times-circle text-danger'); ?> me-2"></i>Test Result</h5>
                                <p>
                                    <?php 
                                    if (is_bool($result)) {
                                        echo $result ? "✅ Authentication successful for user: " . htmlspecialchars($test_username) : "❌ Authentication failed for user: " . htmlspecialchars($test_username);
                                    } else {
                                        echo "ℹ️ " . htmlspecialchars($result);
                                    }
                                    ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <h5><i class="fas fa-info-circle me-2"></i>RADIUS Configuration Status</h5>
                            <ul class="list-group">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    RADIUS Extension
                                    <span class="badge <?php echo extension_loaded('radius') ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo extension_loaded('radius') ? 'Available' : 'Not Available'; ?>
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    RADIUS Server
                                    <span class="badge <?php echo defined('RADIUS_SERVER') && !empty(RADIUS_SERVER) ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo defined('RADIUS_SERVER') && !empty(RADIUS_SERVER) ? htmlspecialchars(RADIUS_SERVER) : 'Not Configured'; ?>
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    RADIUS Port
                                    <span class="badge <?php echo defined('RADIUS_PORT') && !empty(RADIUS_PORT) ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo defined('RADIUS_PORT') && !empty(RADIUS_PORT) ? htmlspecialchars(RADIUS_PORT) : 'Not Configured'; ?>
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    RADIUS Secret
                                    <span class="badge <?php echo defined('RADIUS_SECRET') && !empty(RADIUS_SECRET) ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo defined('RADIUS_SECRET') && !empty(RADIUS_SECRET) ? 'Configured' : 'Not Configured'; ?>
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>