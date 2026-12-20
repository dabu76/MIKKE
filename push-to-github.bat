@echo off
rem Saves the current code and sends it to https://github.com/dabu76/MIKKE (public).
rem Usage: double-click, or  push-to-github.bat "what changed"
chcp 65001 >nul
setlocal
cd /d "%~dp0"
set "REMOTE=https://github.com/dabu76/MIKKE.git"
set "GIT_TERMINAL_PROMPT=0"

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
if not errorlevel 1 goto :done

rem GitHub does not accept passwords. Forget the old saved GitHub login and sign in with the browser.
set "HELPER="
git credential-manager --version >nul 2>nul
if not errorlevel 1 set "HELPER=manager"
if not defined HELPER (
  git credential-manager-core --version >nul 2>nul
  if not errorlevel 1 set "HELPER=manager-core"
)
if not defined HELPER (
  echo.
  echo The browser sign-in tool was not found. Install the latest Git and try again:
  echo   https://git-scm.com/download/win
  goto :fail
)
echo.
echo The saved GitHub login was refused. Removing it and signing in again.
echo A GitHub window will open. Choose "Sign in with your browser".
echo.
cmdkey /delete:LegacyGeneric:target=git:https://github.com >nul 2>nul
cmdkey /delete:LegacyGeneric:target=git:https://dabu76@github.com >nul 2>nul
rem The empty value drops other helpers that may still hold the old login. Only for this command.
set "GIT_TERMINAL_PROMPT=0"
git -c credential.helper= -c credential.helper=%HELPER% push -u origin HEAD:main
if errorlevel 1 (
  echo.
  echo Sending failed. Please send the message above to Claude.
  goto :fail
)

:done
echo.
echo Done. https://github.com/dabu76/MIKKE
pause
exit /b 0

:fail
echo.
echo FAILED.
pause
exit /b 1
