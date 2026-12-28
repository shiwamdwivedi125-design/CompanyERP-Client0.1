@echo off
title LedgerCore ERP Server
echo Starting LedgerCore Accounting ERP at http://127.0.0.1:8000 ...
set PHP_BIN=php
where php >nul 2>nul
if %errorlevel% neq 0 (
    set PHP_BIN=C:\Users\USER\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe
)
"%PHP_BIN%" artisan serve 127.0.0.1:8000
