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
require_once "config/config.php";

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

$username = $password = '';
$username_err = $password_err = '';

// Check for automatic logout message
$auto_logout_message = '';
if (isset($_GET['auto']) && $_GET['auto'] == '1') {
    $auto_logout_message = 'You have been automatically logged out due to inactivity.';
}

// AJAX username check
if(isset($_POST['check_username'])) {
    $username_ajax = trim($_POST['username']);
    echo user_exists($username_ajax) ? 'valid' : 'invalid';
    exit;
}

// Normal login process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['check_username'])) {
    if (empty(trim($_POST['username']))) {
        $username_err = 'Please enter username.';
    } else {
        $username = trim($_POST['username']);
    }

    if (empty(trim($_POST['password']))) {
        $password_err = 'Please enter your password.';
    } else {
        $password = trim($_POST['password']);
    }

    if (empty($username_err) && empty($password_err)) {
        if (user_exists($username)) {
            if (authenticate_user($username, $password)) {
                $_SESSION['loggedin'] = true;
                $_SESSION['id'] = 1; // Static ID since we're not using database
                $_SESSION['username'] = $username;
                
                // Log successful authentication
                error_log("User authenticated successfully: " . $username);
                echo 'success';
                exit;
            } else {
                error_log("Invalid password for user: " . $username);
                echo 'Invalid password';
                exit;
            }
        } else {
            error_log("Username does not exist: " . $username);
            echo 'Username does not exist';
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sign in - Sales Monitoring</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { 
    background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
    min-height: 100vh;
    font-family: 'Segoe UI', Roboto, Arial, sans-serif;
    margin: 0;
    padding: 0;
    color: #2d3748;
}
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
    #password-container {
        transition: transform 0.1s ease;
        position: relative;
    }
    #password:disabled {
        background-color: #e0e0e0;
        cursor: not-allowed;
    }
    #popup-message {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #ff4d4d;
        color: #fff;
        padding: 10px 15px;
        border-radius: 5px;
        display: none;
        z-index: 9999;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        font-weight: bold;
        font-size: 0.9rem;
    }
    .btn-primary {
        background-color: #00796b;
        border: none;
    }
    .btn-primary:hover {
        background-color: #004d40;
    }
    
    /* RADIUS/User Manager indicator */
    .auth-method {
        font-size: 0.8rem;
        color: #6c757d;
        text-align: center;
        margin-top: 10px;
    }
    
    /* Auto logout message */
    .auto-logout-message {
        background-color: #fff3cd;
        border-color: #ffeaa7;
        color: #856404;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 15px;
        border: 1px solid #ffeeba;
    }
</style>
</head>
<body>
<main class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-6 col-lg-4">
            <div class="card auth-card border-0">
                <div class="card-body text-center">
                    <img src="src/logo.png" class="auth-logo mb-3" style="width: 120px; height: auto;">
                    <h2 class="mb-0">Sales Monitoring</h2>
                    
                    <?php if (!empty($auto_logout_message)): ?>
                    <div class="auto-logout-message">
                        <?php echo htmlspecialchars($auto_logout_message); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (defined('RADIUS_SERVER') && !empty(RADIUS_SERVER)): ?>
                    <div class="auth-method">
                        <i class="fas fa-network-wired"></i> RADIUS Authentication Enabled
                    </div>
                    <?php endif; ?>
                    
                    <?php if (defined('USER_MANAGER_ENABLED') && USER_MANAGER_ENABLED): ?>
                    <div class="auth-method">
                        <i class="fas fa-users-cog"></i> User Manager Integration Active
                    </div>
                    <?php endif; ?>

                    <form id="loginForm" method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" name="username" id="username" class="form-control"
                                   value="<?php echo $username ?>" placeholder="Enter your username" autocomplete="username" required>
                        </div>
                        <div class="mb-4" id="password-container">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" class="form-control"
                                   value="<?php echo $password ?>" placeholder="Enter your password" autocomplete="current-password" disabled required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">Sign In</button>
                        </div>
                    </form>

                    <div id="popup-message"></div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// --- Same JS logic as previous version ---
