@echo off
echo Starting Laravel Scheduler...
cd C:\Users\KT\Documents\sports-website

:loop
php artisan schedule:run
timeout /t 60 /nobreak > nul
goto loop
