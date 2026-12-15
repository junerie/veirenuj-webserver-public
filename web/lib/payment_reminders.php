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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Reminders - JuanFi Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Prevent affecting parent page navbar and layout */
        body.p-3 {
            background: none !important;
            margin: 0 !important;
            padding: 0 !important;
            min-height: auto !important;
        }
        
        /* Completely override parent content background */
        .content {
            background: none !important;
            padding: 0 !important;
        }
        
        /* Isolate styles to prevent affecting parent navbar */
        .payment-reminders-container {
            --primary-color: #3b82f6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            --border-radius: 16px;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
            border-radius: 10px;
            padding: 1rem;
            position: relative;
            isolation: isolate;
        }

        .payment-reminders-container * {
            box-sizing: border-box;
        }
        
        .payment-reminders-container { 
            background: linear-gradient(135deg,rgb(104, 104, 104),rgb(57, 59, 63));
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            padding: 0;
            color: var(--dark-color);
            font-weight: 400;
            line-height: 1.6;
        }
        
        .payment-reminders-container .glassmorphism {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: var(--shadow-xl);
        }
        
        .payment-reminders-container .card { 
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .stats-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.1));
            backdrop-filter: blur(16px);
            color: white;
            border-radius: var(--border-radius);
            padding: 24px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, transparent, rgba(255, 255, 255, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .stats-card:hover::before {
            opacity: 1;
        }
        
        .stats-card:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        
        .big-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .stats-label {
            font-size: 0.875rem;
            font-weight: 500;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            background: white;
        }
        
        .table thead th {
            background: linear-gradient(135deg, var(--primary-color), #1d4ed8);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 16px 12px;
            font-size: 0.875rem;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table tbody tr:hover {
            background-color: #f8fafc;
            transform: scale(1.01);
        }
        
        .table tbody td {
            padding: 16px 12px;
            vertical-align: middle;
            border: none;
        }
        
        .badge {
            border-radius: 20px;
            padding: 6px 12px;
            font-weight: 500;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-danger { 
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
        }
        
        .badge-warning { 
            background: linear-gradient(135deg, #ffc107, #e0a800);
            color: white;
            border: none;
        }
        
        .badge-info { 
            background: linear-gradient(135deg, var(--info-color), #0891b2);
            border: none;
        }
        
        .badge-success {
            background: linear-gradient(135deg, var(--success-color), #059669);
            border: none;
        }
        
        .badge-secondary {
            background: linear-gradient(135deg, #6c757d, #545b62);
            border: none;
        }
        
        .btn-refresh {
            background: linear-gradient(135deg, var(--primary-color), #1d4ed8);
            border: none;
            border-radius: 25px;
            color: white;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-md);
        }
        
        .btn-refresh:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            color: white;
        }
        
        .header-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 4px;
        }
        
        .page-subtitle {
            color: var(--secondary-color);
            font-weight: 400;
            margin: 0;
        }
        
        .loading-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .status-critical {
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.7; }
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--info-color));
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 8px;
            font-size: 0.875rem;
        }
        
        .amount-display {
            font-weight: 600;
            font-family: 'Monaco', 'Consolas', monospace;
        }
        
        .days-counter {
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .refresh-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .refreshing .refresh-indicator {
            opacity: 1;
        }
        
        .last-updated {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--dark-color);
        }
        
        .last-updated small {
            color: var(--secondary-color);
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }
            
            .big-number {
                font-size: 2rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .stats-card {
                padding: 16px;
                margin-bottom: 16px;
            }
        }
        
        .table-container {
            position: relative;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--secondary-color);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 16px;
            opacity: 0.3;
        }
        
        /* Fix z-index to appear above navbar (navbar has z-index: 1030) */
        .modal {
            z-index: 1055 !important;
        }
        
        .modal-backdrop {
            z-index: 1050 !important;
        }
    </style>
</head>
<body class="p-3">
<div class="payment-reminders-container" id="mainContent" style="margin-top: 20px;">
<div class="container-fluid">      
    <!-- Stats Row -->
    <div class="row mb-4" id="statsRow">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, var(--success-color), #059669);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="big-number" id="totalReminders">0</div>
                        <div class="stats-label">Total Subscribers</div>
                    </div>
                    <i class="fas fa-users fa-2x" style="opacity: 0.7;"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #6c757d, #545b62);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="big-number" id="expiredCount">0</div>
                        <div class="stats-label">Expired</div>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x" style="opacity: 0.7;"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #dc3545, #c82333);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="big-number" id="criticalCount">0</div>
                        <div class="stats-label">Critical (≤3 days)</div>
                    </div>
                    <i class="fas fa-clock fa-2x" style="opacity: 0.7;"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="big-number" id="warningCount">0</div>
                        <div class="stats-label">Warning (4-7 days)</div>
                    </div>
                    <i class="fas fa-bell fa-2x" style="opacity: 0.7;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Control Panel -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card p-4">
                <!-- Header Section -->
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div class="mb-2 mb-md-0">
                        <h1 class="page-title">
                            <i class="fas fa-bell me-3" style="color: var(--primary-color);"></i>
                            Payment Reminders
                        </h1>
                        <p class="page-subtitle">PPPoE Subscriber Payment Monitoring & Management</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success" onclick="loadContent('lib/add_subscriber.php', this)">
                            <i class="fas fa-user-plus me-2"></i>Add New Subscriber
                        </button>
                        <button class="btn btn-refresh" onclick="loadReminders()" id="refreshBtn">
                            <i class="fas fa-sync-alt me-2" id="refreshIcon"></i>Refresh Data
                        </button>
                    </div>
                </div>
                
                <!-- Search Bar -->
                <div class="mb-4">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Search by username, plan, or amount..." onkeyup="filterTable()">
                        <button class="btn btn-outline-secondary" onclick="clearSearch()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Quick Actions & Filters -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex gap-2 flex-wrap">
                        <button class="btn btn-outline-primary btn-sm" onclick="filterByStatus('all')" id="filterAll">
                            <i class="fas fa-list me-1"></i>All
                        </button>
                        <button class="btn btn-outline-danger btn-sm" onclick="filterByStatus('expired')" id="filterExpired">
                            <i class="fas fa-exclamation-triangle me-1"></i>Expired
                        </button>
                        <button class="btn btn-outline-warning btn-sm" onclick="filterByStatus('critical')" id="filterCritical">
                            <i class="fas fa-clock me-1"></i>Critical
                        </button>
                        <button class="btn btn-outline-info btn-sm" onclick="filterByStatus('active')" id="filterActive">
                            <i class="fas fa-check-circle me-1"></i>Active
                        </button>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <small class="text-muted">Auto-refresh every 5 minutes</small>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="autoRefresh" checked>
                            <label class="form-check-label" for="autoRefresh">
                                <small>Auto-refresh</small>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Reminders Table -->
    <div class="row">
        <div class="col-12">
            <div class="card table-container">
                <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, var(--primary-color), #1d4ed8); color: white;">
                    <h5 class="mb-0">
                        <i class="fas fa-table me-2"></i>
                        Payment Reminders
                        <span class="badge bg-light text-dark ms-2" id="visibleCount">0</span>
                    </h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-light btn-sm" onclick="exportToCSV()">
                            <i class="fas fa-download me-1"></i>Export
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-sort me-1"></i>Sort
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="sortTable('username')">Username</a></li>
                                <li><a class="dropdown-item" href="#" onclick="sortTable('daysRemaining')">Days Remaining</a></li>
                                <li><a class="dropdown-item" href="#" onclick="sortTable('amount')">Amount</a></li>
                                <li><a class="dropdown-item" href="#" onclick="sortTable('urgency')">Urgency</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="remindersTableElement">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user me-1"></i>User</th>
                                    <th><i class="fas fa-wifi me-1"></i>Plan</th>
                                    <th><i class="fas fa-peso-sign me-1"></i>Amount</th>
                                    <th><i class="fas fa-calendar me-1"></i>Expiry Date</th>
                                    <th><i class="fas fa-clock me-1"></i>Days Left</th>
                                    <th><i class="fas fa-exclamation-triangle me-1"></i>Status</th>
                                    <th><i class="fas fa-toggle-on me-1"></i>Account</th>
                                    <th><i class="fas fa-cog me-1"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="remindersTable">
                                <tr>
                                    <td colspan="8" class="text-center p-5">
                                        <div class="loading-spinner">
                                            <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: var(--primary-color);"></i>
                                            <br>
                                            <strong>Loading payment reminders...</strong>
                                            <br>
                                            <small class="text-muted">Please wait while we fetch the latest data</small>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Last Updated -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card last-updated p-3">
                <div class="d-flex justify-content-between align-items-center text-center flex-wrap">
                    <small>
                        <i class="fas fa-clock me-1"></i>
                        Last updated: <span id="lastUpdated" class="fw-bold">Never</span>
                    </small>
                    <small>
                        <i class="fas fa-server me-1"></i>
                        System Status: <span class="badge bg-success" id="systemStatus">Online</span>
                    </small>
                    <small>
                        <i class="fas fa-refresh me-1"></i>
                        Next refresh: <span id="nextRefresh" class="fw-bold">5:00</span>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let remindersData = [];
let currentFilter = 'all';
let autoRefreshInterval;
let nextRefreshCountdown;
let refreshCounter = 300; // 5 minutes in seconds

// Enhanced loading function with better UX
function loadReminders() {
    const refreshBtn = document.getElementById('refreshBtn');
    const refreshIcon = document.getElementById('refreshIcon');
    const systemStatus = document.getElementById('systemStatus');
    
    // Show loading state
    refreshBtn.disabled = true;
    refreshIcon.classList.add('loading-spinner');
    refreshBtn.classList.add('refreshing');
    systemStatus.textContent = 'Refreshing...';
    systemStatus.className = 'badge bg-warning';
    
    document.getElementById('remindersTable').innerHTML = `
        <tr>
            <td colspan="8" class="text-center p-5">
                <div class="loading-spinner pulse">
                    <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: var(--primary-color);"></i>
                    <br>
                    <strong>Refreshing payment reminders...</strong>
                    <br>
                    <small class="text-muted">Fetching latest data from MikroTik server</small>
                </div>
            </td>
        </tr>
    `;
    
    console.log('Fetching payment reminders from:', 'lib/payment_reminder.php');
    fetch('lib/payment_reminder.php')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            
            // Store data globally
            remindersData = data.reminders;
            
            // Update stats with animations
            updateStats(data);
            
            // Update table
            renderTable(remindersData);
            
            // Update system status
            systemStatus.textContent = 'Online';
            systemStatus.className = 'badge bg-success';
            
            document.getElementById('lastUpdated').textContent = data.timestamp;
            
            // Reset refresh counter
            refreshCounter = 300;
            updateRefreshCountdown();
            
        })
        .catch(error => {
            console.error('Error loading reminders:', error);
            systemStatus.textContent = 'Error';
            systemStatus.className = 'badge bg-danger';
            
            document.getElementById('remindersTable').innerHTML = `
                <tr>
                    <td colspan="8" class="text-center p-5 text-danger">
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle fa-4x mb-3" style="color: var(--danger-color);"></i>
                            <h5>Unable to Load Payment Reminders</h5>
                            <p class="text-muted">${error.message}</p>
                            <button class="btn btn-primary mt-2" onclick="loadReminders()">
                                <i class="fas fa-retry me-1"></i>Try Again
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            
            // Debug fetch
            console.log('Attempting to fetch debug response from:', 'lib/payment_reminder.php');
            fetch('lib/payment_reminder.php')
                .then(response => response.text())
                .then(text => {
                    console.log('Raw response from payment_reminder.php:', text);
                })
                .catch(debugError => {
                    console.error('Debug fetch also failed:', debugError);
                });
        })
        .finally(() => {
            // Reset loading state
            refreshBtn.disabled = false;
            refreshIcon.classList.remove('loading-spinner');
            refreshBtn.classList.remove('refreshing');
        });
}

// Enhanced stats update with animations
function updateStats(data) {
    const totalElement = document.getElementById('totalReminders');
    const expiredElement = document.getElementById('expiredCount');
    const criticalElement = document.getElementById('criticalCount');
    const warningElement = document.getElementById('warningCount');
    
    // Count by urgency
    let expiredCount = 0;
    let criticalCount = 0;
    let warningCount = 0;
    
    data.reminders.forEach(reminder => {
        if (reminder.urgency === 'danger' && reminder.daysRemaining < 0) {
            expiredCount++;
        } else if (reminder.urgency === 'danger' && reminder.daysRemaining >= 0) {
            criticalCount++;
        } else if (reminder.urgency === 'warning') {
            warningCount++;
        }
    });
    
    // Animate numbers
    animateNumber(totalElement, data.totalReminders);
    animateNumber(expiredElement, expiredCount);
    animateNumber(criticalElement, criticalCount);
    animateNumber(warningElement, warningCount);
}

// Number animation function
function animateNumber(element, targetNumber) {
    const startNumber = parseInt(element.textContent) || 0;
    const duration = 1000;
    const steps = 20;
    const increment = (targetNumber - startNumber) / steps;
    let currentNumber = startNumber;
    let step = 0;
    
    const timer = setInterval(() => {
        step++;
        currentNumber += increment;
        element.textContent = Math.round(currentNumber);
        
        if (step >= steps) {
            clearInterval(timer);
            element.textContent = targetNumber;
        }
    }, duration / steps);
}

// Enhanced table rendering
function renderTable(data) {
    let html = '';
    const filteredData = filterData(data);
    
    document.getElementById('visibleCount').textContent = filteredData.length;
    
    if (filteredData.length === 0) {
        html = `
            <tr>
                <td colspan="8" class="text-center p-5">
                    <div class="empty-state">
                        <i class="fas fa-search fa-4x mb-3"></i>
                        <h5>No Results Found</h5>
                        <p class="text-muted">No subscribers match your current filter criteria.</p>
                        <button class="btn btn-outline-primary" onclick="clearAllFilters()">
                            <i class="fas fa-filter me-1"></i>Clear Filters
                        </button>
                    </div>
                </td>
            </tr>
        `;
    } else {
        filteredData.forEach(reminder => {
            // Determine badge class based on status
            let badgeClass;
            if (reminder.urgency === 'danger' && reminder.daysRemaining < 0) {
                badgeClass = 'badge-secondary'; // Expired - Grey
            } else {
                badgeClass = `badge-${reminder.urgency}`;
            }
            const accountStatus = reminder.disabled ? 
                '<span class="badge bg-secondary"><i class="fas fa-ban me-1"></i>Disabled</span>' : 
                '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>';
            
            // Enhanced amount display
            const amountDisplay = reminder.amount === 'Not Set' ? 
                '<span class="text-muted">Not Set</span>' : 
                `<span class="amount-display text-success">₱${reminder.amount}</span>`;
            
            // Enhanced days display
            const daysDisplay = reminder.daysRemaining === 999 ? 
                '<span class="days-counter text-info">∞</span>' : 
                `<span class="days-counter ${reminder.daysRemaining <= 3 ? 'text-danger' : reminder.daysRemaining <= 7 ? 'text-warning' : 'text-success'}">${reminder.daysRemaining}</span>`;
            
            // User avatar
            const userInitial = reminder.username.charAt(0).toUpperCase();
            
            // Status with animation for critical items
            const statusClass = reminder.urgency === 'danger' && reminder.daysRemaining <= 1 ? 'status-critical' : '';
            
            html += `
                <tr class="fade-in" data-username="${reminder.username}" data-plan="${reminder.plan}" data-amount="${reminder.amount}" data-status="${reminder.urgency}">
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="user-avatar">${userInitial}</div>
                            <div>
                                <strong>${reminder.username}</strong>
                                <br><small class="text-muted">${reminder.profile}</small>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-info">${reminder.plan}</span></td>
                    <td>${amountDisplay}</td>
                    <td>
                        <i class="fas fa-calendar-alt me-1 text-muted"></i>
                        ${reminder.expiryDate}
                    </td>
                    <td>${daysDisplay}</td>
                    <td><span class="badge ${badgeClass} ${statusClass}">${reminder.status}</span></td>
                    <td>${accountStatus}</td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-outline-primary" onclick="viewDetails('${reminder.username}')" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-outline-warning" onclick="editSubscriber('${reminder.username}')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-${reminder.disabled ? 'success' : 'secondary'}" onclick="toggleAccount('${reminder.username}', ${reminder.disabled})" title="${reminder.disabled ? 'Enable' : 'Disable'} Account">
                                <i class="fas fa-${reminder.disabled ? 'play' : 'pause'}"></i>
                            </button>
                            <button class="btn btn-outline-danger" onclick="removeSubscriber('${reminder.username}')" title="Remove Subscriber">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
    }
    
    document.getElementById('remindersTable').innerHTML = html;
}

// Filter functions
function filterData(data) {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    
    return data.filter(reminder => {
        // Text search
        const matchesSearch = !searchTerm || 
            reminder.username.toLowerCase().includes(searchTerm) ||
            reminder.plan.toLowerCase().includes(searchTerm) ||
            reminder.amount.toString().toLowerCase().includes(searchTerm);
        
        // Status filter
        let matchesStatus = true;
        if (currentFilter === 'expired') {
            matchesStatus = reminder.urgency === 'danger' && reminder.daysRemaining < 0;
        } else if (currentFilter === 'critical') {
            matchesStatus = reminder.urgency === 'danger' && reminder.daysRemaining >= 0;
        } else if (currentFilter === 'active') {
            matchesStatus = !reminder.disabled && reminder.daysRemaining > 7;
        }
        
        return matchesSearch && matchesStatus;
    });
}

function filterByStatus(status) {
    currentFilter = status;
    
    // Update button states
    document.querySelectorAll('[id^="filter"]').forEach(btn => btn.classList.remove('active'));
    document.getElementById(`filter${status.charAt(0).toUpperCase() + status.slice(1)}`).classList.add('active');
    
    renderTable(remindersData);
}

function filterTable() {
    renderTable(remindersData);
}

function clearSearch() {
    document.getElementById('searchInput').value = '';
    renderTable(remindersData);
}

function clearAllFilters() {
    currentFilter = 'all';
    document.getElementById('searchInput').value = '';
    document.querySelectorAll('[id^="filter"]').forEach(btn => btn.classList.remove('active'));
    document.getElementById('filterAll').classList.add('active');
    renderTable(remindersData);
}

// Sort function
function sortTable(column) {
    remindersData.sort((a, b) => {
        if (column === 'daysRemaining') {
            return a.daysRemaining - b.daysRemaining;
        } else if (column === 'amount') {
            const aAmount = a.amount === 'Not Set' ? 0 : parseFloat(a.amount);
            const bAmount = b.amount === 'Not Set' ? 0 : parseFloat(b.amount);
            return bAmount - aAmount;
        } else if (column === 'urgency') {
            const urgencyOrder = { 'danger': 1, 'warning': 2, 'info': 3, 'secondary': 4 };
            return urgencyOrder[a.urgency] - urgencyOrder[b.urgency];
        } else {
            return a[column].localeCompare(b[column]);
        }
    });
    
    renderTable(remindersData);
}

// Export function
function exportToCSV() {
    const headers = ['Username', 'Plan', 'Amount', 'Expiry Date', 'Days Remaining', 'Status', 'Account Status'];
    const filteredData = filterData(remindersData);
    
    let csv = headers.join(',') + '\n';
    
    filteredData.forEach(reminder => {
        const row = [
            reminder.username,
            reminder.plan,
            reminder.amount,
            reminder.expiryDate,
            reminder.daysRemaining === 999 ? 'No Expiry' : reminder.daysRemaining,
            reminder.status,
            reminder.disabled ? 'Disabled' : 'Active'
        ];
        csv += row.map(field => `"${field}"`).join(',') + '\n';
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `payment_reminders_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    window.URL.revokeObjectURL(url);
}

// Action functions - Enhanced with actual functionality
function viewDetails(username) {
    // Show loading modal
    const modal = new bootstrap.Modal(document.getElementById('detailsModal') || createDetailsModal());
    const modalBody = document.querySelector('#detailsModal .modal-body');
    
    modalBody.innerHTML = `
        <div class="text-center p-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-2">Loading subscriber details...</div>
        </div>
    `;
    
    modal.show();
    
    // Fetch subscriber details
    fetch(`lib/get_ppp_details.php?username=${encodeURIComponent(username)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySubscriberDetails(data.details);
            } else {
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error: ${data.error}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching details:', error);
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Error: Failed to load subscriber details
                </div>
            `;
        });
}

function editSubscriber(username) {
    // Show loading modal
    const modal = new bootstrap.Modal(document.getElementById('editModal') || createEditModal());
    const modalBody = document.querySelector('#editModal .modal-body');
    
    modalBody.innerHTML = `
        <div class="text-center p-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-2">Loading subscriber data...</div>
        </div>
    `;
    
    modal.show();
    
    // Fetch current subscriber details for editing
    fetch(`lib/get_ppp_details.php?username=${encodeURIComponent(username)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayEditForm(data.details);
            } else {
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error: ${data.error}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error fetching details:', error);
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Error: Failed to load subscriber data
                </div>
            `;
        });
}

function toggleAccount(username, isDisabled) {
    const action = isDisabled ? 'enable' : 'disable';
    const actionText = isDisabled ? 'Enable' : 'Disable';
    
    if (!confirm(`Are you sure you want to ${action} the account for '${username}'?`)) {
        return;
    }
    
    // Show loading indicator
    const buttons = document.querySelectorAll(`button[onclick*="toggleAccount('${username}'"]`);
    buttons.forEach(btn => {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    });
    
    // Send request to toggle account
    fetch('lib/toggle_ppp_secret.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            username: username,
            action: action
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showNotification('success', data.message);
            
            // Refresh the table to show updated status
            setTimeout(() => {
                loadReminders();
            }, 1000);
        } else {
            showNotification('error', `Failed to ${action} account: ${data.error}`);
            
            // Restore button state
            buttons.forEach(btn => {
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-${isDisabled ? 'play' : 'pause'}"></i>`;
            });
        }
    })
    .catch(error => {
        console.error('Error toggling account:', error);
        showNotification('error', `Error: Failed to ${action} account`);
        
        // Restore button state
        buttons.forEach(btn => {
            btn.disabled = false;
            btn.innerHTML = `<i class="fas fa-${isDisabled ? 'play' : 'pause'}"></i>`;
        });
    });
}

