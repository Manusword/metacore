@echo off
title Stop Metalcore Telegram Bot Worker
if exist "c:\xampp\htdocs\class\metalcore\uploads\telegram_ai\bot_worker.pid" (
    set /p BOTPID=<"c:\xampp\htdocs\class\metalcore\uploads\telegram_ai\bot_worker.pid"
    taskkill /F /PID %BOTPID% >nul 2>&1
    del /Q "c:\xampp\htdocs\class\metalcore\uploads\telegram_ai\bot_worker.pid" >nul 2>&1
    echo Metalcore Telegram Bot (PID %BOTPID%) stopped!
) else (
    echo No running Telegram Bot PID file found.
)
pause
