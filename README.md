# 🚀 VIERENUJ WEBSERVER v3

> **Public edition.** This repository is a sanitized copy of the project. All credentials, IPs, customer data, logs and sales data were removed or replaced with placeholders (`CHANGE_ME`, `192.168.88.1`).
> Before first use: edit `web/config/config.php` with your MikroTik IP, username and password, and change the default web login (`admin` / `admin`) right away.
> The `Vierenuj Webserver v3.exe` launcher and the PHP source tree are not included; PHP runs from `php_runtime/` and nginx from `nginx/`.


## 📖 PROJECT OVERVIEW

**VIERENUJ WEBSERVER v3** is a comprehensive web-based management system for MikroTik routers, specifically designed for Internet Service Providers (ISPs) and WiFi hotspot businesses. This portable, Windows-based solution provides complete control over network operations, subscriber management, and financial tracking through an intuitive web interface.

### 🎯 CORE FEATURES

#### 1. **MikroTik Router Management**
- **Real-time Connection**: Direct API integration with MikroTik RouterOS (API Port 8728)
- **Multi-service Support**: Manage both PPPoE subscribers and Hotspot vouchers
- **Live Monitoring**: Real-time dashboard showing active connections, system resources, and network statistics
- **Automated Scripts**: Built-in system scripts for subscriber expiry, payment tracking, and user management

#### 2. **PPPoE Subscriber Management**
- **PPPoE Secret Creation**: Create and manage PPPoE subscribers with custom profiles, bandwidth limits, and IP allocation
- **Bulk Subscriber Operations**: Add multiple PPPoE subscribers efficiently with batch processing
- **PPPoE Profile Management**: Create customized service plans with different speed limits and pricing for PPPoE users
- **Auto-expiry System**: Automatic PPPoE subscriber expiration with scheduler integration on specified dates
- **Toggle Active/Inactive**: Enable or disable PPPoE subscribers without deleting their accounts
- **IP Pool Management**: Dynamic or static IP assignment for PPPoE users
- **PPPoE Profile Configuration**: Speed limits, rate limits, and service restrictions per profile

#### 3. **Hotspot & Voucher/Vending Management**
- **Hotspot Voucher Generation**: Generate time-based or data-based vouchers for WiFi hotspot users
- **Voucher Batch Creation**: Create multiple vouchers with customizable validity periods
- **Hotspot User Profiles**: Configure bandwidth limits and time restrictions for hotspot users
- **Active Hotspot Session Monitoring**: Real-time tracking of connected hotspot users
- **Voucher Code Customization**: Generate random or custom voucher codes
- **Hotspot User Analytics**: Track usage patterns and connection statistics for voucher users

#### 4. **Advanced Authentication & Security**
- **Multi-layer Login System**: Secure web interface with password hashing (bcrypt)
- **RADIUS Integration**: Optional RADIUS server authentication support (Port 1812)
- **Session Management**: Automatic timeout after 5 minutes of inactivity for security
- **Password Reset**: Built-in password change functionality with validation

#### 5. **Financial Tracking & Sales Monitoring**
- **Revenue Dashboard**: Real-time tracking of daily and monthly income
- **Multi-vendor Support**: Track sales by different vendors/agents with individual revenue reports
- **Profile-based Tracking**: Monitor income per service plan/profile
- **Payment Reminders**: Automated system to track subscriber payment due dates
- **Expiry Notifications**: Visual alerts for subscribers approaching expiration
- **Sales Reset Functionality**: Monthly reset capabilities for vendor and profile sales tracking

#### 6. **Payment & Billing Management**
- **Payment Due Tracking**: Monitor subscribers with upcoming payment deadlines
- **Expired User Portal**: Automatic redirect for non-paying or expired subscribers to payment portal
- **Firewall Integration**: Auto-add expired users to NON-PAYMENT address list for access control
- **Custom Billing Cycles**: Flexible expiry date configuration per subscriber
- **Amount Tracking**: Store payment amount, plan details, and custom comments per subscriber

#### 7. **Network Monitoring & Analytics**
- **Live Dashboard**: Real-time statistics for CPU usage, memory, uptime, and network interface data
- **Active User Tracking**: Monitor currently connected hotspot and PPPoE users
- **Bandwidth Monitoring**: Track data usage per interface (configurable)
- **Connection Statistics**: View total subscribers vs. active connections
- **User Activity Analysis**: Detailed application usage tracking (Facebook, YouTube, WhatsApp, etc.)
- **Top Statistics Widget**: Refreshable stats panel with customizable refresh intervals

