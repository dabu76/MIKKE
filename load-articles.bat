@echo off
rem Loads the full place articles in backend\database\articles into the database.
rem Articles with the same title are replaced, so it is safe to run again.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%load-articles.log"

echo [MIKKE load-articles] > "%LOG%"
echo === Loading place articles ===
call "%ROOT%artisan.bat" mikke:load-place-articles >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

type "%LOG%"
echo.
echo Done. Refresh http://localhost:5173 to read the articles.
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See the messages above and load-articles.log.
pause
exit /b 1
