# ==============================================================================
# PROXY MARKETPLACE - AUTOMATED TEST SUITE RUNNER (POWERSHELL)
# Requerimiento R6: Ejecución automatizada local con código de salida 0/1.
# ==============================================================================

[CmdletBinding()]
param (
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$ScriptArgs
)

$ErrorActionPreference = 'Stop'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

$phpPath = "C:\xampp\php\php.exe"
if (-not (Test-Path $phpPath)) {
    $phpCmd = Get-Command "php" -ErrorAction SilentlyContinue
    if ($phpCmd) {
        $phpPath = $phpCmd.Source
    } else {
        Write-Error "No se encontró el ejecutable de PHP en C:\xampp\php\php.exe ni en el PATH del sistema."
        exit 1
    }
}

$testRunnerPath = Join-Path $ScriptDir "tests\run_tests.php"

if (-not (Test-Path $testRunnerPath)) {
    Write-Error "No se encontró el archivo tests\run_tests.php en $testRunnerPath"
    exit 1
}

& $phpPath $testRunnerPath @ScriptArgs
$testExitCode = $LASTEXITCODE

exit $testExitCode
