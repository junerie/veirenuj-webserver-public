#!/bin/bash

# Setup script for NodeMCU restart cron job on Orange Pi Ubuntu
# Creates a cron job to restart NodeMCU devices every 30 minutes
# Author: Junerie N. Vicoy

# Define paths
SCRIPT_DIR="/var/www/veiren/web/lib"
RESTART_SCRIPT="$SCRIPT_DIR/restart_nodemcu.sh"
CRON_JOB="*/30 * * * * $RESTART_SCRIPT"

# Function to log messages
log_message() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') - $1"
}

# Make the restart script executable
if [ -f "$RESTART_SCRIPT" ]; then
    chmod +x "$RESTART_SCRIPT"
    log_message "Made restart script executable: $RESTART_SCRIPT"
else
    log_message "ERROR: Restart script not found at $RESTART_SCRIPT"
    exit 1
fi

# Check if cron job already exists
if crontab -l 2>/dev/null | grep -F "$RESTART_SCRIPT" > /dev/null; then
    log_message "Cron job already exists. Updating..."
    # Remove existing entry
    (crontab -l 2>/dev/null | grep -v -F "$RESTART_SCRIPT"; echo "$CRON_JOB") | crontab -
else
    # Add new cron job
    (crontab -l 2>/dev/null; echo "$CRON_JOB") | crontab -
fi

log_message "Cron job added successfully: $CRON_JOB"
log_message "NodeMCU devices will be restarted every 30 minutes"
log_message "To view cron jobs, run: crontab -l"
log_message "To view logs, check: $SCRIPT_DIR/nodemcu_restart.log"