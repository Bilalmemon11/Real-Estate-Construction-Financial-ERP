@echo off
setlocal
title BuildLedger Pro - Client Setup (Desktop Icon + Nightly Auto-Backup)

set "SCRIPT_DIR=%~dp0"
if "%SCRIPT_DIR:~-1%"=="\" set "SCRIPT_DIR=%SCRIPT_DIR:~0,-1%"

for %%I in ("%SCRIPT_DIR%\..") do set "APP_DIR=%%~fI"

echo ============================================================
echo   BuildLedger Pro - Client Laptop Setup
echo ============================================================
echo.

echo [1/2] Creating "BuildLedger Pro" Desktop Shortcut...
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ws = New-Object -ComObject WScript.Shell; $desktop = [Environment]::GetFolderPath('Desktop'); $lnkPath = Join-Path $desktop 'BuildLedger Pro.lnk'; $s = $ws.CreateShortcut($lnkPath); $s.TargetPath = 'wscript.exe'; $s.Arguments = '\"' + '%SCRIPT_DIR%\start.vbs' + '\"'; $s.WorkingDirectory = '%APP_DIR%'; $s.IconLocation = '%SCRIPT_DIR%\buildledger.ico,0'; $s.Description = 'Launch BuildLedger Pro Financial ERP (Desktop App Mode)'; $s.Save(); Write-Host ('  -> Shortcut created: ' + $lnkPath)"

echo.
echo [2/2] Registering Automatic Nightly SQLite Backup (11:55 PM Daily)...
schtasks /Create /F /SC DAILY /ST 23:55 /TN "BuildLedger Pro Nightly Backup" /TR "wscript.exe \"%SCRIPT_DIR%\backup-silent.vbs\"" >nul 2>&1
if errorlevel 1 (
    echo   [NOTE] Could not register Windows Task Scheduler automatically.
    echo          Daily backups will still run automatically whenever the app is opened!
) else (
    echo   -> Scheduled task registered: "BuildLedger Pro Nightly Backup" at 11:55 PM daily.
)

echo.
echo ============================================================
echo   [OK] Setup Complete!
echo   Double-click "BuildLedger Pro" on the Desktop to launch.
echo   Closing the window (X) automatically stops the local server.
echo ============================================================
pause
