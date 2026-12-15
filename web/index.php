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

// Server-side session timeout check
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 300)) {
    // Last request was more than 5 minutes ago
    session_unset();
    session_destroy();
    header('Location: login.php?auto=1');
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time(); // Update last activity time stamp

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin']!==true){
    header('location: login.php'); exit;
}

// Check MikroTik credentials before loading dashboard
require_once __DIR__ . '/lib/safe_config_loader.php';
$config = loadMikroTikConfig(__DIR__ . '/config/config.php');

// If no config or credentials are missing, redirect to settings
if (!$config || empty($config['MT_SERVER']) || empty($config['MT_USERNAME']) || empty($config['MT_PASSWORD']) || empty($config['MT_PORT'])) {
    // Redirect to settings with a message
    header('location: lib/settings.php?error=missing_credentials');
    exit;
}

// Test MikroTik connection
require_once __DIR__ . '/api/routeros_api.class.php';
function quickTestMikroTikConnection($server, $username, $password, $port) {
    try {
        $API = new RouterosAPI();
        $API->debug = false;
        $API->timeout = 2; // Quick test
        $API->attempts = 1;
        $connected = $API->connect($server, $username, $password, $port);
        if ($connected) {
            $API->disconnect();
        }
        return $connected;
    } catch (Exception $e) {
        return false;
    }
}

// Test current credentials
$connection_test = quickTestMikroTikConnection($config['MT_SERVER'], $config['MT_USERNAME'], $config['MT_PASSWORD'], $config['MT_PORT']);

// If connection fails, redirect to settings
if (!$connection_test) {
    header('location: lib/settings.php?error=connection_failed');
    exit;
}

error_reporting(0);
ini_set('display_errors',0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link rel="icon" href="/htdocs/favicon.png" type="image/png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
body {
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
    margin: 0;
    padding: 0;
}
/* ✅ Responsive Navbar with proper alignment */
.navbar {
    background: linear-gradient(145deg,rgb(50, 87, 119) 0%,rgb(6, 138, 145) 100%);
    min-height: 56px;
    box-sizing: border-box;
    padding: 0;
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 1030 !important;
    width: 100% !important;
}

/* Responsive navbar container */
.navbar .container-fluid {
    padding: 0.5rem 1rem;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: nowrap;
    min-height: 56px;
}

/* Left section - responsive flex layout */
.navbar-left {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-shrink: 0;
}

/* Right section - responsive datetime */
.navbar-right {
    display: flex;
    align-items: center;
    color: white;
    font-weight: 600;
    flex-shrink: 1;
    min-width: 0;
    font-size: 0.9rem;
}

/* Responsive hamburger button */
.navbar .btn {
    height: 38px;
    width: 38px;
    padding: 0;
    font-size: 16px;
    border: 1px solid rgba(255, 255, 255, 0.5);
    box-sizing: border-box;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0;
    border-radius: 6px;
}

/* Responsive navbar title */
.navbar-title {
    color: white;
    font-weight: bold;
    font-size: 1.25rem;
    margin: 0;
    padding: 0;
    line-height: 1.2;
    display: flex;
    align-items: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
    .navbar .container-fluid {
        padding: 0.5rem 0.75rem;
    }
    
    .navbar-left {
        gap: 0.5rem;
    }
    
    .navbar-title {
        font-size: 1.1rem;
    }
    
    .navbar-right {
        font-size: 0.8rem;
        display: none; /* Hide datetime on very small screens */
    }
}

@media (max-width: 576px) {
    .navbar-title {
        font-size: 1rem;
        max-width: 120px;
    }
    
    .navbar .btn {
        height: 36px;
        width: 36px;
        font-size: 14px;
    }
}

@media (min-width: 769px) {
    .navbar-right {
        display: flex !important;
    }
}

/* Ensure navbar doesn't interfere with content */
body {
    padding-top: 60px;
}

/* Prevent navbar content overflow */
.navbar * {
    box-sizing: border-box;
}
.sidebar .btn {
    border-width: 1.5px;
    text-align: left;
    margin-bottom: 5px;
    border-radius: 25px; /* Ensure consistent rounded buttons */
}

/* ✅ Remove Bootstrap active/focus background */
.sidebar .btn.active,
.sidebar .btn:focus,
.sidebar .btn:active,
.sidebar .btn.show {
  background-color: transparent !important;
  color: #fff !important;
  border-color: #fff !important;
  box-shadow: none !important;
}

/* Ensure all sidebar buttons have consistent styling */
.sidebar .btn,
#sidebarMenu .btn {
  border-radius: 25px !important; /* Fully rounded buttons */
  margin-bottom: 5px !important;
  border-width: 1.5px !important;
  text-align: left !important;
}

