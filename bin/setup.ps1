# Generate an isolated local DB credential once. Never rotate a running DB by accident.
$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
Set-Location $repoRoot

$envPath = Join-Path $repoRoot '.env'
if (-not (Test-Path $envPath)) {
    $bytes = New-Object byte[] 24
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $rng.GetBytes($bytes)
    } finally {
        $rng.Dispose()
    }
    $secret = ($bytes | ForEach-Object { $_.ToString('x2') }) -join ''
    Set-Content -Path $envPath -Value "DB_PASSWORD=$secret" -Encoding Ascii

    # Restrict .env to the current Windows user (equivalent to umask 077).
    $currentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
    $prevEap = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    icacls $envPath /inheritance:r /grant:r "${currentUser}:(R,W)" *> $null
    $global:LASTEXITCODE = 0
    $ErrorActionPreference = $prevEap

    Write-Host "Generated .env with a new random DB_PASSWORD."
}

docker compose build web
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}