function removeSubscriber(username) {
    // Show confirmation dialog with warning
    const confirmed = confirm(
        `⚠️ WARNING: This will permanently delete the PPP secret for '${username}'.\n\n` +
        `This action CANNOT be undone!\n\n` +
        `Are you absolutely sure you want to remove this subscriber?`
    );
    
    if (!confirmed) {
        return;
    }
    
    // Double confirmation for safety
    const doubleConfirmed = confirm(
        `🔴 FINAL CONFIRMATION\n\n` +
        `You are about to permanently delete '${username}'.\n\n` +
        `Click OK to proceed with deletion, or Cancel to abort.`
    );
    
    if (!doubleConfirmed) {
        return;
    }
    
    // Show loading indicator
    const buttons = document.querySelectorAll(`button[onclick*="removeSubscriber('${username}'"]`);
    buttons.forEach(btn => {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    });
    
    // Send request to remove subscriber
    fetch('lib/remove_ppp_secret.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            username: username
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showNotification('success', data.message);
            
            // Refresh the table to remove the deleted subscriber
            setTimeout(() => {
                loadReminders();
            }, 1000);
        } else {
            showNotification('error', `Failed to remove subscriber: ${data.error}`);
            
            // Restore button state
            buttons.forEach(btn => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-trash"></i>';
            });
        }
    })
    .catch(error => {
        console.error('Error removing subscriber:', error);
        showNotification('error', 'Error: Failed to remove subscriber');
        
        // Restore button state
        buttons.forEach(btn => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i>';
        });
    });
}

