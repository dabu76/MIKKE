@echo off
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "TOOLS=%ROOT%backend-tools"
set "PHP_DIR=%TOOLS%\php"
set "PHP=%PHP_DIR%\php.exe"
set "LOG=%ROOT%backend-setup.log"

if not exist "%TOOLS%" mkdir "%TOOLS%"

rem ---- PHP 8.5 (project-local, does not touch other PHP installs) ----
if not exist "%PHP%" (
  echo [0/3] Downloading PHP 8.5 x64 NTS. This is a one-time step.
  curl.exe -fsSL -o "%TOOLS%\php.zip" "https://windows.php.net/downloads/releases/latest/php-8.5-nts-Win32-vs17-x64-latest.zip"
  if errorlevel 1 curl.exe -fsSL -o "%TOOLS%\php.zip" "https://downloads.php.net/~windows/releases/latest/php-8.5-nts-Win32-vs17-x64-latest.zip"
  if errorlevel 1 goto :fail
  if not exist "%PHP_DIR%" mkdir "%PHP_DIR%"
  tar -xf "%TOOLS%\php.zip" -C "%PHP_DIR%"
  if not exist "%PHP%" goto :fail
)

set "PHPRC=%TOOLS%"
"%PHP%" -c "%TOOLS%\php.ini" -v > "%TOOLS%\php-version.txt" 2>&1
"%PHP%" -c "%TOOLS%\php.ini" -m >> "%TOOLS%\php-version.txt" 2>&1

if not exist "%ROOT%backend\artisan" (
  echo [1/3] Downloading tools: CA bundle and Composer
  if not exist "%TOOLS%\cacert.pem" curl.exe -sSL -o "%TOOLS%\cacert.pem" https://curl.se/ca/cacert.pem
  if not exist "%TOOLS%\composer.phar" curl.exe -sSL -o "%TOOLS%\composer.phar" https://getcomposer.org/download/latest-stable/composer.phar
  if not exist "%TOOLS%\cacert.pem" goto :fail
  if not exist "%TOOLS%\composer.phar" goto :fail

  echo [2/3] Installing Laravel 13 into backend. This takes a few minutes.
  if exist "%ROOT%backend\.gitkeep" del "%ROOT%backend\.gitkeep"
  "%PHP%" "%TOOLS%\composer.phar" create-project "laravel/laravel:^13.0" "%ROOT%backend" --no-interaction > "%LOG%" 2>&1
  if not exist "%ROOT%backend\artisan" goto :fail
)

rem Stop any old PHP dev server on port 8000 (php.exe only)
powershell -NoProfile -Command "Get-CimInstance Win32_Process | Where-Object { $_.Name -eq 'php.exe' -and $_.CommandLine -match 'artisan.* serve|127\.0\.0\.1:8000' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }"

echo [3/3] Starting Laravel at http://127.0.0.1:8000/
rem artisan serve does not pass PHPRC to its child process, so start the built-in server directly with -c.
cd /d "%ROOT%backend"
"%PHP%" -c "%TOOLS%\php.ini" -S 127.0.0.1:8000 -t public
pause
exit /b 0

:fail
echo Setup failed. See: %LOG%
echo If PHP download failed, check your internet connection.
pause
exit /b 1
