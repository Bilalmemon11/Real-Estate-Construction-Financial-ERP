@echo off
setlocal
title BuildLedger Pro - Desktop App Launcher

:: Delegate to start.vbs for clean Desktop App Mode + Auto-Stop on Window Close
wscript.exe "%~dp0start.vbs"
exit /b 0
