@echo off
cd /d "%~dp0"
set OUT=xampp-windows-x64-8.3.36-0-VC16-installer.exe
echo Dang ghep file cai XAMPP, vui long doi...
copy /b xampp.part1+xampp.part2+xampp.part3 "%OUT%" >nul
if errorlevel 1 goto fail
certutil -hashfile "%OUT%" MD5 | findstr /i "c567da50293421485e9bf925048dc944" >nul
if errorlevel 1 goto fail
echo XONG. Hay chay file %OUT%
if not "%1"=="nopause" pause
exit /b 0
:fail
echo LOI: file ghep khong dung. Hay giai nen toan bo ZIP roi thu lai.
if exist "%OUT%" del "%OUT%"
if not "%1"=="nopause" pause
exit /b 1
