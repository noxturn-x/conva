@echo off
title ConVa Local Server
cd /d "%~dp0"

set "PHP_EXE=%~dp0sistem\php.exe"

if not exist "%PHP_EXE%" (
    echo [ERROR] php.exe tidak ditemukan di "%PHP_EXE%".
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
"%PHP_EXE%" -S 127.0.0.1:8080 -t .