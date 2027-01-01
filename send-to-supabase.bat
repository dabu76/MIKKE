@echo off
rem Sends the site data to Supabase from this PC (the Osaka City site does not answer GitHub's servers).
rem Reads the connection from .env.supabase. Every step is safe to run again.
chcp 65001 >nul
setlocal
set "ROOT=%~dp0"
set "LOG=%ROOT%send-to-supabase.log"

if not exist "%ROOT%.env.supabase" (
  echo .env.supabase not found. Copy .env.supabase.example to .env.supabase and put the password in it.
  pause
  exit /b 1
)
set "DB_URL="
for /f "usebackq eol=# tokens=1,* delims==" %%a in ("%ROOT%.env.supabase") do if "%%a"=="SUPABASE_DB_URL" set "DB_URL=%%b"
if not defined DB_URL (
  echo SUPABASE_DB_URL not found in .env.supabase.
  pause
  exit /b 1
)
echo %DB_URL% | findstr /c:"supabase.com" >nul || (
  echo The connection is not a Supabase address. Stopped.
  pause
  exit /b 1
)
set "DB_CONNECTION=pgsql"

echo [MIKKE send-to-supabase] > "%LOG%"
call "%ROOT%artisan.bat" config:clear >> "%LOG%" 2>&1
echo === 1/5 Database update ===
call "%ROOT%artisan.bat" migrate --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 2/5 Osaka City open data ===
call "%ROOT%artisan.bat" mikke:import-osaka >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 3/5 Story drafts ===
call "%ROOT%artisan.bat" mikke:load-story-drafts >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 4/5 Publishing selected candidates ===
call "%ROOT%artisan.bat" mikke:publish-candidates >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
echo === 5/5 Articles ===
call "%ROOT%artisan.bat" mikke:load-place-articles >> "%LOG%" 2>&1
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
