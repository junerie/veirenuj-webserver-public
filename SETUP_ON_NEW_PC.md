# VIERENUJ WEBSERVER - Setup Guide for New PC/Laptop

## ⚠️ CRITICAL ISSUES WHEN MOVING TO ANOTHER COMPUTER

When you transfer this webserver to another PC or laptop, the following files contain **HARDCODED PATHS** that MUST be updated:

### 1. **NGINX CONFIGURATION FILES** (MOST IMPORTANT!)

**Files to Update:**
- `nginx/conf/nginx.conf` - Line 21
- `nginx/conf/nginx_clean.conf` - Line 14

**Current Hardcoded Path:**
```
root   "C:\Users\HomePC\Desktop\vierenuj\web";
```

**⚠️ IMPORTANT:** The path MUST point to the `web` folder (not the root vierenuj folder)!

**What You MUST Change:**
Replace with the NEW folder path where you placed the webserver on the new PC.
**⚠️ CRITICAL:** The path must end with `\web` because that's where the PHP files are located!

**Example:**
If you copy to `D:\MyProjects\vierenuj`, change line 21 in `nginx.conf` to:
```
root   "D:/MyProjects/vierenuj/web";
```

---

## 📋 STEP-BY-STEP SETUP ON NEW PC

### Step 1: Copy the Entire Folder
1. Copy the entire `vierenuj` folder to your new PC
2. You can place it anywhere (Desktop, Documents, D:\ drive, etc.)
3. **Remember the full path** where you placed it

### Step 2: Update NGINX Configuration
1. Open `nginx/conf/nginx.conf` in a text editor (Notepad++)
2. Find line 21: `root   "C:\Users\HomePC\Desktop\vierenuj\web";`
3. Replace it with your new path (MUST end with `/web` or `\\web`)
4. **IMPORTANT:** Use forward slashes `/` OR double backslashes `\\`
   - ✅ Correct: `"D:/MyProjects/vierenuj/web"`
   - ✅ Correct: `"D:\\MyProjects\\vierenuj\\web"`
   - ❌ Wrong: `"D:\MyProjects\vierenuj"` (missing \web at the end)
   - ❌ Wrong: `"D:\MyProjects\vierenuj\web"` (single backslash will cause errors)

5. Save the file

6. Do the same for `nginx/conf/nginx_clean.conf` (line 14)

### Step 3: Update MikroTik Settings (If Applicable)
Open `web/config/config.php` and update:
```php
define('MT_SERVER', '192.168.88.1');      // Change to your MikroTik IP
define('MT_USERNAME', 'admin');         // Change to your MikroTik username
define('MT_PASSWORD', 'CHANGE_ME'); // Change to your MikroTik password
define('RADIUS_SERVER', '192.168.88.1');  // Change to your RADIUS server IP
```

### Step 4: Check Port Availability
The server runs on **Port 8080** by default.
- Make sure port 8080 is not being used by another program
- To change the port, edit line 12 in `nginx/conf/nginx.conf`:
  ```
  listen       8080;  # Change to your desired port
  ```
- Also update line 17 in `version3.ps1`:
  ```powershell
  $Port = 8080  # Change to match nginx port
  ```

### Step 5: Windows Firewall (If Needed)
If you can't access the server from other devices:
1. Open Windows Defender Firewall
2. Click "Advanced Settings"
3. Click "Inbound Rules" → "New Rule"
4. Select "Port" → Next
5. Select "TCP" and enter "8080" → Next
6. Select "Allow the connection" → Next
7. Check all profiles (Domain, Private, Public) → Next
8. Name it "Vierenuj Webserver" → Finish

### Step 6: Run the Server
1. Double-click `Vierenuj Webserver v3.exe`
2. Click "Start Server"
3. Browser should open automatically to `http://localhost:8080`

---

## 🔧 CONFIGURATION CHECKLIST

Before running on a new PC, verify:

- [ ] Updated `nginx/conf/nginx.conf` with correct path (line 21)
- [ ] Updated `nginx/conf/nginx_clean.conf` with correct path (line 14)
- [ ] Updated MikroTik credentials in `web/config/config.php` (if needed)
- [ ] Port 8080 is available (or changed to another port)
- [ ] Windows Firewall allows port 8080 (if accessing from other devices)
- [ ] All files and folders are in the same relative structure

---

## 🐛 COMMON PROBLEMS & SOLUTIONS

### Problem 1: "404 Not Found" or "No input file specified"
**Cause:** Wrong path in nginx.conf OR path doesn't point to the `web` folder
**Solution:** 
- Make sure the `root` path in `nginx/conf/nginx.conf` ends with `/web`
- Correct: `"C:/path/to/vierenuj/web"`
- Wrong: `"C:/path/to/vierenuj"` (missing /web)

### Problem 2: Server won't start
**Cause:** Port 8080 already in use
**Solution:** 
- Close other programs using port 8080
- OR change to another port (see Step 4)

### Problem 3: "PHP-CGI failed to start"
**Cause:** PHP runtime missing or corrupted
**Solution:** 
- Make sure `php_runtime` folder is complete
- Re-copy the entire folder from backup

### Problem 4: Can't access from other devices on network
**Cause:** Windows Firewall blocking port 8080
**Solution:** Follow Step 5 to add firewall rule

### Problem 5: Database/Config errors
**Cause:** File permissions or wrong config
**Solution:** 
- Run as Administrator
- Check `web/config/config.php` for correct settings

---

## 📁 REQUIRED FOLDER STRUCTURE

Your vierenuj folder MUST have this structure:
```
vierenuj/
├── nginx/
│   ├── conf/
│   │   ├── nginx.conf          ← UPDATE THIS!
│   │   └── nginx_clean.conf    ← UPDATE THIS!
│   ├── nginx.exe
│   └── ...
├── php_runtime/
│   ├── php-cgi.exe
│   └── ...
├── web/
│   ├── config/
│   │   └── config.php          ← UPDATE MIKROTIK SETTINGS
│   ├── index.php
│   └── ...
├── version3.ps1
├── Vierenuj Webserver v3.exe
└── jwifi.ico
```

---

## 🔐 SECURITY NOTES

1. **Config Files:** The `web/config/config.php` contains MikroTik credentials. Keep it secure!
2. **Default Admin Password:** Username: `admin`, Password: `admin`
   - **CHANGE THIS IMMEDIATELY** after first login!
3. **Network Access:** If exposing to the internet, use strong passwords and HTTPS

---

## 📞 QUICK REFERENCE

| Item | Value |
|------|-------|
| Default Port | 8080 |
| Default URL | http://localhost:8080 |
| Admin Username | admin |
| Admin Password | admin (CHANGE THIS!) |
| MikroTik Port | 8728 |
| RADIUS Port | 1812 |

---

## ✅ POST-SETUP VERIFICATION

After setup, verify these URLs work:
1. `http://localhost:8080` - Should show main page
2. `http://localhost:8080/login.php` - Should show login page
3. Check that MikroTik connection works (test from the web interface)

---

**Last Updated:** October 2025
**Version:** 3.0
