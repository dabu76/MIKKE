@echo off
rem Publishes the curated candidates, loads all articles, then looks for photos for places without one.
rem Every step is safe to run again.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%update-site.log"

echo [MIKKE update-site] > "%LOG%"
echo === 1/5 Database update ===
call "%ROOT%artisan.bat" migrate --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 2/5 Publishing selected candidates as places ===
call "%ROOT%artisan.bat" mikke:publish-candidates >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 3/5 Loading articles ===
call "%ROOT%artisan.bat" mikke:load-place-articles >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 4/5 Looking for photos (a few minutes) ===
call "%ROOT%artisan.bat" mikke:find-place-photos >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 5/5 Photo list ===
call "%ROOT%artisan.bat" mikke:photo-report --check > "%ROOT%photo-report.log" 2>&1

type "%LOG%"
echo.
echo Done. Refresh http://localhost:5173
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See the messages above and update-site.log.
pause
exit /b 1
