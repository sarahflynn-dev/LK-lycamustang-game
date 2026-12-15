# Starts Lyca Mustang (PHP) for local development:
#   - a private MariaDB on 127.0.0.1:3307 (data in storage\localdb), separate from any other MySQL on this PC
#   - the site on http://localhost:8001
# The first run also installs dependencies, writes .env and creates the tables.
# Uses the PHP and MariaDB programs that ship with XAMPP. Ctrl+C stops the site and the database it started.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$mysqlBin = 'C:\xampp\mysql\bin'
$env:Path  = "$mysqlBin;$env:Path"   # Laravel needs the mysql client to create the tables
$dataDir  = Join-Path $PSScriptRoot 'storage\localdb'
$admin    = @('--no-defaults', '--protocol=tcp', '-h', '127.0.0.1', '-P', '3307', '-u', 'root')

function Test-Port($port) {
    $client = New-Object System.Net.Sockets.TcpClient
    try { $client.Connect('127.0.0.1', $port); return $true } catch { return $false } finally { $client.Close() }
}

if (-not (Test-Path 'vendor')) {
    composer install --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Could not install the PHP dependencies.' }
}
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    php artisan key:generate
}

$firstRun = -not (Test-Path (Join-Path $dataDir 'mysql'))
if ($firstRun) {
    Write-Host 'Creating the local database...'
    & "$mysqlBin\mysql_install_db.exe" "--datadir=$dataDir" --silent
    if ($LASTEXITCODE -ne 0) { throw 'Could not create the database folder.' }
}

$db = $null
if (-not (Test-Port 3307)) {
    # The first start right after the folder is created can fail, so try up to three times.
    for ($attempt = 1; $attempt -le 3 -and -not (Test-Port 3307); $attempt++) {
        $db = Start-Process "$mysqlBin\mysqld.exe" -PassThru -WindowStyle Hidden -ArgumentList @(
            '--no-defaults', "`"--datadir=$dataDir`"", '--port=3307', '--bind-address=127.0.0.1',
            '--character-set-server=utf8mb4', '--collation-server=utf8mb4_unicode_ci')
        for ($i = 0; $i -lt 60 -and -not $db.HasExited -and -not (Test-Port 3307); $i++) { Start-Sleep -Milliseconds 500 }
    }
    if (-not (Test-Port 3307)) { throw "The database did not start. See the .err file in $dataDir" }
}

try {
    & "$mysqlBin\mysql.exe" @admin -e 'CREATE DATABASE IF NOT EXISTS lycawilds CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    if ($LASTEXITCODE -ne 0) { throw 'Could not reach the database.' }
    php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Could not create or update the tables.' }
    if ($firstRun) {
        foreach ($step in @(@('add-site-settings'), @('add-text-pages'), @('copy-default-images'), @('update-extension-tracker'))) {
            php artisan @step --no-interaction
            if ($LASTEXITCODE -ne 0) { throw "Setup step failed: $($step[0])" }
        }
        Write-Host 'Setup finished. Create your admin account with: php artisan setup-admin-user'
    }
    php artisan serve --host=localhost --port=8001
} finally {
    if ($db -and -not $db.HasExited) { & "$mysqlBin\mysqladmin.exe" @admin shutdown }
}