// Invalid & valid messages
const invalidMessages = ["Opps!!","Sino Kaba!!","Kahit anong gawin mo hindi kana niya mahal","Wag Ipilit ang Hindi Para sayo!","Bobo! Kaba or Tanga lang!","Go Back to your mountain!"];
const validMessages = ["Uy! Boss {username}, bakit ngayon?","Miss kita, {username}!","Welcome back, {username}!","Good to see you again, {username}!","Finally, {username} is here!"];

// Popup functions
function showRandomPopup() {
    const popup = document.getElementById('popup-message');
    const msg = invalidMessages[Math.floor(Math.random() * invalidMessages.length)];
    popup.textContent = msg;
    popup.style.background = "#ff4d4d";
    popup.style.display = 'block';
    setTimeout(() => { popup.style.display = 'none'; }, 10000);
}
function showValidPopup(username) {
    const popup = document.getElementById('popup-message');
    let msg = validMessages[Math.floor(Math.random() * validMessages.length)];
    msg = msg.replace("{username}", username);
    popup.textContent = msg;
    popup.style.background = "#4CAF50";
    popup.style.display = 'block';
    setTimeout(() => { popup.style.display = 'none'; }, 5000);
}

// Move functions
function movePasswordRandom() {
    const container = document.getElementById('password-container');
    const maxX = 1000;
    const maxY = 180;
    const x = Math.floor(Math.random() * maxX) - maxX/2;
    const y = Math.floor(Math.random() * maxY) - maxY/2;
    container.style.transform = `translate(${x}px, ${y}px)`;
}
function resetPasswordPosition() {
    document.getElementById('password-container').style.transform = `translate(0px,0px)`;
}
function moveButtonRandom() {
    const btn = document.querySelector('#loginForm button[type="submit"]');
    const maxX = 1000;
    const maxY = 180;
    const x = Math.floor(Math.random() * maxX) - maxX/2;
    const y = Math.floor(Math.random() * maxY) - maxY/2;
    btn.style.transform = `translate(${x}px,${y}px)`;
    btn.style.transition = 'transform 0.1s ease';
}
function resetButtonPosition() {
    document.querySelector('#loginForm button[type="submit"]').style.transform = `translate(0px,0px)`;
}

$(document).ready(function() {
    let passwordWrong = false;

    function checkUsername() {
        let username = $('#username').val().trim();
        if(username === '') {
            $('#password').prop('disabled', true);
            movePasswordRandom();
            showRandomPopup();
            return;
        }
        $.post('login.php', {check_username:1, username:username}, function(data){
            if(data === 'valid') {
                $('#password').prop('disabled', false);
                resetPasswordPosition();
                resetButtonPosition();
                showValidPopup(username);
            } else {
                $('#password').prop('disabled', true);
                movePasswordRandom();
                showRandomPopup();
            }
        });
    }

    $('#username').on('blur', checkUsername);
    $('#username').on('keypress', function(e){
        if(e.which === 13) {
            e.preventDefault();
            checkUsername();
            if(!$('#password').prop('disabled')) $('#password').focus();
        }
    });

    $('#password-container, #password').on('mouseenter focus', function() {
        if($('#password').prop('disabled')) {
            movePasswordRandom();
            showRandomPopup();
            $('#password').blur();
        }
    });

    $('#loginForm button[type="submit"]').on('mouseenter focus', function() {
        if(passwordWrong) {
            moveButtonRandom();
            showRandomPopup();
            $(this).blur();
        }
    });

    $('#loginForm').on('submit', function(e){
        e.preventDefault();
        $.ajax({
            url: 'login.php',
            method: 'POST',
            data: $(this).serialize(),
            success: function(data){
                if(data.includes('Invalid password')) {
                    passwordWrong = true;
                    showRandomPopup();
                } else if(data.includes('Username does not exist')) {
                    movePasswordRandom();
                    showRandomPopup();
                } else if(data.includes('success')) {
                    passwordWrong = false;
                    resetPasswordPosition();
                    resetButtonPosition();
                    window.location = 'index.php';
                }
            }
        });
    });
});
</script>
</body>
</html>