@echo off
setlocal
set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"
cd /d "%~dp0.."
"%PHP%" bin\console app:commandes:relancer-en-retard --no-interaction
exit /b %ERRORLEVEL%