#### 8. **Configuration & Settings Management**
- **Web-based Settings**: Configure MikroTik credentials, RADIUS settings, and system parameters through GUI
- **Connection Testing**: Built-in MikroTik connection tester with response time measurement
- **Configuration Backup**: Automatic backup system before any configuration changes
- **Restore Capability**: Rollback to previous configurations if needed
- **Validation System**: Input validation for IP addresses, ports, and credentials before saving
- **Currency Customization**: Configurable currency symbol for financial displays

#### 9. **Portable & Easy Deployment**
- **Self-contained Package**: Includes Nginx web server and PHP runtime—no separate installation needed
- **Automatic Path Configuration**: One-click setup tool (CONFIGURE_PATH.bat) updates all paths automatically
- **Windows Portable**: Works on Windows 7/8/10/11 without admin rights (admin for network access)
- **USB/Network Drive Compatible**: Can run from external drives with path auto-detection
- **Firewall Auto-config**: Automatic Windows Firewall rule suggestion for network access

#### 10. **Remote Access & Network Features**
- **Local & Network Access**: Access from localhost (8080) or from any device on your network
- **Multi-device Support**: Use on phones, tablets, laptops simultaneously
- **Responsive Design**: Mobile-friendly interface that adapts to all screen sizes
- **No Internet Required**: Operates completely offline on local network

#### 12. **Advanced MikroTik Features**
- **System Script Integration**: Execute MikroTik scripts remotely from web interface
- **Scheduler Management**: Create and manage MikroTik schedulers for automated tasks
- **NAT Rule Management**: Automatic firewall NAT rule creation for expired user redirection
- **Address List Management**: Dynamic management of NON-PAYMENT and expired_users lists (OrangePi Zero 3)
- **Profile Scripting**: Automated profile-level scripting for bandwidth management

#### 13. **Logging & Debugging**
- **Error Logging**: Comprehensive PHP error logging for troubleshooting
- **Connection Logs**: Track all MikroTik API connection attempts
- **User Activity Logs**: Monitor admin actions and system changes
- **Debug Mode**: Optional debug mode for API communication troubleshooting

#### 14. **Data Management**
- **JSON-based Storage**: Lightweight data storage for user preferences and configurations
- **Config Versioning**: Timestamped configuration backups for change history
- **Export Capability**: Data export features for reports and backups
- **Cache System**: Dashboard data caching for improved performance

#### 15. **User Experience Enhancements**
- **Auto-refresh Dashboard**: Configurable auto-refresh for real-time data (default: 60 seconds)
- **Visual Feedback**: Toast notifications, loading indicators, and status messages
- **Color-coded Status**: Intuitive color coding (green=active, grey=expired, orange=warning, red=critical)
- **Search & Filter**: Quick search functionality for subscriber management
- **Sortable Tables**: Click-to-sort table columns for easy data navigation
- **Glassmorphism Design**: Modern UI with gradient backgrounds and glass effects

### 🏆 WHO IS THIS FOR?

✅ **Internet Service Providers (ISPs)** managing PPPoE subscribers  
✅ **WiFi Hotspot Businesses** selling vouchers in cafés, hotels, or public areas  
✅ **Network Administrators** managing MikroTik routers remotely  
✅ **Small to Medium Businesses** needing affordable network management solutions  
✅ **Technical Entrepreneurs** offering WiFi services to communities  

---

## 💻 INSTALLATION & DEPLOYMENT

This system supports two deployment platforms:
- **🪟 Windows Desktop/Laptop** - Portable, self-contained package with GUI launcher
- **🍊 Orange Pi Zero 3 (Ubuntu/Linux)** - Server deployment with systemd services (Unstable)

Choose your platform below for detailed installation instructions.

---

## 🪟 WINDOWS DESKTOP/LAPTOP INSTALLATION

### ⚡ Quick Start on Windows

#### Option 1: Automatic Configuration (RECOMMENDED)
1. Copy the entire `vierenuj` folder to your Windows PC
2. **Double-click `CONFIGURE_PATH.bat`** (this will auto-update all paths)
3. Double-click `Vierenuj Webserver v3.exe`
4. Click "Start Server"
5. Done! Browser will open automatically at `http://localhost:8080`

