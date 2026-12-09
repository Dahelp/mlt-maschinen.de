$ErrorActionPreference = 'Stop'
$pidFile = Join-Path $PSScriptRoot '.local\server.pid'
if (-not (Test-Path -LiteralPath $pidFile)) { Write-Output 'MLT server PID not found.'; exit 0 }
$serverProcessId = [int](Get-Content -LiteralPath $pidFile)
$serverProcess = Get-CimInstance Win32_Process -Filter "ProcessId=$serverProcessId" -ErrorAction SilentlyContinue
if ($serverProcess -and $serverProcess.Name -eq 'php.exe' -and $serverProcess.CommandLine.Contains($PSScriptRoot) -and $serverProcess.CommandLine.Contains('127.0.0.1:8088')) { Stop-Process -Id $serverProcessId; Write-Output 'MLT local server stopped.' } else { Write-Output 'The PID does not match this MLT server. No processes were stopped.' }