/* ✅ Highlight for current selected page */
.sidebar .btn.selected {
  background: linear-gradient(145deg, #4facfe 0%, #00f2fe 100%) !important;
  color: #fff !important;
  border-color: #fff !important;
}

/* Ensure consistent button styling across all pages */
.sidebar .btn-primary,
.sidebar .btn-secondary,
.sidebar .btn-success,
.sidebar .btn-warning,
.sidebar .btn-outline-primary {
  border-radius: 25px !important; /* Fully rounded buttons */
  margin-bottom: 5px !important;
}

.sidebar .submenu {
    padding-left: 15px;
}
.sidebar .submenu .btn {
    font-size: 0.9rem;
    border-radius: 25px !important; /* Fully rounded buttons */
}
.sidebar .btn:hover {
  background-color: linear-gradient(145deg, #4facfe 0%, #00f2fe 100%);
  color: #fff !important;
}
/* Additional responsive fixes */
.wrapper {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.content {
    flex: 1;
    padding: 0.75rem;
    box-sizing: border-box;
    padding-top: 0.5rem; /* Reduce top padding for closer spacing to navbar */
}

/* Responsive table containers */
.table-container {
    height: 60vh;
    overflow-y: auto;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    -webkit-overflow-scrolling: touch; /* Smooth scrolling on mobile */
}

/* Equal height for logs container */
.logs-container {
    height: 60vh;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
}

/* Responsive cards */
.card {
    margin-bottom: 10px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    background: #ffffffcc;
}

/* Mobile-friendly table */
@media (max-width: 768px) {
    .table-container {
        height: 50vh;
        font-size: 0.875rem;
    }
    
    .logs-container {
        height: 50vh;
    }
    
    .content {
        padding: 0.5rem;
    }
    
    .card {
        margin-bottom: 10px;
    }
    
    .table thead th {
        font-size: 0.8rem;
        padding: 0.5rem 0.25rem;
    }
    
    .table tbody td {
        font-size: 0.8rem;
        padding: 0.5rem 0.25rem;
    }
}

@media (max-width: 576px) {
    .table-container {
        height: 40vh;
        font-size: 0.75rem;
    }
    
    .logs-container {
        height: 40vh;
    }
    
    .table thead th,
    .table tbody td {
        font-size: 0.7rem;
        padding: 0.25rem;
    }
}

/* Fix offcanvas on mobile */
@media (max-width: 576px) {
    .offcanvas {
        width: 280px !important;
    }
}

/* 🔧 Force cleanup of any leftover backdrop elements */
.offcanvas-backdrop {
    transition: opacity 0.15s linear !important;
}
.offcanvas-backdrop:not(.show) {
    opacity: 0 !important;
    pointer-events: none !important;
}

/* Additional fix for persistent backdrop */
.offcanvas-backdrop {
    display: none !important;
}

.offcanvas-backdrop.show {
    display: block !important;
    opacity: 0.5 !important;
}

/* Modal styling improvements */
.modal {
    z-index: 1055 !important;
}

.modal-backdrop {
    z-index: 1050 !important;
}

/* Style for unknown/missing data in modal */
.unknown-data {
    color: #6c757d;
    font-style: italic;
    font-size: 0.9em;
}

/* Additional styles for add_subscriber.php when loaded via AJAX */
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
</style>
</head>
<body>

<!-- ✅ Responsive Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow">
  <div class="container-fluid">
    
    <!-- Left side: Hamburger + Dashboard -->
    <div class="navbar-left">
      <button class="btn btn-outline-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
        <i class="fas fa-bars"></i>
      </button>
      <span class="navbar-title">Dashboard</span>
    </div>

    <!-- Right side: Date & Time -->
    <div class="navbar-right d-none d-sm-flex" id="datetime"></div>
  </div>
</nav>

<div class="wrapper">
    <!-- ✅ Responsive Sidebar -->
    <div class="sidebar offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarMenu">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title"><i class="fas fa-wifi"></i> Menu</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column p-3">
        <button class="btn btn-outline-light" id="homeBtn"><i class="fas fa-home me-2"></i> Home</button>
        <button class="btn btn-outline-light" id="PPP"><i class="fas fa-network-wired me-2"></i> PPP</button>
        <button class="btn btn-outline-light w-100 d-flex justify-content-between align-items-center"
                data-bs-toggle="collapse" data-bs-target="#hotspotSubmenu" aria-expanded="false">
          <span><i class="fas fa-wifi me-2"></i> Hotspot</span>
          <i class="fas fa-caret-down"></i>
        </button>
        <div class="submenu collapse mt-1" id="hotspotSubmenu">
          <button class="btn btn-outline-light w-100" id="vendoBtn"><i class="fas fa-store me-2"></i> VENDO</button>
          <button class="btn btn-outline-light w-100" id="voucherBtn"><i class="fas fa-ticket-alt me-2"></i> VOUCHER</button>
          <button class="btn btn-outline-light w-100" id="createProfileBtn"><i class="fas fa-user-plus me-2"></i> CREATE PROFILE</button>
        </div>
        <button class="btn btn-outline-light" id="settingsBtn"><i class="fas fa-cog me-2"></i> SETTINGS</button>
        <button class="btn btn-outline-light" id="passwordResetBtn"><i class="fas fa-key me-2"></i> PASSWORD RESET</button>
        <button class="btn btn-outline-light" id="logoutBtn"><i class="fas fa-sign-out-alt me-2"></i> LOGOUT</button>
      </div>
    </div>

    <!-- ✅ Responsive Main Content -->
    <div class="content flex-grow-1 p-3" id="mainContent" style="margin-top: 5px;">
      <div class="text-center my-3">
        <i class="fas fa-spinner fa-spin fa-2x"></i> Loading Mikrotik Dashboard...
      </div>
    </div>
</div

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="userModalTitle">User Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-sm text-center">
          <thead>
            <tr>
              <th>IP</th><th>Profile</th><th>MAC</th><th>Session Time</th><th>Limit Uptime</th>
              <th>Amount</th><th>Extend-Time</th><th>Vendor</th><th>Download</th><th>Upload</th>
            </tr>
          </thead>
          <tbody id="modalUserBody"></tbody>
        </table>
        
        <!-- User Activity Section -->
        <div class="mt-4">
          <div class="d-flex justify-content-between align-items-center">
            <h6><i class="fas fa-globe-americas me-2"></i>User Website Activity</h6>
          </div>
          <div class="table-responsive">
            <table class="table table-striped table-bordered table-sm">
              <thead class="table-light">
                <tr>
                  <th>Time</th>
                  <th>Website</th>
                  <th>Destination IP</th>
                  <th>Protocol</th>
                </tr>
              </thead>
              <tbody id="userActivityBody">
                <tr>
                  <td colspan="4" class="text-center text-muted">
                    <i class="fas fa-spinner fa-spin me-2"></i>Loading activity data...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
// ✅ Live Date and Time
function updateDateTime() {
  const now = new Date();
  const options = { 
    weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  };
  document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();

// ✅ Reset sidebar button states (remove active/focus & selected)
function resetSidebarButtons() {
  $(".sidebar .btn").removeClass("active focus selected");
  $(".sidebar .btn").blur();
}

// ✅ Close sidebar and reset states
function closeSidebar() {
  const sidebarOffcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('sidebarMenu'));
  if (sidebarOffcanvas) sidebarOffcanvas.hide();
  
  // 🔧 Force cleanup of any leftover backdrop elements
  setTimeout(() => {
    document.querySelectorAll('.offcanvas-backdrop').forEach(backdrop => {
      backdrop.remove();
    });
    // Also remove any leftover backdrop classes from body
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
  }, 300); // Wait for Bootstrap's hide animation to complete
  
  resetSidebarButtons();
}

// ✅ Load Content Function
function loadContent(page, button){
    // 🔧 Close sidebar first, then load content
    closeSidebar();
    
    $("#mainContent").html('<div class="text-center my-5"><i class="fas fa-spinner fa-spin fa-2x"></i> Loading...</div>');
    
    // Add small delay to ensure sidebar is fully closed
    setTimeout(() => {
        $.ajax({
            url: page, method: "GET",
            success: function(data){
                $("#mainContent").html(data);
                resetSidebarButtons();
                if(button) $(button).addClass("selected");
                
                // Execute any JavaScript in the loaded content
                // This is needed for pages like create_user_profile.php that have embedded JavaScript
                $("#mainContent script").each(function(){
                    if (this.src) {
                        // External script - skip (already loaded by browser)
                        return;
                    }
                    // Inline script - execute it
                    eval($(this).text());
                });
                
                // Special handling for Chart.js dependent pages
                if (page === 'lib/table.php') {
                    // Initialize chart after a small delay to ensure DOM is ready
                    setTimeout(() => {
                        if (typeof initSalesChart === 'function') {
                            initSalesChart();
                        }
                    }, 100);
                }
                
                // Special handling for Chart.js dependent pages
                if (page === 'lib/table2.php') {
                    // Initialize chart after a small delay to ensure DOM is ready
                    setTimeout(() => {
                        if (typeof initSalesChart === 'function') {
                            initSalesChart();
                        }
                    }, 100);
                }
                
                // 🔧 Hide navigation buttons that appear in loaded content
                $('#mainContent').find('.d-flex.gap-2.mb-3').hide();
                
                // 🔧 Additional cleanup for offcanvas backdrop
                setTimeout(() => {
                    $('.offcanvas-backdrop').remove();
                    $('body').removeClass('modal-open');
                    $('body').css({'overflow': '', 'padding-right': ''});
                }, 100);
            },
            error: function(){
                $("#mainContent").html('<div class="alert alert-danger text-center">Error Loading Page</div>');
                resetSidebarButtons();
            }
        });
    }, 350); // Wait for sidebar close animation
}

// ✅ Load Mikrotik Dashboard
function loadMikrotikDashboard(button){
    const content=`
    <div id="topStats"></div>
    <p class="mt-2 text-white fw-semibold" id="dashboardInfo">
        Last update: <span id="lastUpdate"></span> | Total Active Users: <span id="totalActive"></span>
    </p>
    <div class="row mt-3">
        <div class="col-md-9">
            <div class="card h-100">
                <div class="card-header bg-light p-2"><b>Active Users</b></div>
                <div class="card-body p-0">
                    <div class="table-container">
                        <table class="table table-striped table-bordered table-sm align-middle text-center mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th><th>IP</th><th>MAC</th><th>Session Time</th>
                                    <th>Download</th><th>Upload</th>
                                </tr>
                            </thead>
                            <tbody id="userTable"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-header bg-light p-2"><b>Logs</b></div>
                <div class="card-body p-2">
                    <div class="logs-container">
                        <ul class="list-group list-group-flush" id="logList"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>`;
    $("#mainContent").html(content);
    
    // Load topstats with error handling
    $.ajax({
        url: "lib/topstats.php",
        method: "GET",
        success: function(data) {
            $("#topStats").html(data);
        },
        error: function() {
            $("#topStats").html('<div class="alert alert-warning text-center"><i class="fas fa-exclamation-triangle"></i> Cannot load MikroTik statistics. Please check your connection settings.</div>');
        }
    });
    
    resetSidebarButtons();
    if(button) $(button).addClass("selected");

    function formatBytes(bytes){
        if(bytes<1024) return bytes+" B";
        let kb=bytes/1024;if(kb<1024) return kb.toFixed(2)+" KB";
        let mb=kb/1024;if(mb<1024) return mb.toFixed(2)+" MB";
        return (mb/1024).toFixed(2)+" GB";
    }

    // Variables for automatic logout tracking
    let lastActiveUserCount = 0;
    let noActiveUsersStartTime = null;
    let dashboardFetchInterval = null;
    const logoutDelay = 300000; // 5 minutes in milliseconds
    const normalRefreshInterval = 15000; // 15 seconds
    const idleRefreshInterval = 60000; // 1 minute when no users

    let lastActivityTime = Date.now();
    let activityCheckInterval = null;

    // Function to check for general user inactivity
    function checkUserInactivity() {
        const currentTime = Date.now();
        const inactivityPeriod = currentTime - lastActivityTime;
        
        // If user has been inactive for 5 minutes, log them out
        if (inactivityPeriod >= logoutDelay) {
            console.log("User inactive for 5 minutes. Logging out automatically.");
            window.location.href = "logout.php?auto=1";
        }
    }

    // Function to reset activity timer
    function resetActivityTimer() {
        lastActivityTime = Date.now();
    }

    // Add event listeners for user activity
    document.addEventListener('mousemove', resetActivityTimer);
    document.addEventListener('keypress', resetActivityTimer);
    document.addEventListener('click', resetActivityTimer);
    document.addEventListener('scroll', resetActivityTimer);

    // Add Page Visibility API to detect when tab is hidden
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Tab is hidden, start checking for inactivity
            if (!activityCheckInterval) {
                activityCheckInterval = setInterval(checkUserInactivity, 10000); // Check every 10 seconds
            }
        } else {
            // Tab is visible, reset activity timer
            resetActivityTimer();
            // Clear inactivity check interval
            if (activityCheckInterval) {
                clearInterval(activityCheckInterval);
                activityCheckInterval = null;
            }
        }
    });

    // Function to check for general user inactivity
    function checkUserInactivity() {
        const currentTime = Date.now();
        const inactivityPeriod = currentTime - lastActivityTime;
        
        // If user has been inactive for 5 minutes, log them out
        if (inactivityPeriod >= logoutDelay) {
            console.log("User inactive for 5 minutes. Logging out automatically.");
            window.location.href = "logout.php?auto=1";
        }
    }

    // Function to reset activity timer
    function resetActivityTimer() {
        lastActivityTime = Date.now();
    }

    // Add event listeners for user activity
    document.addEventListener('mousemove', resetActivityTimer);
    document.addEventListener('keypress', resetActivityTimer);
    document.addEventListener('click', resetActivityTimer);
    document.addEventListener('scroll', resetActivityTimer);

    // Add Page Visibility API to detect when tab is hidden
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Tab is hidden, start checking for inactivity
            if (!activityCheckInterval) {
                activityCheckInterval = setInterval(checkUserInactivity, 10000); // Check every 10 seconds
            }
        } else {
            // Tab is visible, reset activity timer
            resetActivityTimer();
            // Clear inactivity check interval
            if (activityCheckInterval) {
                clearInterval(activityCheckInterval);
                activityCheckInterval = null;
            }
        }
    });

    // Function to fetch dashboard data
    function fetchDashboard(){
        $.ajax({
            url: "lib/dashboard_data.php",
            method: "GET",
            dataType: "json",
            success: function(data){
                if(data.error) {
                    $("#lastUpdate").text('Connection Error');
                    $("#totalActive").text('0');
                    $("#userTable").html('<tr><td colspan="6" class="text-center text-danger">MikroTik Connection Error: ' + data.error + '</td></tr>');
                    $("#logList").html('<li class="list-group-item small text-danger text-center">Cannot connect to MikroTik. Please check settings.</li>');
                    return;
                }
                $("#lastUpdate").text(data.lastUpdate);
                $("#totalActive").text(data.totalActive);

                // Check for automatic logout conditions
                const currentActiveUsers = parseInt(data.totalActive) || 0;
                
                // If there are active users, reset the timer and use normal refresh
                if (currentActiveUsers > 0) {
                    lastActiveUserCount = currentActiveUsers;
                    noActiveUsersStartTime = null;
                    
                    // Clear existing interval and set normal refresh
                    if (dashboardFetchInterval) {
                        clearInterval(dashboardFetchInterval);
                    }
                    dashboardFetchInterval = setInterval(fetchDashboard, normalRefreshInterval);
                } 
                // If there are no active users and we haven't started the timer yet
                else if (currentActiveUsers === 0 && noActiveUsersStartTime === null) {
                    noActiveUsersStartTime = Date.now();
                    console.log("No active users detected. Starting idle mode.");
                    
                    // Clear existing interval and set slower refresh
                    if (dashboardFetchInterval) {
                        clearInterval(dashboardFetchInterval);
                    }
                    dashboardFetchInterval = setInterval(fetchDashboard, idleRefreshInterval);
                }
                // If there are no active users and timer is running, check if it's time to logout
                else if (currentActiveUsers === 0 && noActiveUsersStartTime !== null) {
                    const timeElapsed = Date.now() - noActiveUsersStartTime;
                    if (timeElapsed >= logoutDelay) {
                        console.log("No active users for 5 minutes. Logging out automatically.");
                        // Perform automatic logout
                        window.location.href = "logout.php?auto=1";
                        return; // Exit function to prevent further processing
                    }
                }

            let tbody='';
            data.activeUsers.forEach((u,i)=>{
                tbody+=`<tr class="userRow" data-index="${i}" style="cursor:pointer;">
                    <td>${u.name}</td><td>${u.ip}</td><td>${u.mac}</td>
                    <td>${u.session_time}</td>
                    <td>${formatBytes(u.rx)}</td><td>${formatBytes(u.tx)}</td>
                </tr>`;
            });
            $("#userTable").html(tbody);

            $(".userRow").off('click').on('click',function(){
                const idx=$(this).data('index');
                const user=data.activeUsers[idx];
                $("#userModalTitle").text(user.name+" Details");
                
                // Get profile and vendor info with better fallbacks
                let profileDisplay = 'Unknown';
                if (user.profile && user.profile.trim() !== '' && user.profile !== 'Unknown') {
                    profileDisplay = user.profile; // Show the actual MikroTik user profile
                } else if (user.profile_name && user.profile_name.trim() !== '' && user.profile_name !== 'Unknown') {
                    profileDisplay = user.profile_name;
                }
                
                // Handle vendor display based on comment type
                let vendorDisplay = 'Unknown';
                if (user.comment_type === 'voucher') {
                    vendorDisplay = user.vendo_name || 'Voucher System';
                } else if (user.comment_type === 'vendo') {
                    vendorDisplay = user.vendo_name && user.vendo_name !== 'Unknown' ? user.vendo_name : 'Unknown';
                } else {
                    vendorDisplay = user.vendo_name && user.vendo_name !== 'Unknown' ? user.vendo_name : 'Unknown';
                }
                
                let amountDisplay = user.amount && user.amount !== 'Unknown' ? user.amount : 'Unknown';
                let extendDisplay = user.extend_time && user.extend_time !== 'Unknown' ? user.extend_time : 'Unknown';
                let sessionDisplay = user.session_time && user.session_time !== 'Unknown' ? user.session_time : 'Unknown';
                let limitDisplay = user.limit_uptime && user.limit_uptime !== 'Unknown' ? user.limit_uptime : 'No Limit';
                
                $("#modalUserBody").html(`<tr>
                    <td>${user.ip}</td>
                    <td class="${profileDisplay === 'Unknown' ? 'unknown-data' : ''}">${profileDisplay}</td>
                    <td>${user.mac}</td>
                    <td class="${sessionDisplay === 'Unknown' ? 'unknown-data' : ''}">${sessionDisplay}</td>
                    <td class="${limitDisplay === 'No Limit' ? 'unknown-data' : ''}">${limitDisplay}</td>
                    <td class="${amountDisplay === 'Unknown' ? 'unknown-data' : ''}">${amountDisplay}</td>
                    <td class="${extendDisplay === 'Unknown' ? 'unknown-data' : ''}">${extendDisplay}</td>
                    <td class="${vendorDisplay === 'Unknown' ? 'unknown-data' : ''}">${vendorDisplay}</td>
                    <td>${formatBytes(user.rx)}</td>
                    <td>${formatBytes(user.tx)}</td>
                </tr>`);
                
                // Load user activity data
                loadUserActivity(user.ip);
                
                $('#userModal').modal('show');
            });

            let logsHtml='';
            if (data.logs && data.logs.length > 0) {
                data.logs.forEach(log => {
                    let badgeClass='';
                    if (log.topics.includes('error')) badgeClass='text-danger fw-bold';
                    else if (log.topics.includes('warning')) badgeClass='text-warning fw-bold';
                    else badgeClass='text-muted';
                    logsHtml+=`<li class="list-group-item small"><span class="${badgeClass}">[${log.time}]</span> ${log.message}</li>`;
                });
            } else {
                logsHtml=`<li class="list-group-item small text-muted text-center">No logs available</li>`;
            }
            $("#logList").html(logsHtml);
            },
            error: function(xhr, status, error) {
                console.error('Dashboard fetch error:', error);
                $("#lastUpdate").text('Connection Error');
                $("#totalActive").text('0');
                $("#userTable").html('<tr><td colspan="6" class="text-center text-danger">Cannot connect to MikroTik server. Please check your settings.</td></tr>');
                $("#logList").html('<li class="list-group-item small text-danger text-center">MikroTik connection failed. Dashboard will continue to retry.</li>');
            }
        });
    }
    
    // Function to load user activity data
    function loadUserActivity(userIp) {
        $("#userActivityBody").html(`<tr>
            <td colspan="4" class="text-center text-muted">
                <i class="fas fa-spinner fa-spin me-2"></i>Loading activity data...
            </td>
        </tr>`);
        
        $.ajax({
            url: "lib/user_activity.php",
            method: "GET",
            dataType: "json",
            success: function(data) {
                let activityHtml = '';
                
                // Check if we have application activity data for this user
                if (data.application_activity && data.application_activity[userIp]) {
                    const activities = data.application_activity[userIp];
                    if (activities.length > 0) {
                        activities.forEach(activity => {
                            // Show the actual domain/host when available, otherwise show the application name or address
                            let displayText = activity.application || 'Unknown';
                            // If we have a host that's not N/A, use that
                            if (activity.dst_host && activity.dst_host !== 'N/A' && activity.dst_host !== 'N\/A') {
                                displayText = activity.dst_host;
                            } 
                            // If we have an address and no host, use the address
                            else if (activity.dst_address && activity.dst_address !== 'N/A' && activity.dst_address !== 'N\/A') {
                                displayText = activity.dst_address;
                            }
                            
                            // For the destination column, show host if available, otherwise address
                            let destText = 'N/A';
                            if (activity.dst_host && activity.dst_host !== 'N/A' && activity.dst_host !== 'N\/A') {
                                destText = activity.dst_host;
                            } else if (activity.dst_address && activity.dst_address !== 'N/A' && activity.dst_address !== 'N\/A') {
                                destText = activity.dst_address;
                            }
                            
                            activityHtml += `<tr>
                                <td>${activity.time || 'N/A'}</td>
                                <td>${displayText}</td>
                                <td>${destText}</td>
                                <td>${activity.protocol || 'TCP'}</td>
                            </tr>`;
                        });
                    } else {
                        activityHtml = `<tr>
                            <td colspan="4" class="text-center text-muted">
                                No application activity recorded for this user
                            </td>
                        </tr>`;
                    }
                } else {
                    // If no activity data for this user, show refresh option
                    activityHtml = `<tr>
                        <td colspan="4" class="text-center">
                            <div class="text-muted mb-2">No activity data found for this user</div>
                            <button class="btn btn-sm btn-primary" id="refreshActivityForUser">
                                <i class="fas fa-sync-alt me-1"></i>Refresh Activity Data
                            </button>
                        </td>
                    </tr>`;
                }
                
                $("#userActivityBody").html(activityHtml);
                
                // Bind click event for refresh button in activity table
                $("#refreshActivityForUser").off('click').on('click', function() {
                    // Show loading state
                    $("#userActivityBody").html(`<tr>
                        <td colspan="4" class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin me-2"></i>Refreshing activity data...
                        </td>
                        </tr>`);
                    
                    // Trigger the activity collection
                    $.ajax({
                        url: "lib/dashboard_data.php?trigger_activity_collection=1",
                        method: "GET",
                        dataType: "json",
                        success: function(data) {
                            if (data.success) {
                                // Wait a moment for data to be processed and then reload
                                setTimeout(function() {
                                    loadUserActivity(userIp);
                                }, 2000);
                            } else {
                                $("#userActivityBody").html(`<tr>
                                    <td colspan="4" class="text-center text-danger">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Error: ${data.message}
                                    </td>
                                </tr>`);
                            }
                        },
                        error: function() {
                            $("#userActivityBody").html(`<tr>
                                <td colspan="4" class="text-center text-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Error refreshing activity data
                                </td>
                            </tr>`);
                        }
                    });
                });
            },
            error: function() {
                $("#userActivityBody").html(`<tr>
                    <td colspan="4" class="text-center text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Error loading activity data
                    </td>
                </tr>`);
            }
        });
    }
    
    // Initial fetch
    fetchDashboard();
    
    // Set initial interval
    dashboardFetchInterval = setInterval(fetchDashboard, normalRefreshInterval);
    
    closeSidebar();
}

