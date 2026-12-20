@echo off
rem Runs the backend tests on the separate database mikke_test (the mikke data is not touched).
rem Result: test.log     Use "test-backend.bat nopause" to skip the final pause.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "PHP=%ROOT%backend-tools\php\php.exe"
set "INI=%ROOT%backend-tools\php.ini"
set "LOG=%ROOT%test.log"

cd /d "%ROOT%backend"
echo [MIKKE test-backend] > "%LOG%"
"%PHP%" -c "%INI%" artisan config:clear >> "%LOG%" 2>&1
"%PHP%" -c "%INI%" artisan mikke:create-test-db >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
"%PHP%" -c "%INI%" vendor\phpunit\phpunit\phpunit --colors=never >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
type "%LOG%"
echo RESULT: OK>> "%LOG%"
echo Tests passed.
if not "%~1"=="nopause" pause
exit /b 0

:fail
type "%LOG%"
echo RESULT: FAILED>> "%LOG%"
echo Tests FAILED. See test.log.
if not "%~1"=="nopause" pause
exit /b 1
