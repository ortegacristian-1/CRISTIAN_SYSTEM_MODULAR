@echo off

@echo off
cd /d "%~dp0\..\.."

echo ========================================
echo       PRUEBAS DE REGRESION QA
echo ========================================
echo.

where php >nul 2>nul

if %errorlevel%==0 (
    php tests\regresion\ejecutar_pruebas.php
) else if exist "C:\xampp1\php\php.exe" (
    "C:\xampp1\php\php.exe" tests\regresion\ejecutar_pruebas.php
) else (
    echo ERROR: No se encontro PHP.
    echo Verifica la instalacion de XAMPP.
)

echo.
echo ========================================
echo          FIN DE LAS PRUEBAS
echo ========================================
pause
