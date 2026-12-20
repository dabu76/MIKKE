@echo off
rem Runs Laravel artisan with this project's PHP 8.5 (not the PHP found on PATH).
rem Example:  artisan.bat migrate:status
setlocal
set "ROOT=%~dp0"
pushd "%ROOT%backend"
"%ROOT%backend-tools\php\php.exe" -c "%ROOT%backend-tools\php.ini" artisan %*
set "RC=%errorlevel%"
popd
exit /b %RC%