// Helper functions for modals and notifications
function createDetailsModal() {
    const modalHtml = `
        <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="detailsModalLabel">
                            <i class="fas fa-user me-2"></i>Subscriber Details
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Content will be loaded here -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    return document.getElementById('detailsModal');
}

function createEditModal() {
    const modalHtml = `
        <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">
                            <i class="fas fa-edit me-2"></i>Edit Subscriber
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Content will be loaded here -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="saveSubscriberChanges()">
                            <i class="fas fa-save me-1"></i>Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    return document.getElementById('editModal');
}

function displaySubscriberDetails(details) {
    const modalBody = document.querySelector('#detailsModal .modal-body');
    
    const statusBadge = details.disabled ? 
        '<span class="badge bg-danger"><i class="fas fa-ban me-1"></i>Disabled</span>' :
        '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>';
    
    const daysDisplay = details.daysRemaining === 'N/A' ? 
        '<span class="text-muted">No Expiry</span>' :
        `<span class="${details.daysRemaining <= 3 ? 'text-danger' : details.daysRemaining <= 7 ? 'text-warning' : 'text-success'}">${details.daysRemaining} days</span>`;
    
    modalBody.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-user me-2"></i>Account Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Username:</label>
                            <div class="form-control-plaintext">${details.username}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password:</label>
                            <div class="form-control-plaintext">
                                <span class="password-field">••••••••</span>
                                <button class="btn btn-sm btn-outline-secondary ms-2" onclick="togglePasswordVisibility(this, '${details.password}')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Profile:</label>
                            <div class="form-control-plaintext">${details.profile}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Service:</label>
                            <div class="form-control-plaintext">${details.service}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status:</label>
                            <div class="form-control-plaintext">${statusBadge}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-credit-card me-2"></i>Subscription Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Plan:</label>
                            <div class="form-control-plaintext">${details.plan}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Amount:</label>
                            <div class="form-control-plaintext">
                                ${details.amount !== 'Not Set' ? '₱' + details.amount : details.amount}
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Expiry Date:</label>
                            <div class="form-control-plaintext">${details.expiryDate}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Days Remaining:</label>
                            <div class="form-control-plaintext">${daysDisplay}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Active Sessions:</label>
                            <div class="form-control-plaintext">
                                <span class="badge ${details.activeSessions > 0 ? 'bg-success' : 'bg-secondary'}">
                                    ${details.activeSessions} session(s)
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        ${details.localAddress !== 'N/A' || details.remoteAddress !== 'N/A' ? `
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="fas fa-network-wired me-2"></i>Network Configuration</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Local Address:</label>
                                <div class="form-control-plaintext">${details.localAddress}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Remote Address:</label>
                                <div class="form-control-plaintext">${details.remoteAddress}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        ` : ''}
        
        ${details.comment ? `
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0"><i class="fas fa-comment me-2"></i>Comments</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-control-plaintext">${details.comment}</div>
                    </div>
                </div>
            </div>
        </div>
        ` : ''}
    `;
}

function displayEditForm(details) {
    const modalBody = document.querySelector('#editModal .modal-body');
    
    modalBody.innerHTML = `
        <form id="editSubscriberForm">
            <input type="hidden" id="originalUsername" value="${details.username}">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-user me-2"></i>Account Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="editUsername" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="editUsername" value="${details.username}" required>
                            </div>
                            <div class="mb-3">
                                <label for="editPassword" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="editPassword" value="${details.password}" required>
                            </div>
                            <div class="mb-3">
                                <label for="editProfile" class="form-label">Profile *</label>
                                <input type="text" class="form-control" id="editProfile" value="${details.profile}" required>
                            </div>
                            <div class="mb-3">
                                <label for="editService" class="form-label">Service</label>
                                <select class="form-select" id="editService">
                                    <option value="ppp" ${details.service === 'ppp' ? 'selected' : ''}>PPP</option>
                                    <option value="async" ${details.service === 'async' ? 'selected' : ''}>Async</option>
                                    <option value="sync" ${details.service === 'sync' ? 'selected' : ''}>Sync</option>
                                    <option value="isdn" ${details.service === 'isdn' ? 'selected' : ''}>ISDN</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-credit-card me-2"></i>Subscription Details</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="editPlan" class="form-label">Plan</label>
                                <input type="text" class="form-control" id="editPlan" value="${details.plan !== 'Not Set' ? details.plan : ''}">
                            </div>
                            <div class="mb-3">
                                <label for="editAmount" class="form-label">Amount (₱)</label>
                                <input type="number" class="form-control" id="editAmount" value="${details.amount !== 'Not Set' ? details.amount : ''}" step="0.01" min="0">
                            </div>
                            <div class="mb-3">
                                <label for="editExpiryDate" class="form-label">Expiry Date</label>
                                <input type="date" class="form-control" id="editExpiryDate" value="${details.expiryDate !== 'Not Set' ? details.expiryDate : ''}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0"><i class="fas fa-network-wired me-2"></i>Network Configuration</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="editLocalAddress" class="form-label">Local Address</label>
                                    <input type="text" class="form-control" id="editLocalAddress" value="${details.localAddress !== 'N/A' ? details.localAddress : ''}" placeholder="e.g., 192.168.1.1">
                                </div>
                                <div class="col-md-6">
                                    <label for="editRemoteAddress" class="form-label">Remote Address</label>
                                    <input type="text" class="form-control" id="editRemoteAddress" value="${details.remoteAddress !== 'N/A' ? details.remoteAddress : ''}" placeholder="e.g., 192.168.1.100">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0"><i class="fas fa-comment me-2"></i>Additional Comments</h6>
                        </div>
                        <div class="card-body">
                            <textarea class="form-control" id="editAdditionalComment" rows="3" placeholder="Enter any additional notes..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    `;
}

