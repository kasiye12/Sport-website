@echo off
echo Select an option:
echo 1. Test API connection
echo 2. Sync live matches
echo 3. Sync today's matches
echo 4. Full sync
echo 5. Start scheduler
echo 6. Exit

set /p choice="Enter choice (1-6): "

if "%choice%"=="1" goto testapi
if "%choice%"=="2" goto live
if "%choice%"=="3" goto today
if "%choice%"=="4" goto full
if "%choice%"=="5" goto scheduler
if "%choice%"=="6" exit

:testapi
php artisan sports:sync --sport=soccer --debug --timeout=10
pause
goto :eof

:live
php artisan sports:sync --sport=soccer --live --no-wait
pause
goto :eof

:today
php artisan sports:sync --sport=soccer --today --debug
pause
goto :eof

:full
php artisan sports:sync --sport=soccer --full --debug
pause
goto :eof

:scheduler
php artisan schedule:work
pause
goto :eof