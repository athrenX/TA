<#
Safe runner for k6 load tests (PowerShell)

This script runs the smoke, spike, and stress k6 tests found in the
`load-tests/` directory, saves JSON outputs for later analysis, and
archives results. It is intended for use in an isolated lab environment
against a local instance (e.g., http://127.0.0.1:8000).

DO NOT use this script against public or production services without
explicit authorization.
#>

param(
    [string]$BaseUrl = 'http://127.0.0.1:8000',
    [string]$OutDir = "$PSScriptRoot\results"
)

if (-not (Get-Command k6 -ErrorAction SilentlyContinue)) {
    Write-Error "k6 is not installed or not in PATH. Install k6 before running this script."
    exit 1
}

New-Item -Path $OutDir -ItemType Directory -Force | Out-Null

$time = Get-Date -Format yyyyMMdd_HHmmss

function Run-Test($scriptName) {
    $outfile = Join-Path $OutDir "$($scriptName.Replace('.js',''))-$time.json"
    Write-Host "Running $scriptName -> $outfile" -ForegroundColor Cyan
    $env:BASE_URL = $BaseUrl
    k6 run --out json=$outfile (Join-Path $PSScriptRoot $scriptName)
    if ($LASTEXITCODE -ne 0) {
        Write-Warning "$scriptName returned non-zero exit code ($LASTEXITCODE)"
    }
}

Push-Location $PSScriptRoot
try {
    Run-Test 'k6-smoke.js'
    Run-Test 'k6-spike.js'
    Run-Test 'k6-stress.js'
}
finally {
    Pop-Location
}

# Archive results
$archive = Join-Path $OutDir "k6-results-$time.zip"
Compress-Archive -Path (Join-Path $OutDir "*.json") -DestinationPath $archive -Force
Write-Host "Results archived to: $archive" -ForegroundColor Green

Write-Host "Done. Review the JSON files in $OutDir for detailed metrics." -ForegroundColor Green
