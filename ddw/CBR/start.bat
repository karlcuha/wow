@echo off
chcp 65001 >nul
pushd "%~dp0" || exit /b 1
where php.exe >nul 2>&1
if errorlevel 1 (
    echo Добавьте PHP в PATH или запустите demo.php через полный путь к php.exe
) else (
    php.exe demo.php
)
popd
pause
