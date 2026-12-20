@echo off
rem Saves the current code and sends it to https://github.com/dabu76/MIKKE (public).
rem Usage: double-click, or  push-to-github.bat "what changed"
chcp 65001 >nul
setlocal
cd /d "%~dp0"
set "REMOTE=https://github.com/dabu76/MIKKE.git"
set "GIT_TERMINAL_PROMPT=1"

where git >nul 2>nul
if errorlevel 1 (echo Git was not found. & goto :fail)

git config user.email >nul 2>nul
if errorlevel 1 (
  echo Git does not know your name and e-mail yet. Run these two lines once, then try again:
  echo   git config --global user.name "dabu76"
  echo   git config --global user.email "your GitHub e-mail"
  goto :fail
)

if not exist ".git" (
  git init -b main
  if errorlevel 1 goto :fail
)
git remote get-url origin >nul 2>nul
if errorlevel 1 git remote add origin "%REMOTE%"

git add -A
if errorlevel 1 goto :fail

rem Stop if a secret file or a Google API key is about to be published.
git ls-files | findstr /r /i /c:"\.env$" /c:"\.env\.local$" /c:"\.env\.production$" /c:"\.sqlite$" /c:"\.pem$" /c:"\.key$"
if not errorlevel 1 (echo A secret file is listed above. Nothing was sent. & goto :fail)
git grep --cached -l -E "AIza[0-9A-Za-z_-]{35}"
if not errorlevel 1 (echo A Google API key is in the file above. Nothing was sent. & goto :fail)

git status --short
echo.
set "MESSAGE=%~1"
if not defined MESSAGE set "MESSAGE=Update MIKKE"
choice /c YN /m "Publish these files on the PUBLIC repository dabu76/MIKKE"
if errorlevel 2 (echo Nothing was sent. & pause & exit /b 0)

git diff --cached --quiet
if errorlevel 1 (
  git commit -m "%MESSAGE%"
  if errorlevel 1 goto :fail
)
git push -u origin HEAD:main
if errorlevel 1 (
  echo.
  echo Sending failed. Check that the empty repository exists and that you are signed in to GitHub.
  goto :fail
)
echo.
echo Done. https://github.com/dabu76/MIKKE
pause
exit /b 0

:fail
echo.
echo FAILED.
pause
exit /b 1
