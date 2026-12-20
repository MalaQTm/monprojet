@echo off
rem ============================================================
rem  TechnoPlus - demarrage de l'application (frontend + backend)
rem   - backend  (API Symfony)       : http://127.0.0.1:8000/api
rem   - frontend (HTML / CSS / JS)   : http://127.0.0.1:8080
rem  Prerequis : MySQL demarre dans le panneau XAMPP.
rem  Fermez les deux fenetres (ou Ctrl+C) pour arreter.
rem ============================================================
setlocal
set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"

call :verifier_port 8000 || exit /b 1
call :verifier_port 8080 || exit /b 1

echo.
echo  TechnoPlus
echo  - API (backend)        : http://127.0.0.1:8000/api
echo  - Interface (frontend) : http://127.0.0.1:8080
echo.

start "TechnoPlus - API (backend)" /D "%~dp0backend" "%PHP%" -S 127.0.0.1:8000 -t public router.php
start "" "http://127.0.0.1:8080"
cd /d "%~dp0frontend"
"%PHP%" -S 127.0.0.1:8080 -t .
exit /b 0

:verifier_port
netstat -ano | findstr /r /c:"127.0.0.1:%1 .*LISTENING" /c:"0.0.0.0:%1 .*LISTENING" >nul
if not errorlevel 1 (
    echo [ERREUR] Le port %1 est deja utilise par un autre programme.
    echo Fermez l'ancien serveur ^(Ctrl+C dans sa fenetre^) puis relancez demarrer.bat.
    exit /b 1
)
exit /b 0
