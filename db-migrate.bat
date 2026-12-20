@echo off
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "TOOLS=%ROOT%backend-tools"
set "PHP=%TOOLS%\php\php.exe"
set "LOG=%ROOT%phase0.log"

echo [MIKKE db-migrate] > "%LOG%"
echo === MIKKE db migrate (no password prompt) ===

rem Make sure the .env DB section points to PostgreSQL mikke. The exit code 10 (empty password) is accepted here.
powershell -NoProfile -ExecutionPolicy Bypass -File "%TOOLS%\patch-env.ps1" -EnvFile "%ROOT%backend\.env"

cd /d "%ROOT%backend"
"%PHP%" -c "%TOOLS%\php.ini" artisan config:clear >> "%LOG%" 2>&1
echo --- migrate >> "%LOG%"
"%PHP%" -c "%TOOLS%\php.ini" artisan migrate --force >> "%LOG%" 2>&1
set "MIGRC=%errorlevel%"
echo --- migrate:status >> "%LOG%"
"%PHP%" -c "%TOOLS%\php.ini" artisan migrate:status >> "%LOG%" 2>&1
type "%LOG%"

echo.
if "%MIGRC%"=="0" (echo Migration finished.) else (echo Migration FAILED. See messages above and phase0.log.)
echo.
pause
