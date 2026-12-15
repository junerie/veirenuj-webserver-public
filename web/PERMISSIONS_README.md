# VIERENUJ Web Application Permissions Guide

## For Orange Pi Ubuntu Deployment

This document explains the proper file permissions for deploying the VIERENUJ web application on Orange Pi Ubuntu systems.

## Directory Structure

The application should be deployed to:
```
/var/www/veiren/
```

## Permission Requirements

### General File Permissions
- **Directories**: 755 (rwxr-xr-x)
- **Regular files**: 644 (rw-r--r--)
- **Owner**: www-data:www-data

### Special Files Requiring Different Permissions

#### Configuration Files (More Restrictive)
- **Config files**: 600 (rw-------)
  - `/var/www/veiren/web server/config/config.php`
  - `/var/www/veiren/web server/config/*.json`
  - `/var/www/veiren/web server/config/*.ini`

#### Executable Scripts
- **Batch files**: 755 (rwxr-xr-x)
  - All `.bat` files in `/var/www/veiren/web server/lib/`
- **Shell scripts**: 755 (rwxr-xr-x)
  - All `.sh` files in `/var/www/veiren/web server/lib/`
- **Python scripts**: 755 (rwxr-xr-x)
  - All `.py` files in `/var/www/veiren/web server/lib/`

#### Backup Files
- **PHP backup files**: 600 (rw-------)
  - `/var/www/veiren/web server/config/config.php.backup.*`
- **Sales data files**: 644 (rw-r--r--)
  - `/var/www/veiren/web server/data/sales_backup/*.json`

## Setting Permissions

You can use the provided `set_permissions.sh` script to automatically set all permissions:

```bash
cd /var/www/veiren
sudo chmod +x set_permissions.sh
sudo ./set_permissions.sh
```

## Security Notes

1. Configuration files contain sensitive information and should have restrictive permissions (600)
2. The web server process (www-data) must own all files and directories
3. Executable scripts need execute permissions (755) to function properly
4. Regular PHP files should have standard read permissions (644)

## Troubleshooting

If you encounter permission errors:

1. Check that www-data owns all files:
   ```bash
   ls -la /var/www/veiren/
   ```

2. Verify directory permissions:
   ```bash
   find /var/www/veiren -type d -exec ls -ld {} \;
   ```

3. Check for specific file permission issues:
   ```bash
   find /var/www/veiren -type f -name "*.php" -exec ls -l {} \;
   ```

## WinSCP Deployment Workflow

When using WinSCP for deployment:

1. Temporarily set ownership to your user (e.g., orangepi) with 755/644 permissions for ease of upload
2. Upload/modify files as needed
3. Revert ownership to www-data and restore secure permissions after completion
4. Run the set_permissions.sh script to ensure all permissions are correct