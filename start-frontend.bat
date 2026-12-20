@echo off
chcp 65001 >nul
cd /d "%~dp0frontend"
where node >nul 2>nul || (echo Node.js not found. & pause & exit /b 1)
rem Stop an older Vite dev server of this project so the port and the new proxy settings apply.
powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='node.exe'\" | Where-Object { $_.CommandLine -match 'MIKKE.frontend' -and $_.CommandLine -match 'vite' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }" >nul 2>nul
call "%~dp0install-frontend.bat" nopause
if errorlevel 1 (pause & exit /b 1)
echo Starting dev server at http://localhost:5173/
call npm run dev -- --open
pause
