# NodeMCU Auto Restart Setup Guide

This guide explains how to set up automatic restart of NodeMCU every 30 minutes using Windows Task Scheduler.

## Files Created

1. `nodemcu_restart.php` - PHP script that sends HTTP POST request to restart NodeMCU
2. `restart_nodemcu.bat` - Batch file to execute the PHP script

## Prerequisites

- PHP must be installed and accessible via command line
- The web server must be able to make HTTP requests to the NodeMCU at 192.168.88.200

## Setting up Windows Task Scheduler

### Method 1: Using Command Line (Recommended)

Open Command Prompt as Administrator and run:

```cmd
schtasks /create /tn "NodeMCU Restart" /tr "c:\Users\Windows 10 Lite\Desktop\vierenuj\vierenuj\web server\lib\restart_nodemcu.bat" /sc minute /mo 30 /ru SYSTEM
```

### Method 2: Using Task Scheduler GUI

1. Open Task Scheduler (taskschd.msc)
2. Click "Create Basic Task" in the Actions panel
3. Enter name: "NodeMCU Restart"
4. Select "Daily" for the trigger (we'll modify this)
5. Set start time (any time)
6. Select "Start a program" as the action
7. Browse to and select: `c:\Users\Windows 10 Lite\Desktop\vierenuj\vierenuj\web server\lib\restart_nodemcu.bat`
8. Check "Open the Properties dialog..." and click Finish
9. In the Properties dialog:
   - Go to the "Triggers" tab
   - Edit the trigger
   - Change "Daily" to "Repeat task every:" and select "30 minutes"
   - Set "for a duration of" to "Indefinitely"
   - Click OK
10. Click OK to save the task

## Testing the Setup

To test if the setup works:

1. Open Command Prompt
2. Navigate to the lib directory:
   ```
   cd c:\Users\Windows 10 Lite\Desktop\vierenuj\vierenuj\web server\lib
   ```
3. Run the batch file manually:
   ```
   restart_nodemcu.bat
   ```

## Monitoring

The script will log execution times to `nodemcu_restart.log` in the same directory.

## Troubleshooting

1. If the script fails, check:
   - PHP installation and path in the batch file
   - Network connectivity to 192.168.88.200
   - Correct X-TOKEN in the PHP script
   - Firewall settings

2. To manually run the PHP script for debugging:
   ```
   php nodemcu_restart.php
   ```

3. To check the task status:
   ```
   schtasks /query /tn "NodeMCU Restart"
   ```

4. To delete the task if needed:
   ```
   schtasks /delete /tn "NodeMCU Restart"
   ```