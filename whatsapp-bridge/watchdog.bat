@echo off
title LMPath WhatsApp Bridge Watchdog
cd /d "%~dp0"
:loop
node server.js >> "%~dp0bridge.log" 2>&1
timeout /t 3 /nobreak >nul
goto loop
