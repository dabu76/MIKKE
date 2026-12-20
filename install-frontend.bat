@echo off
rem Installs the frontend packages when package-lock.json has changed. Does not stop a running dev server.
rem Result: frontend-install.log     start-frontend.bat calls this with "nopause".
chcp 65001 >nul
setlocal
set "LOG=%~dp0frontend-install.log"
cd /d "%~dp0frontend"
where node >nul 2>nul || (echo Node.js not found. & echo RESULT: FAILED> "%LOG%" & if not "%~1"=="nopause" pause & exit /b 1)
fc /b package-lock.json node_modules\.mikke-lock.json >nul 2>nul
if not errorlevel 1 (
  echo RESULT: UP TO DATE> "%LOG%"
  echo Packages are up to date.
  if not "%~1"=="nopause" pause
  exit /b 0
)
echo Installing packages...
call npm install > "%LOG%" 2>&1
if errorlevel 1 (
  type "%LOG%"
  echo RESULT: FAILED>> "%LOG%"
  echo npm install failed. See frontend-install.log.
  if not "%~1"=="nopause" pause
  exit /b 1
)
copy /y package-lock.json node_modules\.mikke-lock.json >nul
echo RESULT: OK>> "%LOG%"
echo Packages installed.
if not "%~1"=="nopause" pause
exit /b 0
