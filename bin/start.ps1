# One command for a new checkout or a rebuild after editing PHP, CSS or JavaScript.
$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
Set-Location $repoRoot

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Error 'Install Docker Desktop with Docker Compose, then run .\bin\start.ps1 again.'
    exit 1
}

# Temporarily switch ErrorActionPreference so native stderr warnings do not abort before checking $LASTEXITCODE.
$prevEap = $ErrorActionPreference
$ErrorActionPreference = 'Continue'
docker compose version *> $null
$composeExit = $LASTEXITCODE
$ErrorActionPreference = $prevEap
if ($composeExit -ne 0) {
    Write-Error 'Install Docker Desktop with Docker Compose, then run .\bin\start.ps1 again.'
    exit 1
}

$prevEap = $ErrorActionPreference
$ErrorActionPreference = 'Continue'
docker info *> $null
$infoExit = $LASTEXITCODE
$ErrorActionPreference = $prevEap
if ($infoExit -ne 0) {
    Write-Error 'Start Docker Desktop, wait for the engine to be ready and run .\bin\start.ps1 again.'
    exit 1
}

& (Join-Path $PSScriptRoot 'setup.ps1')
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

docker compose up --wait --wait-timeout 180
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

$address = (docker compose port web 3000 | Select-Object -First 1)
if ($address) {
    $port = ($address -split ':')[-1].Trim()
    Write-Host ""
    Write-Host "Open Dosemark at http://localhost:$port/"
}
