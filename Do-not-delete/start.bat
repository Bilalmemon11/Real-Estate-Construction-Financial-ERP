@echo off
setlocal EnableDelayedExpansion
title BuildLedger Pro - Launcher

:: Resolve project root (parent of Do-not-delete)
for %%I in ("%~dp0..") do set "APP_DIR=%%~fI"
set "APP_URL=http://127.0.0.1:8000"

:: Locate PHP executable
set "PHP_EXE="
if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "D:\xampp\php\php.exe" set "PHP_EXE=D:\xampp\php\php.exe"
if not defined PHP_EXE (
    for /f "delims=" %%P in ('where php 2^>nul') do (
        if not defined PHP_EXE set "PHP_EXE=%%P"
    )
)

if not defined PHP_EXE (
    echo [ERROR] PHP was not found. Please install XAMPP or add PHP to PATH.
    pause
    exit /b 1
)

cd /d "%APP_DIR%"

:: Ensure daily SQLite backup exists for today
"%PHP_EXE%" artisan db:backup --if-missing-today >nul 2>&1

:: Check if Laravel server is already listening on port 8000
netstat -ano | findstr /R /C:":8000 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    start "BuildLedger Server" /MIN "%PHP_EXE%" artisan serve --host=127.0.0.1 --port=8000
)

:: Ensure Laravel nightly backup scheduler is running in background
wmic process where "name='php.exe' and commandline like '%%schedule:work%%'" get ProcessId 2>nul | findstr /R "[0-9]" >nul 2>&1
if errorlevel 1 (
    start "BuildLedger Backup Scheduler" /MIN "%PHP_EXE%" artisan schedule:work
)

:: Wait up to 8 seconds for the server to start listening
for /L %%i in (1,1,16) do (
    netstat -ano | findstr /R /C:":8000 .*LISTENING" >nul 2>&1
    if not errorlevel 1 goto :OPEN_BROWSER
    timeout /t 1 /nobreak >nul
)

:OPEN_BROWSER
start "" "%APP_URL%"
exit /b 0
