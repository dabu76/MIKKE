@echo off
rem Writes the photo check list (Commons categories and distance) to photo-report.log.
chcp 65001 >nul
set "ROOT=%~dp0"
echo Checking every photo...
call "%ROOT%artisan.bat" mikke:photo-report --check > "%ROOT%photo-report.log" 2>&1
echo Done. See photo-report.log
pause
