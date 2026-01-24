Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "cmd /c cd C:\Users\KT\Documents\sports-website && php artisan schedule:work", 0, False
