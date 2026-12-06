@echo off
setlocal
title BuildLedger Pro - Desktop Shortcut Installer

set "SCRIPT_DIR=%~dp0"
if "%SCRIPT_DIR:~-1%"=="\" set "SCRIPT_DIR=%SCRIPT_DIR:~0,-1%"

for %%I in ("%SCRIPT_DIR%\..") do set "APP_DIR=%%~fI"

echo Creating "BuildLedger Pro" shortcut on Desktop...
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ws = New-Object -ComObject WScript.Shell; $desktop = [Environment]::GetFolderPath('Desktop'); $lnkPath = Join-Path $desktop 'BuildLedger Pro.lnk'; $s = $ws.CreateShortcut($lnkPath); $s.TargetPath = 'wscript.exe'; $s.Arguments = '\"' + '%SCRIPT_DIR%\start.vbs' + '\"'; $s.WorkingDirectory = '%APP_DIR%'; $s.IconLocation = '%SCRIPT_DIR%\buildledger.ico,0'; $s.Description = 'Launch BuildLedger Pro Financial ERP'; $s.Save(); Write-Host ('Shortcut created: ' + $lnkPath)"

echo.
echo [OK] Desktop shortcut is ready! Your client can now double-click "BuildLedger Pro" on the Desktop.
pause
