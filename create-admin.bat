@echo off
rem Creates an administrator for /admin, or changes the password of an existing one.
rem The password is typed here and is stored only as a hash.
chcp 65001 >nul
call "%~dp0artisan.bat" mikke:create-admin
pause
