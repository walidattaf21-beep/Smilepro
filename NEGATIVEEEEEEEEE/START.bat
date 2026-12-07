@echo off
rem Dubbelklik dit bestand: alle unhappy flows van de 17 PBI's worden getest.
cd /d "%~dp0.."
php vendor/bin/phpunit -c NEGATIVEEEEEEEEE/phpunit.xml %*
echo.
pause
