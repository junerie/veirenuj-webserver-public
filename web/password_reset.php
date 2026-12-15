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
    header('location: login.php');
    exit;
}

require_once 'config/config.php';

$new_password = $confirm_password = '';
$new_password_err = $confirm_password_err = $success_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_SESSION['username'] ?? '';

    if (empty($username)) {
        $new_password_err = 'Session expired. Please login again.';
    } else {
        // Validate new password
        if (empty(trim($_POST['new_password']))) {
            $new_password_err = 'Please enter the new password.';
        } elseif (strlen(trim($_POST['new_password'])) < 6) {
            $new_password_err = 'Password must have at least 6 characters.';
        } else {
            $new_password = trim($_POST['new_password']);
        }

        // Validate confirm password
        if (empty(trim($_POST['confirm_password']))) {
            $confirm_password_err = 'Please confirm the password.';
        } else {
            $confirm_password = trim($_POST['confirm_password']);
            if (empty($new_password_err) && ($new_password !== $confirm_password)) {
                $confirm_password_err = 'Password did not match.';
            }
        }

        // If no errors → update password
        if (empty($new_password_err) && empty($confirm_password_err)) {
            if (!user_exists($username)) {
                $new_password_err = 'User account not found.';
            } else {
                if (update_user_password($username, $new_password)) {
                    $success_msg = 'Password updated successfully! You will be logged out for security.';
                    // Force logout after 3 seconds
                    header('Refresh: 3; url=login.php');
                    session_destroy();
                } else {
                    $new_password_err = 'Failed to update password. Please check file permissions.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Change Password</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/x-icon" href="src/kint.ico">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
    min-height: 100vh;
    font-family: 'Segoe UI', Roboto, Arial, sans-serif;
    margin: 0;
    padding: 0;
    color: #2d3748;
}
.auth-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
.auth-card {
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    background: #ffffffcc;
    padding: 30px;
}
.auth-card h2 {
    font-weight: 700;
    color: #00796b;
}
.auth-card p {
    font-weight: 500;
    color: #004d40;
}
.btn-primary {
    background-color: #00796b;
    border: none;
}
.btn-primary:hover {
    background-color: #004d40;
}
.btn-outline-secondary {
    color: #00796b;
    border-color: #00796b;
}
.btn-outline-secondary:hover {
    background-color: #00796b;
    border-color: #00796b;
    color: #fff;
}
.gradient-text {
    background: linear-gradient(45deg,#00796b,#004d40);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
</style>
</head>
<body class="auth-container">
<main class="container-fluid">
<div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-md-6 col-lg-4">
        <div class="card auth-card p-4">
            <div class="text-center mb-4">
                <img src="src/logo.png" class="auth-logo mb-3" style="width: 120px; height: auto;">
                <h2 class="h3 mb-0 gradient-text">Change Password</h2>
                <p class="text-muted small mb-0">Update your account security</p>
            </div>

            <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <div><?php echo $success_msg; ?></div>
            </div>
            <?php endif; ?>

            <?php if (!empty($new_password_err) || !empty($confirm_password_err)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <div><?php echo !empty($new_password_err) ? $new_password_err : $confirm_password_err; ?></div>
            </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" <?php echo !empty($success_msg) ? 'style="display:none;"' : ''; ?>>
                <div class="mb-3">
                    <label for="new_password" class="form-label"><i class="fas fa-key me-1"></i>New Password</label>
                    <input type="password" name="new_password" id="new_password"
                           class="form-control <?php echo (!empty($new_password_err)) ? 'is-invalid' : ''; ?>"
                           value="<?php echo $new_password; ?>" placeholder="Enter new password" required>
                    <div class="form-text"><i class="fas fa-info-circle me-1"></i>Password must be at least 6 characters</div>
                    <?php if (!empty($new_password_err)): ?>
                    <div class="invalid-feedback"><?php echo $new_password_err; ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label"><i class="fas fa-lock me-1"></i>Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password"
                           class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>"
                           placeholder="Confirm new password" required>
                    <?php if (!empty($confirm_password_err)): ?>
                    <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i>Update Password</button>
                    <a class="btn btn-outline-secondary" href="index.php"><i class="fas fa-times me-2"></i>Cancel</a>
                </div>
            </form>

            <div class="text-center mt-4">
                <small class="text-muted"><i class="fas fa-shield-alt me-1"></i>Your password will be encrypted and secure</small>
            </div>
        </div>
    </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>