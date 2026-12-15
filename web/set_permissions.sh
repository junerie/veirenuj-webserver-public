#!/bin/bash

# Set proper permissions for VIERENUJ web application on Orange Pi Ubuntu
# This script should be run after deploying files to /var/www/veiren

echo "Setting permissions for VIERENUJ web application..."

# Set ownership to www-data for web server access
echo "Setting ownership to www-data:www-data..."
sudo chown -R www-data:www-data /var/www/veiren

# Set directory permissions to 755
echo "Setting directory permissions to 755..."
find /var/www/veiren -type d -exec sudo chmod 755 {} \;

# Set file permissions to 644
echo "Setting file permissions to 644..."
find /var/www/veiren -type f -exec sudo chmod 644 {} \;

# Special permissions for executable files
echo "Setting executable permissions for scripts..."
sudo chmod 755 /var/www/veiren/web/lib/*.sh
sudo chmod 755 /var/www/veiren/web/lib/*.py
sudo chmod 755 /var/www/veiren/web/lib/restart_nodemcu.sh
sudo chmod 755 /var/www/veiren/web/lib/setup_nodemcu_cron.sh
sudo chmod 755 /var/www/veiren/web/lib/user_activity_analyzer.py

# Special permissions for configuration files (more restrictive)
echo "Setting restrictive permissions for configuration files..."
sudo chmod 600 /var/www/veiren/web/config/config.php
sudo chmod 600 /var/www/veiren/web/config/*.json
sudo chmod 600 /var/www/veiren/web/config/*.ini

# Special permissions for backup files
echo "Setting permissions for backup files..."
sudo chmod 600 /var/www/veiren/web/config/config.php.backup.*
sudo chmod 644 /var/www/veiren/web/data/sales_backup/*.json

# Special permissions for API files
echo "Setting permissions for API files..."
sudo chmod 644 /var/www/veiren/web/api/*.php

echo "Permission setting completed!"
echo "Note: If you encounter permission issues, you may need to adjust based on your specific setup."