@echo off
REM ==========================================================================
REM  Nexinvent CRM - register the automation with Windows Task Scheduler.
REM  Right-click > "Run as administrator".
REM
REM  Creates:
REM    NexinventCRM\SendReminders  - every hour   (overdue task emails)
REM    NexinventCRM\ResetDemo      - daily 03:00  (only with the "demo" argument)
REM
REM  Usage:   scripts\schedule-windows.bat           register reminders
REM           scripts\schedule-windows.bat demo      also register the nightly demo reset
REM           scripts\schedule-windows.bat remove    delete both tasks
REM ==========================================================================
setlocal

REM Project root = parent of this script's folder
set "ROOT=%~dp0.."
for %%I in ("%ROOT%") do set "ROOT=%%~fI"

REM Find php.exe: PATH first, then common XAMPP / Laragon / WAMP locations
set "PHP="
for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /d %%D in ("C:\laragon\bin\php\php-*") do set "PHP=%%D\php.exe"
if not defined PHP for /d %%D in ("C:\wamp64\bin\php\php*") do set "PHP=%%D\php.exe"
if not defined PHP (
  echo Could not find php.exe. Add PHP to your PATH or edit this script.
  exit /b 1
)

if /i "%1"=="remove" (
  schtasks /delete /tn "NexinventCRM\SendReminders" /f
  schtasks /delete /tn "NexinventCRM\ResetDemo" /f 2>nul
  echo Removed scheduled tasks.
  exit /b 0
)

echo Using PHP:     %PHP%
echo Project root:  %ROOT%
echo.

schtasks /create /tn "NexinventCRM\SendReminders" /sc hourly /mo 1 /f ^
  /tr "\"%PHP%\" \"%ROOT%\cron\send_reminders.php\" --quiet"
if errorlevel 1 exit /b 1

if /i "%1"=="demo" (
  schtasks /create /tn "NexinventCRM\ResetDemo" /sc daily /st 03:00 /f ^
    /tr "\"%PHP%\" \"%ROOT%\cron\reset_demo.php\""
)

echo.
echo Done. Check with:   schtasks /query /tn "NexinventCRM\SendReminders" /v /fo list
echo Run it now with:    schtasks /run /tn "NexinventCRM\SendReminders"
echo Remove with:        scripts\schedule-windows.bat remove
endlocal
