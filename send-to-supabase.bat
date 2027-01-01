@echo off
rem Sends the site data to Supabase from this PC (the Osaka City site does not answer GitHub's servers).
rem Reads the connection from a SUPABASE_DB_URL= line (see below). Every step is safe to run again.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%send-to-supabase.log"

echo [MIKKE send-to-supabase] > "%LOG%"
rem Step 0 runs on this PC's own database (before the Supabase connection is set).
echo === 0/6 Listing this PC's photos as image links ===
call "%ROOT%artisan.bat" migrate --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
call "%ROOT%artisan.bat" mikke:export-photo-links "%ROOT%photo-links.json" >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

rem Looks for a SUPABASE_DB_URL= line in .env.supabase, backend\.env, then .env (the first one found wins).
set "DB_URL="
for %%f in ("%ROOT%.env.supabase" "%ROOT%backend\.env" "%ROOT%.env") do (
  if not defined DB_URL if exist %%f (
    for /f "usebackq eol=# tokens=1,* delims==" %%a in (%%f) do if "%%a"=="SUPABASE_DB_URL" set "DB_URL=%%b"
  )
)
if not defined DB_URL (
  echo No SUPABASE_DB_URL= line found in .env.supabase, backend\.env or .env.
  pause
  exit /b 1
)
echo %DB_URL% | findstr /c:"supabase.com" >nul || (
  echo The connection is not a Supabase address. Stopped.
  pause
  exit /b 1
)
set "DB_CONNECTION=pgsql"

call "%ROOT%artisan.bat" config:clear >> "%LOG%" 2>&1
echo === 1/6 Database update ===
call "%ROOT%artisan.bat" migrate --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 2/6 Osaka City open data ===
call "%ROOT%artisan.bat" mikke:import-osaka >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 3/6 Story drafts ===
call "%ROOT%artisan.bat" mikke:load-story-drafts >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 4/6 Publishing selected candidates ===
call "%ROOT%artisan.bat" mikke:publish-candidates >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 5/6 Articles ===
call "%ROOT%artisan.bat" mikke:load-place-articles >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 6/6 Photos (image links, no files) ===
call "%ROOT%artisan.bat" mikke:import-photo-links "%ROOT%photo-links.json" >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

type "%LOG%"
echo.
echo Done. The data is now on Supabase.
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See the messages above and send-to-supabase.log.
pause
exit /b 1
