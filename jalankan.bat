@echo off
setlocal
cd /d "%~dp0"

set "PHPEXE=php"
if exist "C:\Users\ASUSNET\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" set "PHPEXE=C:\Users\ASUSNET\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"

echo ============================================
echo   E-Library Inovexa
echo ============================================
echo.

"%PHPEXE%" -v >nul 2>&1
if errorlevel 1 (
  echo [GAGAL] PHP tidak ditemukan lewat perintah di atas.
  echo Coba jalankan perintah "php -v" di PowerShell untuk cek.
  echo.
  pause
  exit /b 1
)

echo PHP siap. Membersihkan cache...
"%PHPEXE%" artisan optimize:clear
if errorlevel 1 (
  echo [GAGAL] artisan error. Kalau "Class not found", jalankan:
  echo         "%PHPEXE%" composer.phar install
  echo.
  pause
  exit /b 1
)

echo.
echo Membuka browser ke http://127.0.0.1:8000 (tunggu sebentar)...
start "" /min cmd /c "timeout /t 4 /nobreak >nul & start http://127.0.0.1:8000"

echo.
echo Server berjalan. JANGAN tutup jendela ini.
echo   Login Anggota : INX-2026-8820 / 123456
echo   Login Admin   : admin / admin123
echo   Login Super   : super / super123
echo Tekan Ctrl+C untuk berhenti.
echo.
"%PHPEXE%" artisan serve --host=127.0.0.1 --port=8000

echo.
echo Server berhenti. Tekan tombol apa saja untuk menutup jendela.
pause
