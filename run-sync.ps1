# run-sync.ps1 - PowerShell script for sports sync

Write-Host "Sports Website Sync Manager" -ForegroundColor Green
Write-Host "==============================" -ForegroundColor Yellow

function Show-Menu {
    Clear-Host
    Write-Host "==============================" -ForegroundColor Yellow
    Write-Host "   SPORTS SYNC MANAGER" -ForegroundColor Green
    Write-Host "==============================" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "1. Test API Connection" -ForegroundColor Cyan
    Write-Host "2. Sync Live Matches Only" -ForegroundColor Cyan
    Write-Host "3. Sync Today's Matches" -ForegroundColor Cyan
    Write-Host "4. Full Sync with Standings" -ForegroundColor Cyan
    Write-Host "5. Start Live Scheduler" -ForegroundColor Cyan
    Write-Host "6. Clear All Caches" -ForegroundColor Cyan
    Write-Host "7. Exit" -ForegroundColor Red
    Write-Host ""
}

function Test-Api {
    Write-Host "Testing API connection..." -ForegroundColor Yellow
    php artisan sports:sync --sport=soccer --debug --timeout=10
    Pause
}

function Sync-Live {
    Write-Host "Syncing live matches..." -ForegroundColor Yellow
    php artisan sports:sync --sport=soccer --live --no-wait
    Pause
}

function Sync-Today {
    Write-Host "Syncing today's matches..." -ForegroundColor Yellow
    php artisan sports:sync --sport=soccer --today --debug
    Pause
}

function Sync-Full {
    Write-Host "Running full sync..." -ForegroundColor Yellow
    php artisan sports:sync --sport=soccer --full --debug
    Pause
}

function Start-Scheduler {
    Write-Host "Starting scheduler..." -ForegroundColor Yellow
    Write-Host "Press Ctrl+C to stop" -ForegroundColor Red
    php artisan schedule:work
}

function Clear-Caches {
    Write-Host "Clearing caches..." -ForegroundColor Yellow
    php artisan cache:clear
    php artisan config:clear
    php artisan view:clear
    php artisan route:clear
    Write-Host "Caches cleared!" -ForegroundColor Green
    Pause
}

# Main loop
do {
    Show-Menu
    $choice = Read-Host "Enter choice (1-7)"
    
    switch ($choice) {
        '1' { Test-Api }
        '2' { Sync-Live }
        '3' { Sync-Today }
        '4' { Sync-Full }
        '5' { Start-Scheduler }
        '6' { Clear-Caches }
        '7' { 
            Write-Host "Goodbye!" -ForegroundColor Green
            Exit 
        }
        default {
            Write-Host "Invalid choice!" -ForegroundColor Red
            Start-Sleep -Seconds 1
        }
    }
} while ($true)