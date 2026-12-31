@echo off
rem Collects Osaka City open data (Map Navi Osaka) as candidates for /admin review.
rem 1. Applies new database migrations.
rem 2. Reads the CSV files in backend\storage\app\private\osaka if they exist, otherwise downloads them.
rem 3. Attaches story drafts in backend\database\drafts.
rem 4. Fetches photo licenses and authors from Wikimedia Commons, saves the files and attaches them to places.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "DATA=%ROOT%backend\storage\app\private\osaka"
set "LOG=%ROOT%import-osaka.log"

echo [MIKKE import-osaka] > "%LOG%"
echo === Update database tables ===
call "%ROOT%artisan.bat" migrate --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

rem Make saved photos (storage\app\public) reachable at /storage. Only needed once.
if not exist "%ROOT%backend\public\storage" call "%ROOT%artisan.bat" storage:link >> "%LOG%" 2>&1

echo === Collect Osaka City data ===
set "FILES="
if exist "%DATA%\opendata_1008.csv" set "FILES=%FILES% --file=landmarks=%DATA%\opendata_1008.csv"
if exist "%DATA%\opendata_1005.csv" set "FILES=%FILES% --file=culture=%DATA%\opendata_1005.csv"
call "%ROOT%artisan.bat" mikke:import-osaka %FILES% >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo === Attach story drafts ===
call "%ROOT%artisan.bat" mikke:load-story-drafts >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo === Fetch photo licenses from Wikimedia Commons ===
call "%ROOT%artisan.bat" mikke:fetch-commons-photos >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo === Save Commons photos and attach them to places ===
call "%ROOT%artisan.bat" mikke:store-commons-photos >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

type "%LOG%"
echo.
echo Done. Open http://localhost:5173/admin to review.
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See the messages above and import-osaka.log.
pause
exit /b 1