#### Option 2: Manual Configuration
1. Copy the entire `vierenuj` folder to your Windows PC
2. Open `nginx/conf/nginx.conf` in Notepad
3. Change line 21 from `root "C:\Users\HomePC\Desktop\vierenuj";` to your new path
4. Save the file
5. Run `Vierenuj Webserver v3.exe`

### 📋 Windows - Files That Need Changes

| File | What to Change | Why |
|------|---------------|-----|
| `nginx/conf/nginx.conf` | Line 21: `root` path (MUST end with `/web`) | Nginx needs to know where your PHP files are |
| `nginx/conf/nginx_clean.conf` | Line 14: `root` path (MUST end with `/web`) | Backup nginx config |
| `web/config/config.php` | MikroTik IP & credentials | If connecting to different MikroTik router |

### ❌ Windows - Files That DON'T Need Changes
- `version3.ps1` - Auto-detects its own location ✅
- `Vierenuj Webserver v3.exe` - Auto-detects its own location ✅
- All PHP files - Work with relative paths ✅
- Database files - Portable ✅

### 🔧 Windows - Automatic Configuration Tool

**File:** `CONFIGURE_PATH.bat`

**What it does:**
- Automatically detects where you placed the folder
- Updates `nginx.conf` with the correct path (including `/web`)
- Updates `nginx_clean.conf` with the correct path (including `/web`)
- Checks Windows Firewall settings
- Shows success/error messages

**When to use:**
- ✅ First time running on a new Windows PC
- ✅ Whenever you move the folder to a different location
- ✅ If you get "404 Not Found" errors
- ✅ After copying to a USB drive or network share

### 📁 Windows - Portable Features

This webserver is designed to be **semi-portable**:

**✅ What Works Automatically:**
- PHP runtime detection
- Nginx executable location
- Web files and scripts
- Database and configuration files
- Log files

**⚠️ What Needs Configuration:**
- Nginx root path (use `CONFIGURE_PATH.bat` to fix)
- MikroTik IP address (if router IP changed)
- Port settings (if port 8080 is in use)

### 🌐 Windows - Network Access

**Accessing from the Same Computer:**
```
http://localhost:8080
```

**Accessing from Other Devices:**
1. Find your computer's IP address:
   - Press `Win + R`, type `cmd`, press Enter
   - Type `ipconfig`
   - Look for "IPv4 Address" (e.g., 192.168.1.100)

2. Access from other devices:
   ```
   http://YOUR_PC_IP:8080
   ```
   Example: `http://192.168.1.100:8080`

3. **Important:** Allow port 8080 through Windows Firewall
   - Run `CONFIGURE_PATH.bat` - it will check this for you
   - OR manually add firewall rule

### 🐛 Windows - Troubleshooting

**Problem: "404 Not Found" or "No input file specified"**
- Run `CONFIGURE_PATH.bat` to update nginx paths
- Verify path in `nginx.conf` ends with `/web`
- Correct: `"C:/path/to/vierenuj/web"`
- Wrong: `"C:/path/to/vierenuj"` (missing /web)

**Problem: Server won't start**
1. Check if port 8080 is already in use
2. Run as Administrator
3. Check Windows Firewall
4. Verify nginx.exe and php-cgi.exe are present

**Problem: Can't access from other devices**
1. Check Windows Firewall (allow port 8080)
2. Verify your PC's IP address
3. Ensure devices are on same network
4. Try disabling "Public network" firewall temporarily

---

## 🍊 ORANGE PI ZERO 3 (UBUNTU/LINUX) INSTALLATION

### 📦 Prerequisites

- Orange Pi Zero 3 with Ubuntu installed
- Root or sudo access
- Internet connection for package installation

### 🚀 Step-by-Step Installation

#### Step 1: Install Required Packages

```bash
# Update package list
sudo apt update && sudo apt upgrade -y

# Install Nginx web server
sudo apt install nginx -y

# Install PHP and required extensions
sudo apt install php-fpm php-cli php-curl php-json php-mbstring -y

# Optional: Install RADIUS extension (if using RADIUS authentication)
sudo apt install php-radius -y

# Verify installations
nginx -v
php -v
```

#### Step 2: Copy Application Files