function saveSubscriberChanges() {
    const form = document.getElementById('editSubscriberForm');
    const originalUsername = document.getElementById('originalUsername').value;
    
    const formData = {
        username: document.getElementById('editUsername').value,
        password: document.getElementById('editPassword').value,
        profile: document.getElementById('editProfile').value,
        service: document.getElementById('editService').value,
        plan: document.getElementById('editPlan').value,
        amount: document.getElementById('editAmount').value,
        expiryDate: document.getElementById('editExpiryDate').value,
        localAddress: document.getElementById('editLocalAddress').value,
        remoteAddress: document.getElementById('editRemoteAddress').value,
        additionalComment: document.getElementById('editAdditionalComment').value
    };
    
    // Validate required fields
    if (!formData.username || !formData.password || !formData.profile) {
        showNotification('error', 'Username, password, and profile are required');
        return;
    }
    
    // Show loading state
    const saveBtn = document.querySelector('#editModal .btn-primary');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
    
    // Send update request
    fetch('lib/update_ppp_secret.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            originalUsername: originalUsername,
            data: formData
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', data.message);
            
            // Close modal and refresh table
            bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
            setTimeout(() => {
                loadReminders();
            }, 1000);
        } else {
            showNotification('error', `Failed to update subscriber: ${data.error}`);
        }
    })
    .catch(error => {
        console.error('Error updating subscriber:', error);
        showNotification('error', 'Error: Failed to update subscriber');
    })
    .finally(() => {
        // Restore button state
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function togglePasswordVisibility(button, password) {
    const passwordField = button.previousElementSibling;
    const icon = button.querySelector('i');
    
    if (passwordField.textContent === '••••••••') {
        passwordField.textContent = password;
        icon.className = 'fas fa-eye-slash';
    } else {
        passwordField.textContent = '••••••••';
        icon.className = 'fas fa-eye';
    }
}

function showNotification(type, message) {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.toast-notification');
    existingNotifications.forEach(notification => notification.remove());
    
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show toast-notification`;
    notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        <i class="fas ${icon} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Auto-refresh management
function updateRefreshCountdown() {
    const minutes = Math.floor(refreshCounter / 60);
    const seconds = refreshCounter % 60;
    document.getElementById('nextRefresh').textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
}

function startAutoRefresh() {
    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    if (nextRefreshCountdown) clearInterval(nextRefreshCountdown);
    
    autoRefreshInterval = setInterval(() => {
        if (document.getElementById('autoRefresh').checked) {
            loadReminders();
        }
    }, 5 * 60 * 1000);
    
    nextRefreshCountdown = setInterval(() => {
        if (document.getElementById('autoRefresh').checked) {
            refreshCounter--;
            if (refreshCounter <= 0) {
                refreshCounter = 300;
            }
            updateRefreshCountdown();
        }
    }, 1000);
}

// Auto-refresh toggle
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('autoRefresh').addEventListener('change', function(e) {
        if (e.target.checked) {
            startAutoRefresh();
        } else {
            if (autoRefreshInterval) clearInterval(autoRefreshInterval);
            if (nextRefreshCountdown) clearInterval(nextRefreshCountdown);
            document.getElementById('nextRefresh').textContent = 'Disabled';
        }
    });
});

// Load reminders on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Payment reminders page loaded via DOMContentLoaded');
    console.log('Current URL:', window.location.href);
    loadReminders();
    startAutoRefresh();
    
    // Set initial filter state
    document.getElementById('filterAll').classList.add('active');
});

// Also try to load immediately if DOMContentLoaded already fired
if (document.readyState === 'loading') {
    console.log('Document still loading, waiting for DOMContentLoaded');
} else {
    console.log('Document already loaded, calling functions immediately');
    loadReminders();
    startAutoRefresh();
}
</script>

</div> <!-- End payment-reminders-container -->
</body>
</html>