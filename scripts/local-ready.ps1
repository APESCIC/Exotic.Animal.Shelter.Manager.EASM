<#
.SYNOPSIS
    Make the local Herd clone ready for the next work: install stale
    dependencies and apply pending additive migrations.

.DESCRIPTION
    Refuses unless APP_ENV=local in .env. Puts Herd PHP from docs/local/profile.json
    first on PATH, runs composer install / npm ci when lock files are newer than
    the installed markers, runs php artisan migrate --force when migrate:status
    shows pending, then optimize:clear after a migrate. Never runs demo:seed,
    demo:reset or migrate:fresh.

    Called by scripts/preview.ps1 and after milestone close-out (git switch main
    + repo-sync) so the next version is not blocked by a stale local schema.

    Exit codes: 0 ready (no pending migrations), 1 blocked.

.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts\local-ready.ps1
#>
[CmdletBinding()]
param(
    [string]$HerdBin = (Join-Path $env:USERPROFILE '.config\herd\bin')
)

$ErrorActionPreference = 'Stop'

function Write-Step([string]$Message) { Write-Host "==> $Message" -ForegroundColor Cyan }
function Write-Ok([string]$Message) { Write-Host "    $Message" -ForegroundColor Green }
function Stop-Ready([int]$Code, [string]$Message) { Write-Host "    STOP: $Message" -ForegroundColor Red; exit $Code }

function Invoke-Native([scriptblock]$Command) {
    $previous = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try { $output = & $Command 2>&1 } finally { $ErrorActionPreference = $previous }
    return [pscustomobject]@{ Code = $LASTEXITCODE; Output = ($output | Out-String).Trim() }
}

function Get-EnvAppEnv([string]$EnvFile) {
    if (-not (Test-Path $EnvFile)) { return $null }
    foreach ($line in [IO.File]::ReadAllLines($EnvFile)) {
        if ($line -match '^\s*APP_ENV\s*=\s*(.+)\s*$') {
            return $Matches[1].Trim().Trim('"').Trim("'")
        }
    }
    return $null
}

$repo = Split-Path $PSScriptRoot -Parent
$profilePath = Join-Path $repo 'docs\local\profile.json'
if (-not (Test-Path $profilePath)) { Stop-Ready 1 "Missing $profilePath" }
$p = Get-Content $profilePath -Raw | ConvertFrom-Json
$envFile = Join-Path $repo '.env'

$appEnv = Get-EnvAppEnv $envFile
if ($appEnv -ne 'local') {
    Stop-Ready 1 "APP_ENV is '$appEnv' (need local). local-ready.ps1 only runs against the Herd clone."
}

if (-not (Test-Path (Join-Path $HerdBin 'herd.bat'))) {
    Stop-Ready 1 "Laravel Herd was not found at $HerdBin. Install Herd for Windows, then run scripts\herd-setup.ps1."
}
$phpDir = Join-Path $HerdBin $p.herdPhp
if (-not (Test-Path (Join-Path $phpDir 'php.exe'))) {
    Stop-Ready 1 "Herd has no PHP $($p.php). Ask the owner before running herd php:install $($p.php)."
}
$nodeDir = Get-ChildItem (Join-Path $HerdBin 'nvm') -Directory -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match "^v$($p.node)\.\d+\.\d+$" } |
    Sort-Object { [version]($_.Name -replace '^v', '') } -Descending | Select-Object -First 1
$env:Path = "$phpDir;$HerdBin;$(if ($nodeDir) { $nodeDir.FullName });" + $env:Path
if (-not $env:XDEBUG_MODE) { $env:XDEBUG_MODE = 'off' }

Push-Location $repo
try {
    Write-Step 'Dependencies'
    $installed = Join-Path $repo 'vendor\composer\installed.json'
    if (-not (Test-Path $installed) -or (Get-Item 'composer.lock').LastWriteTime -gt (Get-Item $installed).LastWriteTime) {
        $run = Invoke-Native { php "$HerdBin\composer.phar" install --no-interaction --no-progress }
        if ($run.Code -ne 0) { Stop-Ready 1 "composer install failed: $($run.Output)" }
        (Get-Item $installed).LastWriteTime = Get-Date
        Write-Ok 'Ran composer install'
    } else { Write-Ok 'Composer dependencies are current' }

    $npmMarker = Join-Path $repo 'node_modules\.package-lock.json'
    if (-not (Test-Path $npmMarker) -or (Get-Item 'package-lock.json').LastWriteTime -gt (Get-Item $npmMarker).LastWriteTime) {
        $run = Invoke-Native { npm ci --no-audit --no-fund }
        if ($run.Code -ne 0) { Stop-Ready 1 "npm ci failed: $($run.Output)" }
        Write-Ok 'Ran npm ci (restart the preview live-reload server if it was running)'
    } else { Write-Ok 'npm dependencies are current' }

    Write-Step 'Migrations'
    $pending = Invoke-Native { php artisan migrate:status --pending --no-ansi }
    $hasPending = $pending.Code -eq 0 -and $pending.Output -match '\bPending\b' -and $pending.Output -notmatch 'No pending migrations'
    if ($hasPending) {
        Write-Ok 'Pending migrations found; applying with migrate --force'
        $migrate = Invoke-Native { php artisan migrate --force --no-interaction }
        if ($migrate.Code -ne 0) { Stop-Ready 1 "php artisan migrate failed: $($migrate.Output)" }
        if ($migrate.Output) { Write-Host $migrate.Output }
        $clear = Invoke-Native { php artisan optimize:clear }
        if ($clear.Code -ne 0) { Stop-Ready 1 "php artisan optimize:clear failed: $($clear.Output)" }
        Write-Ok 'Ran migrate and optimize:clear'
        $pending = Invoke-Native { php artisan migrate:status --pending --no-ansi }
        $stillPending = $pending.Code -eq 0 -and $pending.Output -match '\bPending\b' -and $pending.Output -notmatch 'No pending migrations'
        if ($stillPending) { Stop-Ready 1 "Migrations still pending after migrate:`n$($pending.Output)" }
    } else {
        if ($pending.Code -ne 0) { Stop-Ready 1 "migrate:status failed: $($pending.Output)" }
        Write-Ok 'No pending migrations'
    }

    Write-Step 'Local ready'
    Write-Ok 'Local ready: no pending migrations'
} finally {
    Pop-Location
}
