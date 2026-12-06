@echo off
title Stop BuildLedger Pro Background Services
echo Stopping BuildLedger Pro server and backup scheduler...
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process -Filter \"Name='php.exe'\" | Where-Object { $_.CommandLine -match 'artisan serve|127\.0\.0\.1:8000|schedule:work' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }"
echo Done. BuildLedger Pro background services stopped.
timeout /t 2 >nul
