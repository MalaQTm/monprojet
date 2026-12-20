@echo off
REM ======================================================================
REM  TechnoPlus - Sauvegarde de la base de donnees technoplus_stock
REM  Cree un fichier horodate dans database\sauvegardes\
REM  Usage : double-clic, ou  database\sauvegarder.bat [utilisateur_mysql]
REM  Si le compte MySQL a un mot de passe : set MYSQL_PWD=motdepasse avant de lancer.
REM ======================================================================
setlocal
set MYSQL_BIN=C:\xampp\mysql\bin
set BASE=technoplus_stock
set UTILISATEUR=%~1
if "%UTILISATEUR%"=="" set UTILISATEUR=root
set DOSSIER=%~dp0sauvegardes
if not exist "%DOSSIER%" mkdir "%DOSSIER%"

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set HORODATAGE=%%i
set FICHIER=%DOSSIER%\%BASE%_%HORODATAGE%.sql

echo Sauvegarde de %BASE% vers %FICHIER% ...
"%MYSQL_BIN%\mysqldump.exe" -u %UTILISATEUR% --single-transaction --routines --add-drop-table --databases %BASE% > "%FICHIER%"
if errorlevel 1 (
    echo ECHEC de la sauvegarde.
    del "%FICHIER%" 2>nul
    exit /b 1
)
echo Sauvegarde terminee : %FICHIER%
endlocal
