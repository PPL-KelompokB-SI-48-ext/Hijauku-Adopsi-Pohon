[CmdletBinding()]
param([ValidateRange(1024, 65535)] [int] $Port = 8000)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$php = (Get-Command php -ErrorAction Stop).Source
$phpModules = & $php -m
if ($LASTEXITCODE -ne 0) { throw 'Gagal membaca modul PHP.' }

$phpArguments = @()
foreach ($module in 'intl', 'pdo_pgsql') {
    if ($phpModules -contains $module) { continue }
    $dll = Join-Path (Split-Path -Parent $php) "ext/php_$module.dll"
    if (-not (Test-Path -LiteralPath $dll)) {
        throw "Ekstensi $module tidak ditemukan pada instalasi PHP yang aktif."
    }
    $phpArguments += '-d', "extension=$dll"
}

$router = Join-Path $repoRoot 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
if (-not (Test-Path -LiteralPath $router)) { throw 'Jalankan composer install lebih dulu.' }

Push-Location (Join-Path $repoRoot 'public')
try {
    & $php @phpArguments -S "127.0.0.1:$Port" $router
    exit $LASTEXITCODE
} finally {
    Pop-Location
}