```bash
# Create target directory
sudo mkdir -p /var/www/vierenuj

# Copy web files (adjust source path as needed)
# If files are in /home/orangepi/vierenuj/web:
sudo cp -r /home/orangepi/vierenuj/web/* /var/www/vierenuj/

# Or if you're uploading via SCP/SFTP, use this path:
# /var/www/vierenuj
```

#### Step 3: Set Proper Permissions

```bash
# Set ownership to www-data (nginx user)
sudo chown -R www-data:www-data /var/www/vierenuj

# Set directory permissions (755)
sudo find /var/www/vierenuj -type d -exec chmod 755 {} \;

# Set file permissions (644)
sudo find /var/www/vierenuj -type f -exec chmod 644 {} \;

# Set restrictive permissions on config file (600)
sudo chmod 600 /var/www/vierenuj/config/config.php

# Make shell scripts executable
sudo chmod 755 /var/www/vierenuj/*.sh

# Optional: Run the included permission script
sudo chmod +x /var/www/vierenuj/set_permissions.sh
sudo /var/www/vierenuj/set_permissions.sh
```

#### Step 4: Configure Nginx

Create Nginx configuration file:

```bash
sudo nano /etc/nginx/sites-available/vierenuj
```

Add this configuration (copy and paste):

```nginx
server {
    listen 8080;
    server_name _;
    
    root /var/www/vierenuj;
    index index.php index.html;
    
    # Logging
    access_log /var/log/nginx/vierenuj-access.log;
    error_log /var/log/nginx/vierenuj-error.log;
    
    # PHP-FPM configuration
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Deny access to sensitive files
    location ~ /\.(ht|git) {
        deny all;
    }
    
    location ~ /config/ {
        deny all;
    }
    
    location ~ /\.backup {
        deny all;
    }
}
```

Enable the site and restart Nginx:

```bash
# Create symbolic link to enable site
sudo ln -s /etc/nginx/sites-available/vierenuj /etc/nginx/sites-enabled/

# Test nginx configuration
sudo nginx -t

# If test passes, restart nginx
sudo systemctl restart nginx

# Enable nginx to start on boot
sudo systemctl enable nginx
```

#### Step 5: Configure PHP-FPM

```bash
# Check PHP-FPM version
php -v

# For PHP 8.x, adjust the socket path in nginx config
# Edit if needed:
# sudo nano /etc/nginx/sites-available/vierenuj
# Change: fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;

# Restart PHP-FPM
sudo systemctl restart php*-fpm

# Enable PHP-FPM to start on boot
sudo systemctl enable php*-fpm

# Verify PHP-FPM is running
sudo systemctl status php*-fpm
```

#### Step 6: Update MikroTik Configuration

```bash
# Edit config file
sudo nano /var/www/vierenuj/config/config.php
```

Update these values:

```php
define('MT_SERVER', '192.168.88.1');    // Your MikroTik IP
define('MT_USERNAME', 'your_username'); // Your MikroTik username
define('MT_PASSWORD', 'your_password'); // Your MikroTik password
define('MT_PORT', '8728');              // MikroTik API port
```

Save (Ctrl+O, Enter) and exit (Ctrl+X).

#### Step 7: Configure Firewall (if UFW is enabled)

```bash
# Check if UFW is active
sudo ufw status

# Allow port 8080
sudo ufw allow 8080/tcp comment 'Vierenuj Web Server'

# Reload firewall
sudo ufw reload

# Verify rule was added
sudo ufw status numbered
```

### 🌐 Orange Pi - Network Access

**From Orange Pi itself:**
```
http://localhost:8080
```

**From other devices on network:**

1. Find Orange Pi IP address:
   ```bash
   hostname -I
   # or
   ip addr show
   ```

2. Access from browser:
   ```
   http://ORANGEPI_IP:8080
   ```
   Example: `http://192.168.1.50:8080`

### 📁 Orange Pi - File Permissions Reference

| File Type | Permission | Owner | Description |
|-----------|------------|-------|-------------|
| Directories | 755 | www-data:www-data | Standard directory access |
| PHP files | 644 | www-data:www-data | Readable by web server |
| config.php | 600 | www-data:www-data | Restrictive access for security |
| Shell scripts | 755 | www-data:www-data | Executable permissions |
| JSON files | 644 | www-data:www-data | Readable data files |
| Backup files | 600 | www-data:www-data | Restrictive access |

