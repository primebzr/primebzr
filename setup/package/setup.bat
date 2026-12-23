@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Dashboard setup
cd /d "%~dp0"
echo.
echo  ======================================
echo     Dashboard - setup on this computer
echo  ======================================
echo.

set "PHP="
for %%P in ("C:\xampp\php\php.exe" "D:\xampp\php\php.exe" "E:\xampp\php\php.exe") do (
    if not defined PHP if exist %%P set "PHP=%%~P"
)
if not defined PHP (
    for /f "delims=" %%W in ('where php 2^>nul') do if not defined PHP set "PHP=%%W"
)
if not defined PHP (
    echo [ERROR] XAMPP was not found. Install XAMPP from https://www.apachefriends.org and run this file again.
    goto :fail
)
echo [OK] PHP: %PHP%

set "XAMPP="
for %%X in ("C:\xampp" "D:\xampp" "E:\xampp") do (
    if not defined XAMPP if exist "%%~X\mysql\bin\mysqld.exe" set "XAMPP=%%~X"
)

tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    if defined XAMPP (
        echo [..] Starting MySQL ...
        start "MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
        timeout /t 5 /nobreak >nul
    ) else (
        echo [!] Please start MySQL, then press a key.
        pause >nul
    )
) else (
    echo [OK] MySQL is running.
)

set "URL="
for /f "delims=" %%U in ('"%PHP%" setup\local-url.php') do set "URL=%%U"

if defined URL (
    tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /I "httpd.exe" >nul
    if errorlevel 1 (
        if defined XAMPP (
            echo [..] Starting Apache ...
            start "Apache" /min "%XAMPP%\apache\bin\httpd.exe"
            timeout /t 3 /nobreak >nul
        )
    )
    set "OPEN=!URL!/install.php"
    if exist "private\installed.lock" set "OPEN=!URL!/dashboard/login/"
    echo [OK] Opening !OPEN!
    start "" "!OPEN!"
    echo.
    echo  Keep XAMPP running while you use the dashboard.
    pause
    exit /b 0
)

rem Folder is not inside XAMPP htdocs: use the PHP built-in web server.
set "OPEN=http://localhost:8000/install.php"
if exist "private\installed.lock" set "OPEN=http://localhost:8000/dashboard/login/"
echo [OK] Starting the dashboard at http://localhost:8000  (close this window to stop it)
start "" "%OPEN%"
"%PHP%" -S localhost:8000 setup\router.php
exit /b 0

:fail
echo.
pause
exit /b 1
