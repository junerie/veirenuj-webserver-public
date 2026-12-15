#!/bin/bash

# NodeMCU Restart Script for Orange Pi Ubuntu
# Restarts all enabled NodeMCU devices every 30 minutes
# Author: Junerie N. Vicoy

# Define paths
SCRIPT_DIR="/var/www/veiren/web/lib"
PHP_SCRIPT="$SCRIPT_DIR/nodemcu_restart.php"
LOG_FILE="$SCRIPT_DIR/nodemcu_restart.log"

# Function to log messages
log_message() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') - $1" >> "$LOG_FILE"
}

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    log_message "ERROR: PHP is not installed or not in PATH"
    exit 1
fi

# Check if the PHP script exists
if [ ! -f "$PHP_SCRIPT" ]; then
    log_message "ERROR: NodeMCU restart PHP script not found at $PHP_SCRIPT"
    exit 1
fi

# Execute the PHP script
log_message "Starting NodeMCU restart process"
php "$PHP_SCRIPT" >> "$LOG_FILE" 2>&1

# Check exit status
if [ $? -eq 0 ]; then
    log_message "NodeMCU restart process completed successfully"
else
    log_message "NodeMCU restart process failed"
fi