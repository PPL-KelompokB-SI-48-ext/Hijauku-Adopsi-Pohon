[CmdletBinding()]
param(
    [switch] $SetupOnly,
    [ValidateRange(1024, 65535)] [int] $Port = 8001
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$script:phpCliArguments = @()
$environmentNames = @('APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DEMO_PASSWORD')
$savedEnvironment = @{}

foreach ($name in $environmentNames) {
    $item = Get-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
    if ($null -ne $item) {
        $savedEnvironment[$name] = [pscustomobject]@{ Exists = $true; Value = $item.Value }
    } else {
        $savedEnvironment[$name] = [pscustomobject]@{ Exists = $false; Value = $null }
    }
}

function Invoke-CheckedCommand {
    param(
        [Parameter(Mandatory)] [string] $Command,
        [Parameter(Mandatory)] [string[]] $Arguments
    )

    $commandArguments = @()

    if ($Command -ieq 'php') {
        $commandArguments += $script:phpCliArguments
    }

    $commandArguments += $Arguments
    & $Command @commandArguments

    if ($LASTEXITCODE -ne 0) {
        throw "Perintah gagal (exit code $LASTEXITCODE): $Command $($Arguments -join ' ')"
    }
}

Push-Location $repoRoot

try {
    if (-not (Test-Path -LiteralPath '.env')) {
        throw 'File .env belum ada. Ikuti docs/local-setup.md untuk menyiapkan aplikasi terlebih dahulu.'
    }

    if (-not (Get-Command 'php' -ErrorAction SilentlyContinue)) {
        throw "Perintah 'php' belum ditemukan. Pasang PHP 8.3 atau lebih baru, lalu buka terminal baru."
    }

    $phpModules = & php -m

    if ($LASTEXITCODE -ne 0) {
        throw 'PHP gagal menampilkan daftar ekstensi. Periksa instalasi PHP yang dipakai di PowerShell.'
    }

    $phpPath = (Get-Command 'php').Source
    $phpDirectory = Split-Path -Parent $phpPath
    $phpInfo = & php -i

    if ($LASTEXITCODE -ne 0) {
        throw 'Lokasi extension PHP tidak dapat dibaca. Periksa instalasi PHP yang dipakai di PowerShell.'
    }

    $extensionDirectoryLine = $phpInfo | Select-String -Pattern '^extension_dir\s*=>' | Select-Object -First 1

    if (-not $extensionDirectoryLine) {
        throw 'Lokasi extension PHP tidak dapat dibaca. Periksa instalasi PHP yang dipakai di PowerShell.'
    }

    $extensionDirectory = ($extensionDirectoryLine.Line -split '=>')[1].Trim()

    if (-not [System.IO.Path]::IsPathRooted($extensionDirectory)) {
        $extensionDirectory = Join-Path $phpDirectory $extensionDirectory
    }

    if ($phpModules -notcontains 'intl') {
        $intlExtension = Join-Path $extensionDirectory 'php_intl.dll'

        if (-not (Test-Path -LiteralPath $intlExtension)) {
            throw "PHP belum memuat intl dan file php_intl.dll tidak ditemukan di '$extensionDirectory'. Aktifkan ekstensi intl pada instalasi PHP yang dipakai, lalu ulangi script."
        }

        $script:phpCliArguments = @('-d', "extension=$intlExtension")
        $phpModulesWithIntl = & php @script:phpCliArguments -m

        if ($LASTEXITCODE -ne 0 -or $phpModulesWithIntl -notcontains 'intl') {
            throw 'Ekstensi PHP intl ditemukan, tetapi gagal dimuat. Periksa kecocokan versi PHP dan php_intl.dll.'
        }

        $phpModules = $phpModulesWithIntl
        Write-Host 'Ekstensi PHP intl dimuat untuk proses demo tanpa mengubah php.ini.'
    }

    if ($phpModules -contains 'Zend OPcache') {
        $script:phpCliArguments += @('-d', 'opcache.enable_cli=1')
        Write-Host 'OPcache CLI diaktifkan untuk mempercepat pemuatan halaman demo.'
    } else {
        $opcacheExtension = Join-Path $extensionDirectory 'php_opcache.dll'

        if (Test-Path -LiteralPath $opcacheExtension) {
            $opcacheArguments = @($script:phpCliArguments) + @('-d', "zend_extension=$opcacheExtension")
            $phpModulesWithOpcache = & php @opcacheArguments -m

            if ($LASTEXITCODE -eq 0 -and $phpModulesWithOpcache -contains 'Zend OPcache') {
                $script:phpCliArguments = $opcacheArguments + @('-d', 'opcache.enable_cli=1')
                Write-Host 'OPcache CLI dimuat untuk mempercepat pemuatan halaman demo.'
            } else {
                Write-Host 'OPcache tidak dapat dimuat; demo tetap berjalan tanpa optimasi cache PHP.'
            }
        } else {
            Write-Host 'OPcache tidak tersedia pada instalasi PHP ini; demo tetap berjalan.'
        }
    }

    if (Test-Path -LiteralPath 'bootstrap/cache/config.php') {
        throw 'Konfigurasi Laravel masih di-cache. Jalankan php artisan config:clear secara manual, lalu ulangi script demo.'
    }

    Write-Host 'Demo memakai database MySQL lokal khusus: hijauku_demo.'
    Write-Host 'File .env dan database yang namanya berbeda tidak diubah.'
    $confirmation = Read-Host "Ketik persis 'hijauku_demo' untuk membuat atau memperbarui database demo"

    if ($confirmation -cne 'hijauku_demo') {
        throw 'Nama database tidak cocok. Setup demo dibatalkan.'
    }

    # Proses ini hanya memakai MySQL lokal. Nilai asli di .env tetap dipertahankan.
    $env:APP_ENV = 'local'
    $env:DB_CONNECTION = 'mysql'
    $env:DB_HOST = '127.0.0.1'
    $env:DB_PORT = '3306'
    $env:DB_DATABASE = 'mysql'
    $env:DEMO_PASSWORD = 'demo-hijauku'

    Invoke-CheckedCommand -Command 'php' -Arguments @(
        'artisan',
        'tinker',
        '--no-interaction',
        '--execute',
        "DB::statement('CREATE DATABASE IF NOT EXISTS hijauku_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');"
    )

    $env:DB_DATABASE = 'hijauku_demo'
    Write-Host 'Menjalankan migration dan mengisi data contoh di hijauku_demo...'
    Invoke-CheckedCommand -Command 'php' -Arguments @('artisan', 'migrate', '--seed', '--no-interaction')

    Write-Host ''
    Write-Host 'Akun demo siap. Semua akun memakai password: demo-hijauku'
    Write-Host 'Pengelola: pengelola@hijauku.test'
    Write-Host 'Petugas:   petugas@hijauku.test'
    Write-Host 'Warga:     warga@hijauku.test'
    Write-Host "Alamat masuk: http://127.0.0.1:$Port/login"

    if (-not $SetupOnly) {
        Write-Host ''
        Write-Host 'Server berjalan. Tekan Ctrl+C untuk menghentikannya.'
        $laravelRouter = Join-Path $repoRoot 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'

        if (-not (Test-Path -LiteralPath $laravelRouter)) {
            throw 'Router server Laravel tidak ditemukan. Jalankan composer install, lalu ulangi script demo.'
        }

        Push-Location (Join-Path $repoRoot 'public')

        try {
            Invoke-CheckedCommand -Command 'php' -Arguments @('-S', "127.0.0.1:$Port", $laravelRouter)
        } finally {
            Pop-Location
        }
    }
} finally {
    foreach ($name in $environmentNames) {
        if ($savedEnvironment[$name].Exists) {
            Set-Item -LiteralPath "Env:$name" -Value $savedEnvironment[$name].Value
        } else {
            Remove-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
        }
    }

    Pop-Location
}