### 🔄 Orange Pi - Service Management Commands

```bash
# Start services
sudo systemctl start nginx
sudo systemctl start php*-fpm

# Stop services
sudo systemctl stop nginx
sudo systemctl stop php*-fpm

# Restart services
sudo systemctl restart nginx
sudo systemctl restart php*-fpm

# Check service status
sudo systemctl status nginx
sudo systemctl status php*-fpm

# View nginx logs
sudo tail -f /var/log/nginx/vierenuj-error.log
sudo tail -f /var/log/nginx/vierenuj-access.log

# View PHP-FPM logs
sudo tail -f /var/log/php*-fpm.log
```

### 🐛 Orange Pi - Troubleshooting

**Problem: 502 Bad Gateway**
```bash
# Check PHP-FPM is running
sudo systemctl status php*-fpm

# Check socket exists
ls -la /var/run/php/

# Restart both services
sudo systemctl restart php*-fpm nginx
```

**Problem: Permission Denied Errors**
```bash
# Fix ownership
sudo chown -R www-data:www-data /var/www/vierenuj

# Fix permissions
sudo chmod 755 /var/www/vierenuj
sudo chmod 644 /var/www/vierenuj/*.php
sudo chmod 600 /var/www/vierenuj/config/config.php
```

**Problem: PHP files download instead of execute**
```bash
# Verify PHP-FPM is running
sudo systemctl status php*-fpm

# Check nginx PHP configuration
sudo nginx -t

# Verify fastcgi_pass path matches PHP-FPM socket
ls -la /var/run/php/php*-fpm.sock
```

**Problem: Can't access from network**
```bash
# Check nginx is listening on port 8080
sudo netstat -tulpn | grep 8080
# or
sudo ss -tulpn | grep 8080

# Check firewall status
sudo ufw status

# Allow port if blocked
sudo ufw allow 8080/tcp
```

**Problem: MikroTik Connection Fails**
```bash
# Test network connectivity
ping 192.168.88.1  # Replace with your MikroTik IP

# Test API port
nc -zv 192.168.88.1 8728

# Check config file
sudo cat /var/www/vierenuj/config/config.php | grep MT_SERVER
```

### ✅ Orange Pi - Post-Installation Checklist

- [ ] Nginx is running: `sudo systemctl status nginx`
- [ ] PHP-FPM is running: `sudo systemctl status php*-fpm`
- [ ] Can access locally: `curl http://localhost:8080`
- [ ] Firewall allows port 8080: `sudo ufw status`
- [ ] MikroTik credentials configured in config.php
- [ ] File permissions are correct (www-data:www-data)
- [ ] Can login with default credentials (admin/admin)
- [ ] Change default password immediately!

---

## 🔐 DEFAULT CREDENTIALS (Both Platforms)

**Web Interface:**
- Username: `admin`
- Password: `admin`
- **⚠️ CHANGE IMMEDIATELY AFTER FIRST LOGIN!**

**MikroTik Connection:**
- Server: `192.168.88.1` (configured in `web/config/config.php`)
- Username: `admin`
- Password: `CHANGE_ME`
- Port: `8728`

---

## 📂 FOLDER STRUCTURE

```
vierenuj/
├── 📄 CONFIGURE_PATH.bat          ← Double-click to auto-configure!
├── 📄 configure_path.ps1           ← PowerShell auto-config script
├── 📄 SETUP_ON_NEW_PC.md          ← Detailed setup guide
├── 📄 README.md                    ← This file
├── 📄 Vierenuj Webserver v3.exe   ← Main executable
├── 📄 version3.ps1                 ← PowerShell launcher script
├── 📄 jwifi.ico                    ← Application icon
│
├── 📁 nginx/                       ← Nginx web server
│   ├── nginx.exe
│   └── conf/
│       ├── nginx.conf              ← UPDATE THIS ON NEW PC!
│       └── nginx_clean.conf        ← UPDATE THIS ON NEW PC!
│
├── 📁 php_runtime/                 ← PHP runtime environment
│   └── php-cgi.exe
│
└── 📁 web/                         ← Web application files
    ├── index.php
    ├── login.php
    └── config/
        └── config.php              ← MikroTik settings here
```

---

## ✅ PRE-DEPLOYMENT CHECKLIST

Before moving to a new PC, make sure you have:

