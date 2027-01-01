@echo off
rem Removes a wrongly matched photo, searches photos again, and writes a photo check list.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%fix-photos.log"

echo [MIKKE fix-photos] > "%LOG%"
echo === 1/3 Removing the wrong photo ===
call "%ROOT%artisan.bat" mikke:remove-place-photos --source=curid=78682875 >> "%LOG%" 2>&1
echo === 2/3 Looking for photos again (a few minutes) ===
call "%ROOT%artisan.bat" mikke:find-place-photos >> "%LOG%" 2>&1
echo === 3/3 Checking every photo ===
call "%ROOT%artisan.bat" mikke:photo-report --check > "%ROOT%photo-report.log" 2>&1

type "%LOG%"
echo.
echo Done. The photo check list is in photo-report.log
pause
exit /b 0
