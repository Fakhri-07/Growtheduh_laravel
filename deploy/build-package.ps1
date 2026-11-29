# -----------------------------------------------------------------------------
# Builds deploy/growtheduh-cpanel.zip — the file you upload to cPanel.
#
#   powershell -ExecutionPolicy Bypass -File deploy\build-package.ps1
#
# The zip contains the app with production dependencies and compiled CSS/JS.
# It does NOT contain your .env (secrets), node_modules, tests or local logs.
# -----------------------------------------------------------------------------
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$stage = Join-Path $env:TEMP 'growtheduh-package'
$zip = Join-Path $PSScriptRoot 'growtheduh-cpanel.zip'

Write-Host '1/4 Building CSS, JS and fonts...'
Push-Location $root
npm.cmd run build | Out-Host
Pop-Location

Write-Host '2/4 Copying project files...'
if (Test-Path $stage) { Remove-Item -Recurse -Force $stage }
New-Item -ItemType Directory -Path $stage | Out-Null
$exclude = @('node_modules', 'vendor', 'tests', '.git', '.env', 'deploy', '.phpunit.result.cache', '.idea', '.vscode')
Get-ChildItem -Force $root | Where-Object { $exclude -notcontains $_.Name } | ForEach-Object {
    Copy-Item -Recurse -Force $_.FullName (Join-Path $stage $_.Name)
}
# Empty runtime folders (keep structure, drop local data)
foreach ($dir in 'storage\logs', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views') {
    $p = Join-Path $stage $dir
    if (Test-Path $p) { Get-ChildItem -Force $p | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Recurse -Force }
}
Get-ChildItem -Force (Join-Path $stage 'public\uploads') | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Recurse -Force
# Local package/config caches reference dev-only packages; Laravel rebuilds them on the server.
Get-ChildItem -Force (Join-Path $stage 'bootstrap\cache') | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Force
# Notes for AI coding tools are not needed on the server.
Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $stage 'AGENTS.md'), (Join-Path $stage 'CLAUDE.md')
Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $stage 'public\hot')

Write-Host '3/4 Installing production PHP packages...'
Push-Location $stage
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts | Out-Host
Pop-Location

Write-Host '4/4 Creating zip...'
if (Test-Path $zip) { Remove-Item -Force $zip }
# Windows' tar writes standard zips with "/" separators. (PowerShell 5's
# Compress-Archive uses "\" which breaks extraction on Linux/cPanel servers.)
Push-Location $stage
& "$env:SystemRoot\System32\tar.exe" -a -c -f $zip *
if ($LASTEXITCODE -ne 0) { throw 'tar failed to create the zip' }
Pop-Location
Remove-Item -Recurse -Force $stage
$size = [math]::Round((Get-Item $zip).Length / 1MB, 1)
Write-Host "Done: $zip ($size MB)"
