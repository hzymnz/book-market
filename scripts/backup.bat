@echo off
setlocal
set DB=%1
if "%DB%"=="" set DB=book_market
set MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
set OUTDIR=%~dp0..\backups
if not exist "%OUTDIR%" mkdir "%OUTDIR%"

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmmss"') do set STAMP=%%i
set OUTFILE=%OUTDIR%\%DB%_%STAMP%.sql

"%MYSQLDUMP%" -u root --single-transaction --default-character-set=utf8mb4 --result-file="%OUTFILE%" %DB%
if errorlevel 1 (
    echo Backup failed
    exit /b 1
)
echo %OUTFILE%
exit /b 0
