@echo off
rem Phase 1: run the tests on mikke_test, then migrate and seed the mikke database.
rem Safe to run again: existing places and contents are not overwritten. Result: phase1.log
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "PHP=%ROOT%backend-tools\php\php.exe"
set "INI=%ROOT%backend-tools\php.ini"
set "LOG=%ROOT%phase1.log"

echo [MIKKE phase1-setup] > "%LOG%"
echo [1/3] Tests on mikke_test
call "%ROOT%test-backend.bat" nopause
if errorlevel 1 (
  echo RESULT: TESTS FAILED, mikke was not changed. See test.log>> "%LOG%"
  goto :end
)

cd /d "%ROOT%backend"
echo [2/3] Migrate mikke
"%PHP%" -c "%INI%" artisan migrate --force >> "%LOG%" 2>&1
if errorlevel 1 (
  echo RESULT: MIGRATE FAILED>> "%LOG%"
  goto :end
)
echo [3/3] Seed sample data
"%PHP%" -c "%INI%" artisan db:seed --force >> "%LOG%" 2>&1
if errorlevel 1 (
  echo RESULT: SEED FAILED>> "%LOG%"
  goto :end
)
"%PHP%" -c "%INI%" artisan migrate:status >> "%LOG%" 2>&1
echo RESULT: OK>> "%LOG%"

:end
type "%LOG%"
pause