// ✅ Bind Buttons with improved event handling
$(document).ready(function() {
    $("#homeBtn").click(function(e) {
        e.preventDefault();
        loadMikrotikDashboard("#homeBtn");
    });
    
    $("#PPP").click(function(e) {
        e.preventDefault();
        loadContent("lib/payment_reminders.php", "#PPP");
    });
    
    $("#vendoBtn").click(function(e) {
        e.preventDefault();
        loadContent("lib/table.php", "#vendoBtn");
    });
    
    $("#voucherBtn").click(function(e) {
        e.preventDefault();
        loadContent("lib/table2.php", "#voucherBtn");
    });
    
    $("#createProfileBtn").click(function(e) {
        e.preventDefault();
        loadContent("lib/create_user_profile.php", "#createProfileBtn");
    });
    
    $("#passwordResetBtn").click(function(e) {
        e.preventDefault();
        loadContent("password_reset.php", "#passwordResetBtn");
    });
    
    $("#settingsBtn").click(function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Immediately close sidebar and load settings without delay
        closeSidebar();
        
        // Load settings immediately without waiting
        $("#mainContent").html('<div class="text-center my-3"><i class="fas fa-cog fa-spin fa-2x text-primary"></i><br><small class="text-muted">Loading Settings...</small></div>');
        
        $.ajax({
            url: "lib/settings.php",
            method: "GET",
            success: function(data){
                $("#mainContent").html(data);
                resetSidebarButtons();
                $("#settingsBtn").addClass("selected");
            },
            error: function(){
                $("#mainContent").html('<div class="alert alert-danger text-center"><i class="fas fa-exclamation-triangle"></i> Error loading Settings page</div>');
                resetSidebarButtons();
            }
        });
    });
    
    $("#logoutBtn").click(function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Close sidebar
        closeSidebar();
        
        // Redirect to logout.php
        window.location.href = "logout.php";
    });
    
    // ✅ Default Load
    loadMikrotikDashboard("#homeBtn");
});

// Add event handler for the refresh activity button

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>