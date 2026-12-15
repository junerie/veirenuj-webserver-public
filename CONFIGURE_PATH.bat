@echo off
REM VIERENUJ WEBSERVER - Quick Path Configuration
REM Double-click this file to automatically configure paths for your current location

echo ========================================
echo VIERENUJ WEBSERVER - Auto Configuration
echo ========================================
echo.
echo This will automatically update the nginx configuration
echo with the correct path for this computer.
echo.
pause

PowerShell.exe -ExecutionPolicy Bypass -File "%~dp0configure_path.ps1"

pause
