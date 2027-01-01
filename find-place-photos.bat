@echo off
rem Finds freely licensed photos (Wikidata / Wikimedia Commons) for every place that has no photo,
rem saves them with author and license, and attaches them to the places.
rem Places that already have photos are skipped, so it is safe to run again.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%find-place-photos.log"

echo [MIKKE find-place-photos] > "%LOG%"
echo === Searching photos for places (this can take a few minutes) ===
if not exist "%ROOT%backend\public\storage" call "%ROOT%artisan.bat" storage:link >> "%LOG%" 2>&1
call "%ROOT%artisan.bat" mikke:find-place-photos >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

type "%LOG%"
echo.
echo Done. Refresh http://localhost:5173 to see the photos.
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See the messages above and find-place-photos.log.
pause
exit /b 1
