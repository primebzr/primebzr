@echo off
setlocal EnableExtensions EnableDelayedExpansion
title PrimeBzr setup
cd /d "%~dp0"

echo.
echo  ==========================================
echo           PrimeBzr - setup ^& start
echo  ==========================================
echo.

rem ---------------------------------------------------------------
rem  1. Find php.exe  (XAMPP on C: or D:, WAMP, or PHP on PATH)
rem ---------------------------------------------------------------
set "PHP="
for %%P in ("C:\xampp\php\php.exe" "D:\xampp\php\php.exe" "E:\xampp\php\php.exe") do (
    if not defined PHP if exist %%P set "PHP=%%~P"
)
if not defined PHP (
    for /d %%D in ("C:\wamp64\bin\php\php*") do if exist "%%D\php.exe" set "PHP=%%D\php.exe"
)
if not defined PHP (
    for /f "delims=" %%W in ('where php 2^>nul') do if not defined PHP set "PHP=%%W"
)
if not defined PHP (
    echo [ERROR] PHP not found. Install XAMPP ^(https://www.apachefriends.org^) or add php.exe to PATH.
    goto :fail
)
echo [OK] PHP: %PHP%
"%PHP%" -r "exit(version_compare(PHP_VERSION, '7.2.0', '>=') && extension_loaded('mysqli') ? 0 : 1);"
if errorlevel 1 (
    echo [ERROR] PHP 7.2+ with the mysqli extension is required.
    goto :fail
)

rem ---------------------------------------------------------------
rem  2. Find XAMPP folder (for MySQL / Apache start), if any
rem ---------------------------------------------------------------
set "XAMPP="
for %%X in ("C:\xampp" "D:\xampp" "E:\xampp") do (
    if not defined XAMPP if exist "%%~X\mysql\bin\mysqld.exe" set "XAMPP=%%~X"
)

rem ---------------------------------------------------------------
rem  3. Choose web server
rem ---------------------------------------------------------------
echo.
echo  How do you want to run the site?
echo    1 = Apache (XAMPP)            - recommended, uses .htaccess
echo    2 = PHP built-in server       - no Apache needed (port 8000)
set "MODE=1"
set /p "MODE=Choose 1 or 2 [1]: "
if "%MODE%"=="2" (set "SERVER=builtin") else (set "SERVER=apache")

rem ---------------------------------------------------------------
rem  4. Start MySQL if it is not running (XAMPP)
rem ---------------------------------------------------------------
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    if defined XAMPP (
        echo [..] Starting MySQL ...
        start "MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
        timeout /t 5 /nobreak >nul
    ) else (
        echo [!] MySQL does not seem to run. Start your MySQL server, then press a key.
        pause >nul
    )
) else (
    echo [OK] MySQL is running.
)

rem ---------------------------------------------------------------
rem  5. Start Apache if needed (XAMPP)
rem ---------------------------------------------------------------
if "%SERVER%"=="apache" (
    tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /I "httpd.exe" >nul
    if errorlevel 1 (
        if defined XAMPP (
            echo [..] Starting Apache ...
            start "Apache" /min "%XAMPP%\apache\bin\httpd.exe"
            timeout /t 3 /nobreak >nul
        ) else (
            echo [!] Apache not found - switching to the PHP built-in server.
            set "SERVER=builtin"
        )
    ) else (
        echo [OK] Apache is running.
    )
)

rem ---------------------------------------------------------------
rem  6. config.php + folders
rem ---------------------------------------------------------------
"%PHP%" setup\install.php --server=%SERVER% --port=8000
if errorlevel 1 goto :fail

rem ---------------------------------------------------------------
rem  7. Database: create / import / migrate
rem ---------------------------------------------------------------
set "IMPORT="
if exist "..\u132819959_polldesk.sql" (
    echo.
    echo Found a database dump: ..\u132819959_polldesk.sql
    set "ANS=n"
    set /p "ANS=Import it if the database is empty? (y/n) [n]: "
    if /I "!ANS!"=="y" set "IMPORT=--import=..\u132819959_polldesk.sql"
)
if not defined IMPORT (
    set "DUMP="
    set /p "DUMP=Path of a .sql dump to import into an EMPTY database (Enter = fresh install): "
    if defined DUMP set "IMPORT=--import=!DUMP!"
)
"%PHP%" setup\migrate.php %IMPORT%
if errorlevel 1 goto :fail
"%PHP%" setup\seed-blogs.php

rem  Optional demo data (local testing only). It ERASES accounts, projects, vendors and leads.
echo.
set "DEMO=n"
set /p "DEMO=Load demo accounts + sample data? This ERASES existing data. Type DEMO to confirm [n]: "
if /I "!DEMO!"=="DEMO" (
    "%PHP%" setup\seed.php --yes
    if errorlevel 1 goto :fail
    echo [OK] Demo logins: superadmin@gmail.com / 123  and  admin@gmail.com / 123
)

rem ---------------------------------------------------------------
rem  8. Open the site
rem ---------------------------------------------------------------
for /f "delims=" %%U in ('call "%PHP%" setup\install.php --server^=%SERVER% --port^=8000 --url-only') do set "URL=%%U"
echo.
if "%SERVER%"=="builtin" (
    echo [OK] Starting PHP server at http://localhost:8000  ^(close this window to stop^)
    start "" "http://localhost:8000/"
    "%PHP%" -S localhost:8000 -t "%~dp0." "%~dp0setup\router.php"
    goto :end
)
if not defined URL (
    echo [!] This folder is not inside Apache's htdocs. Move it there, or run again and choose option 2.
    goto :end
)
echo [OK] Site:      %URL%/
echo      Dashboard: %URL%/dashboard/login
echo      Partner:   %URL%/partner/login
start "" "%URL%/"
goto :end

:fail
echo.
echo Setup stopped because of the error above.
:end
echo.
pause
endlocal
