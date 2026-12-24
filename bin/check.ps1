# Run on Windows (uses local PHP if installed, otherwise runs inside the Docker web container).
$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
Set-Location $repoRoot

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    if (Get-Command docker -ErrorAction SilentlyContinue) {
        docker compose exec -T web sh bin/check
        exit $LASTEXITCODE
    }
    Write-Error 'Neither PHP nor Docker was found in PATH.'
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
