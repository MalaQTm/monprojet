@echo off
REM ======================================================================
REM  TechnoPlus - Restauration de la base a partir d'une sauvegarde
REM  Usage : database\restaurer.bat chemin\vers\sauvegarde.sql [utilisateur_mysql]
REM  Si le compte MySQL a un mot de passe : set MYSQL_PWD=motdepasse avant de lancer.
REM  ATTENTION : les donnees actuelles de technoplus_stock sont remplacees.
REM ======================================================================
setlocal
set MYSQL_BIN=C:\xampp\mysql\bin
set FICHIER=%~1
set UTILISATEUR=%~2
if "%UTILISATEUR%"=="" set UTILISATEUR=root

if "%FICHIER%"=="" (
    echo Usage : restaurer.bat fichier_de_sauvegarde.sql [utilisateur_mysql]
    exit /b 1
)
if not exist "%FICHIER%" (
    echo Fichier introuvable : %FICHIER%
    exit /b 1
)

echo Les donnees actuelles de technoplus_stock vont etre remplacees par :
echo   %FICHIER%
choice /M "Confirmer la restauration"
if errorlevel 2 exit /b 0

"%MYSQL_BIN%\mysql.exe" -u %UTILISATEUR% < "%FICHIER%"
if errorlevel 1 (
    echo ECHEC de la restauration.
    exit /b 1
)
echo Restauration terminee.
endlocal
