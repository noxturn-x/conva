@echo off
title ConVa Local Server
cd /d "%~dp0"

where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] PHP tidak ditemukan di PATH.
    echo Letakkan php.exe di folder ini atau tambahkan ke Environment Variables.
    pause
    exit /b 1
)

if not exist "storage\Videos" mkdir "storage\Videos"
if not exist "storage\Photos" mkdir "storage\Photos"
if not exist "storage\thumbnails" mkdir "storage\thumbnails"
if not exist "storage\db.json" echo [] > "storage\db.json"

start "" "http://127.0.0.1:8080/index.html"
echo Menjalankan ConVa di http://127.0.0.1:8080 ...
echo Tutup jendela ini untuk menghentikan server.
php -S 127.0.0.1:8080 -t .
