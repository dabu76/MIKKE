@echo off
rem Prints a new Laravel APP_KEY for the server settings (Azure). Nothing on this PC is changed.
rem Copy the line that starts with base64: and paste it into Azure. Do not share it.
chcp 65001 >nul
call "%~dp0artisan.bat" key:generate --show
pause
