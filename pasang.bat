@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 set "PATH=C:\xampp\php;%PATH%"
php mulai.php pasang
pause
