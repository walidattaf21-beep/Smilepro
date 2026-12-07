@echo off
rem ============================================================
rem  Dubbelklik dit bestand om de unhappy flows aan de docent te laten zien.
rem  1. Er opent een tweede venster: de demo-website op http://localhost:8001
rem  2. In dit venster kies je een PBI en een unhappy flow.
rem  De demo gebruikt de database smilepro_demo. Je echte database blijft onaangeraakt.
rem ============================================================
cd /d "%~dp0.."
set DB_DATABASE=smilepro_demo
set SESSION_DRIVER=database
set CACHE_STORE=database
start "SmilePro DEMO-server" cmd /k "cd public && php -S localhost:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
php artisan negatief:demo
taskkill /FI "WINDOWTITLE eq SmilePro DEMO-server*" /T /F >nul 2>&1
