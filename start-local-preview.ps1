param([switch]$NoBrowser)
$ErrorActionPreference = 'Stop'

# This starts only the isolated preview database created for this computer.
$xampp = 'C:\xampp'
$mysql = Join-Path $xampp 'mysql\bin\mysql.exe'
$mysqld = Join-Path $xampp 'mysql\bin\mysqld.exe'
$php = Join-Path $xampp 'php\php.exe'
$dbDir = Join-Path $env:USERPROFILE '.codex\visualizations\2026\12\07\01a2506e-5416-78a1-9692-f3bd0c2ff9fe\mysql-local'
$previewUrl = 'http://localhost:8080/'
$privateShortcut = Join-Path (Split-Path $PSScriptRoot -Parent) 'admin-local.url'

function Test-Port([string]$address, [int]$port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try {
        $pending = $client.BeginConnect($address, $port, $null, $null)
        if (-not $pending.AsyncWaitHandle.WaitOne(1000)) { return $false }
        $client.EndConnect($pending)
        return $true
    } catch { return $false } finally { $client.Close() }
}
function Get-DatabaseDirectory {
    try {
        $output = & $mysql --no-defaults --protocol=tcp --host=127.0.0.1 --port=3307 --user=root --batch --skip-column-names -e 'SELECT @@datadir' 2>$null
        if ($LASTEXITCODE -ne 0 -or -not $output) { return '' }
        return [System.IO.Path]::GetFullPath($output.Trim()).TrimEnd('\','/')
    } catch { return '' }
}
function Test-Website {
    try {
        $page = Invoke-WebRequest -Uri $previewUrl -UseBasicParsing -TimeoutSec 3
        return $page.StatusCode -eq 200 -and $page.Content -match 'SOUTHERN FRESH MEAT WHOLESALE'
    } catch { return $false }
}

try {
    foreach ($file in @($mysql, $mysqld, $php, (Join-Path $PSScriptRoot 'config\local-preview.php'))) {
        if (-not (Test-Path -LiteralPath $file -PathType Leaf)) { throw "Required file not found: $file" }
    }
    if (-not (Test-Path -LiteralPath $dbDir -PathType Container)) { throw "Preview database directory not found: $dbDir" }
    $expectedDir = [System.IO.Path]::GetFullPath($dbDir).TrimEnd('\','/')
    if (Test-Port '127.0.0.1' 3307) {
        if ((Get-DatabaseDirectory) -ine $expectedDir) { throw 'Port 3307 belongs to another database. No changes were made.' }
        Write-Host 'Preview database is already running.'
    } else {
        $dbArg = '--datadir=' + ($dbDir -replace '\\','/')
        Start-Process -FilePath $mysqld -ArgumentList '--no-defaults','--basedir=C:/xampp/mysql',$dbArg,'--port=3307','--bind-address=127.0.0.1','--console' -WorkingDirectory (Split-Path $mysqld) -WindowStyle Hidden | Out-Null
        $ready = $false
        for ($attempt = 0; $attempt -lt 15; $attempt++) {
            Start-Sleep -Seconds 1
            if ((Get-DatabaseDirectory) -ieq $expectedDir) { $ready = $true; break }
        }
        if (-not $ready) { throw 'Preview database could not be started. Existing data was not reset.' }
        Write-Host 'Preview database started.'
    }

    if (-not (Test-Website)) {
        if ((Test-Port '127.0.0.1' 8080) -or (Test-Port '::1' 8080)) { throw 'Port 8080 is in use by another website. Close that server and try again.' }
        Start-Process -FilePath $php -ArgumentList '-S','localhost:8080','local-router.php' -WorkingDirectory $PSScriptRoot -WindowStyle Hidden | Out-Null
        $ready = $false
        for ($attempt = 0; $attempt -lt 10; $attempt++) {
            Start-Sleep -Seconds 1
            if (Test-Website) { $ready = $true; break }
        }
        if (-not $ready) { throw 'Preview website could not be started.' }
        Write-Host 'Preview website started.'
    } else { Write-Host 'Preview website is already running.' }
    Write-Host "Ready: $previewUrl"
    if (-not $NoBrowser) {
        if (Test-Path -LiteralPath $privateShortcut -PathType Leaf) { Start-Process $privateShortcut }
        else { Start-Process $previewUrl }
    }
    exit 0
} catch {
    Write-Host "Could not start the preview: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
