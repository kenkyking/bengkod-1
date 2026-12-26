@echo off
setlocal
cd /d "%~dp0" || exit /b 1
php artisan serve