- [ ] Copied the entire `vierenuj` folder (don't miss any files!)
- [ ] Run `CONFIGURE_PATH.bat` on the new PC
- [ ] Updated MikroTik credentials in `web/config/config.php` (if needed)
- [ ] Checked that port 8080 is available
- [ ] Allowed port 8080 through Windows Firewall (if accessing from network)
- [ ] Tested by opening `http://localhost:8080` in browser

---

## 🆘 NEED HELP?

1. **Read first:** `SETUP_ON_NEW_PC.md` - Detailed setup instructions
2. **Quick fix:** Run `CONFIGURE_PATH.bat` - Solves most path issues
3. **Check logs:** Look in `nginx/logs/error.log` for error messages
4. **Verify config:** Make sure `nginx/conf/nginx.conf` has the correct path

---

## 📊 TECHNICAL SPECIFICATIONS

### System Architecture
| Component | Technology | Details |
|-----------|------------|----------|
| **Web Server** | Nginx (portable) | High-performance, event-driven web server |
| **Backend Language** | PHP 7.4+ | Modern PHP with strong typing and performance |
| **PHP Handler** | PHP-CGI | FastCGI Process Manager for optimal performance |
| **API Communication** | MikroTik RouterOS API | Native RouterOS API (port 8728) |
| **Authentication** | RADIUS (optional) | Port 1812 for centralized authentication |
| **Frontend Framework** | Bootstrap 5.3.3 | Responsive, mobile-first design |
| **JavaScript Library** | jQuery 3.6.1 | AJAX operations and DOM manipulation |
| **Charts & Graphs** | Chart.js 4.4.1 | Beautiful, responsive data visualization |
| **Icons** | Font Awesome 6.5.0 | 1000+ scalable vector icons |

### Network Configuration
| Service | Default Port | Protocol | Description |
|---------|-------------|----------|-------------|
| **Web Interface** | 8080 | HTTP | Main dashboard and admin panel |
| **MikroTik API** | 8728 | TCP | RouterOS API communication |
| **RADIUS Auth** | 1812 | UDP | Authentication server (optional) |
| **RADIUS Accounting** | 1813 | UDP | Accounting server (optional) |

### Supported MikroTik Services
- **PPPoE Server**: Full subscriber management with profiles, IP pools, and secrets
- **Hotspot Server**: Voucher generation, user management, and active session monitoring
- **Firewall**: Dynamic address list management for access control
- **NAT**: Automatic NAT rule creation for expired user redirection
- **System Scripts**: Remote script execution and scheduler management

### System Requirements
| Requirement | Minimum | Recommended |
|-------------|---------|-------------|
| **Operating System** | Windows 7 | Windows 10/11 |
| **RAM** | 2 GB | 4 GB+ |
| **Disk Space** | 500 MB | 1 GB |
| **Processor** | Dual-core 1.5 GHz | Quad-core 2.0 GHz+ |
| **Network** | 100 Mbps Ethernet | 1 Gbps Ethernet |
| **MikroTik RouterOS** | v6.x | v7.x |

### Security Features
- 🔐 **Password Hashing**: Bcrypt with cost factor 10
- 🔒 **Session Management**: 5-minute inactivity timeout
- 🛡️ **Input Validation**: Protection against SQL injection, XSS
- 📝 **Audit Logging**: Comprehensive activity and error logging
- 🔑 **RADIUS Support**: Optional centralized authentication
- 🚫 **Access Control**: Role-based permissions (admin only in v3)

### Performance Features
- ⚡ **Optimized API**: Connection pooling and timeout management
- 💾 **Data Caching**: Dashboard cache for faster load times
- 📡 **Batch Operations**: Bulk subscriber management capabilities
- 🔄 **Auto-refresh**: Configurable real-time data updates
- 📉 **Lazy Loading**: Progressive data loading for large datasets

### Platform Compatibility
- ✅ **Windows 7/8/10/11** (32-bit and 64-bit)
- ✅ **Portable Mode** (USB drives, network shares)
- ✅ **No Installation Required** (self-contained package)
- ✅ **Multi-network Capable** (localhost and LAN access)

---

## 🔄 VERSION HISTORY

**v3.0** (Current)
- Added automatic path configuration tool
- Improved portability
- Enhanced error handling
- Better documentation

---

**Made with ❤️ for easy deployment**

**Last Updated:** October 2025
