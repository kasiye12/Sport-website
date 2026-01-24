@echo off
echo Starting Laravel Sports Sync Scheduler...
echo ========================================
echo Press Ctrl+C to stop
echo.

:loop
echo [%date% %time%] Running scheduled tasks...
php artisan schedule:run
echo [%date% %time%] Waiting 60 seconds...
timeout /t 60 /nobreak > nul
goto loop