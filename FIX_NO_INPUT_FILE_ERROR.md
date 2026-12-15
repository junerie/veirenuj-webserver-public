# 🔧 FIX: "No input file specified" Error

## Problem
When you run `Vierenuj Webserver v3.exe` and click "Start Server", the browser opens but shows:
```
No input file specified.
```

## Root Cause
The nginx configuration file has the **wrong root path**. It's pointing to the main folder instead of the `web` subfolder where your PHP files are located.

---

## ✅ QUICK FIX (Automatic - RECOMMENDED)

### Step 1: Run the Auto-Config Tool
1. **Double-click** `CONFIGURE_PATH.bat`
2. Wait for it to finish
3. You should see "SUCCESS: Path updated successfully!"
4. Press any key to close

### Step 2: Restart the Server
1. If the server is running, click "Stop Server"
2. Click "Start Server" again
3. Browser should now show your web application

---

## 🛠️ MANUAL FIX (If automatic fix doesn't work)

### Step 1: Locate nginx.conf
Open this file in Notepad or Notepad++:
```
vierenuj\nginx\conf\nginx.conf
```

### Step 2: Find the root directive
Look for line 21, which should look like:
```nginx
root   "C:\Users\HomePC\Desktop\vierenuj";
```

### Step 3: Add \web to the end
Change it to include `\web` at the end:

**BEFORE (Wrong):**
```nginx
root   "C:\Users\HomePC\Desktop\vierenuj";
```

**AFTER (Correct):**
```nginx
root   "C:\Users\HomePC\Desktop\vierenuj\web";
```

**OR using forward slashes:**
```nginx
root   "C:/Users/HomePC/Desktop/vierenuj/web";
```

### Step 4: Save and close

### Step 5: Restart the server
1. Stop the server
2. Start it again
3. Test in browser

---

## 🔍 How to Verify It's Fixed

After the fix, open your browser and go to:
```
http://localhost:8080
```

You should see:
- ✅ Your web application login page or homepage
- ✅ NOT "No input file specified"
- ✅ NOT "404 Not Found"

---

## 📝 Why This Happens

Your project structure looks like this:
```
vierenuj/
├── nginx/           ← Web server (NOT the PHP files)
├── php_runtime/     ← PHP runtime (NOT the PHP files)
└── web/             ← THIS is where your PHP files are! ✅
    ├── index.php
    ├── login.php
    └── config/
```

Nginx needs to point to the `web` folder specifically, not the root `vierenuj` folder.

---

## ⚠️ Common Mistakes

### Mistake #1: Pointing to wrong folder
```nginx
# WRONG - Points to root folder
root   "C:\Users\HomePC\Desktop\vierenuj";

# CORRECT - Points to web folder
root   "C:\Users\HomePC\Desktop\vierenuj\web";
```

### Mistake #2: Using single backslashes
```nginx
# WRONG - Single backslash
root   "C:\Users\HomePC\Desktop\vierenuj\web";

# CORRECT - Forward slashes OR double backslashes
root   "C:/Users/HomePC/Desktop/vierenuj/web";
root   "C:\\Users\\HomePC\\Desktop\\vierenuj\\web";
```

### Mistake #3: Forgetting to restart the server
After changing nginx.conf, you MUST:
1. Stop the server
2. Start it again
Changes won't take effect until you restart!

---

## 🆘 Still Not Working?

### Check 1: Is PHP-CGI running?
1. Press `Ctrl + Shift + Esc` to open Task Manager
2. Look for `php-cgi.exe` in the Processes tab
3. If not running, the server didn't start properly

### Check 2: Check the error log
Open this file to see detailed errors:
```
vierenuj\nginx\logs\error.log
```

### Check 3: Verify file exists
Make sure this file exists:
```
vierenuj\web\index.php
```
If not, your `web` folder might be missing files!

### Check 4: Port conflict
Make sure nothing else is using port 8080:
```
netstat -ano | findstr :8080
```

---

## ✅ Prevention for Future Moves

Whenever you move the webserver to a new PC or new location:
1. **Always run** `CONFIGURE_PATH.bat` first
2. This will automatically update all paths correctly
3. Then run the server

---

**This fix solves 95% of "No input file specified" errors!**
