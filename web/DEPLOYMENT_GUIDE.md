# VIERENUJ Web Application Deployment Guide

## For Orange Pi Zero 3 with Ubuntu

### Prerequisites
- Orange Pi Zero 3 with Ubuntu installed
- Nginx web server
- PHP 7.4 or higher
- PHP-CGI enabled
- Required PHP extensions (curl, json, radius, etc.)

### Deployment Steps

1. **Copy Files to Target Directory**
   ```bash
   # Assuming source files are in /home/orangepi/vieren
   sudo cp -r /home/orangepi/vieren/* /var/www/veiren/
   ```

2. **Set Proper Permissions**
   ```bash
   # Make the permission script executable
   sudo chmod +x /var/www/veiren/web\ server/set_permissions.sh
   
   # Run the permission setting script
   sudo /var/www/veiren/web\ server/set_permissions.sh
   ```

3. **Configure Web Server**
   - Ensure Nginx is configured to serve files from `/var/www/veiren`
   - Configure PHP-CGI to handle PHP files

4. **Update Configuration**
   - Edit `/var/www/veiren/web server/config/config.php` with correct MikroTik credentials
   - Update other settings as needed

5. **Test Installation**
   - Access the web interface through a browser
   - Verify all functionality works correctly

### Directory Structure After Deployment
```
/var/www/veiren/
├── hostspot portal/
├── ppp expired portal/
├── web server/
│   ├── api/
│   ├── config/
│   ├── data/
│   ├── lib/
│   ├── src/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── password_reset.php
│   ├── settings.php
│   ├── set_permissions.sh          # Permission setting script
│   └── PERMISSIONS_README.md       # Permission documentation
└── version3.ps1
```

### File Permissions Summary

| File Type | Permission | Owner | Description |
|-----------|------------|-------|-------------|
| Directories | 755 | www-data:www-data | Standard directory access |
| PHP files | 644 | www-data:www-data | Readable by web server |
| Configuration files | 600 | www-data:www-data | Restrictive access for security |
| Script files (.bat, .sh, .py) | 755 | www-data:www-data | Executable permissions |
| JSON data files | 644 | www-data:www-data | Readable data files |
| Backup files | 600 | www-data:www-data | Restrictive access |

### Troubleshooting

1. **Permission Denied Errors**
   - Verify www-data ownership: `ls -la /var/www/veiren/`
   - Run the permission script again

2. **PHP Files Not Executing**
   - Check PHP-CGI configuration
   - Verify PHP file permissions (should be 644)

3. **Configuration File Access Issues**
   - Ensure config.php has 600 permissions
   - Check that www-data owns the file

### Security Notes

1. **Configuration Files**
   - config.php contains sensitive credentials
   - Should have restrictive 600 permissions
   - Never expose to public web access

2. **Backup Files**
   - May contain sensitive data
   - Keep with restrictive permissions
   - Regular cleanup of old backups recommended

3. **Script Files**
   - Ensure only authorized users can modify
   - Regular audit of script contents recommended

### Maintenance

1. **Regular Permission Checks**
   - Periodically verify file permissions
   - Run permission script after updates

2. **Backup Strategy**
   - Regular backups of config.php
   - Store backups securely with restrictive permissions

3. **Updates**
   - When updating files, temporarily change ownership for file operations
   - Restore proper ownership and permissions after updates