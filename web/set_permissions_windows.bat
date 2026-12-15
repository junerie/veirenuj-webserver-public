@echo off
REM Set permissions for VIERENUJ web application on Windows
REM This is for development environment - actual deployment should use the Linux script

echo Setting permissions for VIERENUJ web application on Windows...
echo.

REM Set read and execute permissions for directories
echo Setting directory permissions...
icacls ".\web server" /grant Users:(OI)(CI)(RX) /T /C
icacls ".\web server\*" /grant Users:(OI)(CI)(RX) /T /C

REM Set read permissions for most files
echo Setting file permissions...
icacls ".\web server\*.php" /grant Users:(R) /T /C
icacls ".\web server\*.js" /grant Users:(R) /T /C
icacls ".\web server\*.css" /grant Users:(R) /T /C
icacls ".\web server\*.json" /grant Users:(R) /T /C
icacls ".\web server\*.ini" /grant Users:(R) /T /C

REM Set execute permissions for script files
echo Setting execute permissions for scripts...
icacls ".\web server\lib\*.bat" /grant Users:(RX) /T /C
icacls ".\web server\lib\*.sh" /grant Users:(RX) /T /C
icacls ".\web server\lib\*.py" /grant Users:(RX) /T /C

REM Set more restrictive permissions for configuration files
echo Setting restrictive permissions for configuration files...
icacls ".\web server\config\config.php" /grant Users:(R) /C
icacls ".\web server\config\*.json" /grant Users:(R) /C
icacls ".\web server\config\*.ini" /grant Users:(R) /C

echo.
echo Permission setting completed!
echo Note: For production deployment on Orange Pi Ubuntu, use the set_permissions.sh script instead.
pause