@echo off
rem 1) Removes the mismatched 廣田神社 photo. 2) Switches this folder's Git to the latest main.
rem Local changes that are not on main are kept in "git stash" (nothing is deleted).
chcp 65001 >nul
setlocal
cd /d "%~dp0"
set "LOG=%~dp0switch-to-main.log"
set "GIT_TERMINAL_PROMPT=0"
echo [MIKKE switch-to-main] > "%LOG%"

echo === 1/3 Removing the wrong photo ===
call "%~dp0artisan.bat" mikke:remove-place-photos --source=curid=152469147 >> "%LOG%" 2>&1

where git >nul 2>nul || (echo Git was not found. >> "%LOG%" & goto :fail)
echo === 2/3 Getting the latest main ===
git fetch origin >> "%LOG%" 2>&1 || goto :fail
echo === 3/3 Switching to main ===
git stash push --include-untracked -m "before switching to main" -- . ":(exclude)switch-to-main.bat" >> "%LOG%" 2>&1
git checkout -B main origin/main >> "%LOG%" 2>&1 || goto :fail
git branch --set-upstream-to=origin/main main >> "%LOG%" 2>&1
echo. >> "%LOG%"
git status --short --branch >> "%LOG%" 2>&1
git log -1 --oneline >> "%LOG%" 2>&1
git stash list >> "%LOG%" 2>&1

type "%LOG%"
echo.
echo Done.
pause
exit /b 0

:fail
type "%LOG%"
echo.
echo FAILED. See switch-to-main.log.
pause
exit /b 1
