# VIERENUJ WEBSERVER - Automatic Path Configuration Script
# This script automatically updates the nginx configuration with the correct path
# Run this script whenever you move the webserver to a new location

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "VIERENUJ WEBSERVER - Path Auto-Config" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Get the current directory where the script is located
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Definition
if (-not $ScriptDir) { 
    $ScriptDir = [System.IO.Directory]::GetCurrentDirectory() 
}

Write-Host "Detected installation path:" -ForegroundColor Yellow
Write-Host "  $ScriptDir" -ForegroundColor Green
Write-Host ""

# Define configuration files to update
$NginxConfigFile = Join-Path $ScriptDir "nginx\conf\nginx.conf"
$NginxCleanConfigFile = Join-Path $ScriptDir "nginx\conf\nginx_clean.conf"

# Check if files exist
if (-not (Test-Path $NginxConfigFile)) {
    Write-Host "ERROR: nginx.conf not found at:" -ForegroundColor Red
    Write-Host "  $NginxConfigFile" -ForegroundColor Red
    Write-Host ""
    Write-Host "Press any key to exit..."
    $null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
    exit 1
}

# Function to update nginx config file
function Update-NginxConfig {
    param(
        [string]$ConfigFile,
        [string]$NewPath
    )
    
    Write-Host "Updating: $ConfigFile" -ForegroundColor Yellow
    
    try {
        # Read the config file
        $content = Get-Content $ConfigFile -Raw
        
        # Replace the root path using regex
        # This will match any path in the format: root   "ANY_PATH";
        $pattern = 'root\s+"[^"]+";'
        $replacement = "root   `"$NewPath`";"
        
        $newContent = $content -replace $pattern, $replacement
        
        # Check if replacement was made
        if ($content -eq $newContent) {
            Write-Host "  WARNING: No 'root' directive found or already up-to-date" -ForegroundColor Yellow
        } else {
            # Write back to file
            Set-Content -Path $ConfigFile -Value $newContent -NoNewline
            Write-Host "  SUCCESS: Path updated successfully!" -ForegroundColor Green
        }
        
        return $true
    }
    catch {
        Write-Host "  ERROR: Failed to update file - $($_.Exception.Message)" -ForegroundColor Red
        return $false
    }
}

# Convert path to forward slashes (nginx prefers this)
$NginxPath = $ScriptDir -replace '\\', '/'
# Add /web subdirectory since that's where the PHP files are located
$NginxPath = $NginxPath + "/web"

Write-Host "Updating nginx configuration files..." -ForegroundColor Cyan
Write-Host ""

# Update nginx.conf
$result1 = Update-NginxConfig -ConfigFile $NginxConfigFile -NewPath $NginxPath
Write-Host ""

# Update nginx_clean.conf if it exists
if (Test-Path $NginxCleanConfigFile) {
    $result2 = Update-NginxConfig -ConfigFile $NginxCleanConfigFile -NewPath $NginxPath
    Write-Host ""
} else {
    Write-Host "Note: nginx_clean.conf not found (optional file)" -ForegroundColor Gray
    Write-Host ""
    $result2 = $true
}

# Summary
Write-Host "========================================" -ForegroundColor Cyan
if ($result1 -and $result2) {
    Write-Host "Configuration Update: COMPLETED" -ForegroundColor Green
    Write-Host ""
    Write-Host "Your webserver is now configured for:" -ForegroundColor Green
    Write-Host "  $ScriptDir" -ForegroundColor White
    Write-Host ""
    Write-Host "You can now run 'Vierenuj Webserver v3.exe'" -ForegroundColor Yellow
} else {
    Write-Host "Configuration Update: FAILED" -ForegroundColor Red
    Write-Host "Please check the errors above and try again." -ForegroundColor Red
}
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Press any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
