@echo off
rem Runs all project cron jobs every 60 seconds on Windows (for local testing).
rem Usage:  tools\run_cron_windows.bat  [path-to-php.exe]
rem Stop with Ctrl+C.
setlocal
chcp 65001 >nul
cd /d "%~dp0.."

set "PHP=%~1"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for %%P in (php.exe) do set "PHP=%%~$PATH:P"
if not defined PHP goto nophp
if not exist "%PHP%" goto nophp

if not exist "storage\logs" mkdir "storage\logs"
set "LOG=storage\logs\cron_local.log"

echo.
echo  WARNING: these jobs send REAL SMS messages using the panels in your database.
echo  Use a test database that contains only your own phone numbers.
echo.
set "ANSWER="
set /p "ANSWER=Type YES to start: "
if /i not "%ANSWER%"=="YES" goto end

:loop
echo.
echo ===== %date% %time% =====
echo ===== %date% %time% =====>>"%LOG%"
call :job scenario_worker.php
call :job bulk_sms_worker.php
call :job inbound_call_sms_worker.php
call :job sms_status_sync.php
call :job task_deadline_snapshots.php
echo Waiting 60 seconds... (Ctrl+C to stop)
timeout /t 60 /nobreak >nul
goto loop

:job
echo --- %~1
echo --- %~1>>"%LOG%"
"%PHP%" "cron\%~1" > "%TEMP%\xpoint_cron.tmp" 2>&1
if errorlevel 1 echo    FAILED (exit code %errorlevel%)
type "%TEMP%\xpoint_cron.tmp"
type "%TEMP%\xpoint_cron.tmp" >>"%LOG%"
exit /b 0

:nophp
echo PHP was not found. Run:  tools\run_cron_windows.bat "D:\path\to\php.exe"
:end
pause
endlocal
