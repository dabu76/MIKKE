@echo off
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "TOOLS=%ROOT%backend-tools"
set "PHP=%TOOLS%\php\php.exe"
set "ENVFILE=%ROOT%backend\.env"
set "LOG=%ROOT%phase0.log"

echo [MIKKE phase 0 setup] > "%LOG%"
echo.
echo === MIKKE phase 0 setup ===

if not exist "%PHP%" (
  echo PHP was not found. Run start-backend.bat once first.
  pause & exit /b 1
)

echo.
echo [1/4] Cleaning Vue demo files (frontend)
set "FE=%ROOT%frontend\src"
if exist "%FE%\components" rmdir /s /q "%FE%\components"
if exist "%FE%\views" rmdir /s /q "%FE%\views"
if exist "%FE%\stores\counter.ts" del /q "%FE%\stores\counter.ts"
if exist "%FE%\assets" rmdir /s /q "%FE%\assets"
echo done.

echo.
echo [2/4] Removing Laravel default users migration (conflicts with db/schema users table)
set "OLDMIG=%ROOT%backend\database\migrations\0001_01_01_000000_create_users_table.php"
if exist "%OLDMIG%" (del /q "%OLDMIG%" & echo removed.) else (echo already removed.)

echo.
echo [3/4] Configuring backend\.env for PostgreSQL (database: mikke)
powershell -NoProfile -ExecutionPolicy Bypass -File "%TOOLS%\patch-env.ps1" -EnvFile "%ENVFILE%"
if "%errorlevel%"=="10" (
  echo.
  echo  DB_PASSWORD is empty. Notepad will open backend\.env.
  echo  Type your PostgreSQL password after DB_PASSWORD= and save, then close Notepad.
  echo  If your PostgreSQL user is not "postgres", change DB_USERNAME too.
  echo  The password is only written to this file, never shown anywhere else.
  echo.
  start /wait notepad "%ENVFILE%"
  powershell -NoProfile -ExecutionPolicy Bypass -File "%TOOLS%\patch-env.ps1" -EnvFile "%ENVFILE%"
  if errorlevel 1 (
    echo DB_PASSWORD is still empty. Run this file again after setting it.
    pause & exit /b 1
  )
)
echo done.

echo.
echo [4/4] Running migrations against PostgreSQL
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
