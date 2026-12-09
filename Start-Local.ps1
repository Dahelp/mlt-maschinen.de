$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$phpBinary = 'C:\xampp82\php\php.exe'
if (-not (Test-Path -LiteralPath $phpBinary)) { throw 'PHP from XAMPP was not found. Edit phpBinary in Start-Local.ps1.' }
if (-not (Test-Path -LiteralPath (Join-Path $projectRoot 'storage\catalog.sqlite'))) { & $phpBinary (Join-Path $projectRoot 'cli.php') install; if ($LASTEXITCODE -ne 0) { throw 'Installation failed.' } }
$localDir = Join-Path $projectRoot '.local'
& $phpBinary (Join-Path $projectRoot 'cli.php') migrate
if ($LASTEXITCODE -ne 0) { throw 'Database upgrade failed.' }
New-Item -ItemType Directory -Force -Path $localDir | Out-Null
$existing = Get-NetTCPConnection -LocalPort 8088 -State Listen -ErrorAction SilentlyContinue
if ($existing) {
    $existingProcess = Get-CimInstance Win32_Process -Filter "ProcessId=$($existing[0].OwningProcess)"
    if ($existingProcess.CommandLine -and $existingProcess.CommandLine.Contains($projectRoot)) { Write-Output 'MLT is already running: http://127.0.0.1:8088'; exit 0 }
    throw 'Port 8088 is in use by another application. No processes were stopped.'
}
$serverArgs = @('-S', '127.0.0.1:8088', '-t', ('"' + (Join-Path $projectRoot 'public') + '"'), ('"' + (Join-Path $projectRoot 'router.php') + '"'))
$process = Start-Process -FilePath $phpBinary -ArgumentList $serverArgs -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $localDir 'server.stdout.log') -RedirectStandardError (Join-Path $localDir 'server.stderr.log')
$process.Id | Set-Content -LiteralPath (Join-Path $localDir 'server.pid')
Write-Output 'Site: http://127.0.0.1:8088'
Write-Output 'Admin: http://127.0.0.1:8088/admin'
Write-Output 'Access details are in .local\access.txt'
