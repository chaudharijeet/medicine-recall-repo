# Run on Windows with a standalone PHP + MySQL test database (use sh bin/check inside the Linux web container).
$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
Set-Location $repoRoot

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Error 'PHP was not found in PATH. Inside Docker, run: docker compose exec -T web sh bin/check'
    exit 1
}

$dirs = @('app', 'views', 'public', 'bin', 'tests')
foreach ($dir in $dirs) {
    $files = Get-ChildItem -Path (Join-Path $repoRoot $dir) -Filter '*.php' -File -ErrorAction SilentlyContinue
    foreach ($file in $files) {
        $prevEap = $ErrorActionPreference
        $ErrorActionPreference = 'Continue'
        $output = php -l $file.FullName 2>&1
        $lintExit = $LASTEXITCODE
        $ErrorActionPreference = $prevEap
        if ($lintExit -ne 0) {
            Write-Error "Syntax error in $($file.FullName): $output"
            exit $lintExit
        }
    }
}

php bin/migrate.php
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

php tests/migrations.php
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

php tests/domain.php
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}
