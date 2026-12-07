@echo off
setlocal
cd /d "%~dp0"
if not exist "C:\PHP\php.exe" (
  echo Khong tim thay C:\PHP\php.exe. Kiem tra PHP tren VPS.
  exit /b 1
)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0run.ps1" -PhpPath "C:\PHP\php.exe" -Port 8792
exit /b %errorlevel%
