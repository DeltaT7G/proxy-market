@echo off
REM ============================================================================
REM PROXY MARKETPLACE - AUTOMATED TEST SUITE RUNNER (BATCH)
REM Requerimiento R6: Ejecución automatizada local con código de salida 0/1.
REM ============================================================================

setlocal enabledelayedexpansion

set PHP_EXE=C:\xampp\php\php.exe
if not exist "!PHP_EXE!" (
    where php >nul 2>&1
    if !errorlevel! equ 0 (
        set PHP_EXE=php
    ) else (
        echo [ERROR] PHP executable not found at C:\xampp\php\php.exe or in PATH.
        exit /b 1
    )
)

"!PHP_EXE!" "%~dp0tests\run_tests.php" %*
set RUNNER_EXIT_CODE=%ERRORLEVEL%

exit /b %RUNNER_EXIT_CODE%
