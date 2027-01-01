@echo off
rem Removes photos that photo-report --check showed to be of another place, then checks again.
chcp 65001 >nul
set "ROOT=%~dp0"
rem 廣田神社: the photo was of a shrine in Aomori.
call "%ROOT%artisan.bat" mikke:remove-place-photos --source=curid=152469147 > "%ROOT%remove-wrong-photos.log" 2>&1
call "%ROOT%artisan.bat" mikke:photo-report --check > "%ROOT%photo-report.log" 2>&1
type "%ROOT%remove-wrong-photos.log"
pause
