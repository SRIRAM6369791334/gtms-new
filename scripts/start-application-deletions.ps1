# Starts only the document cleanup worker and the Laravel scheduler for this local checkout.
$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$artisan = Join-Path $project 'artisan'
$php = (Get-Command php.exe -CommandType Application | Select-Object -First 1).Source

function Start-GtmsCleanupProcess([string]$Arguments, [string]$LogName) {
    $command = '"' + $artisan + '" ' + $Arguments
    $active = Get-CimInstance Win32_Process -Filter "Name='php.exe'" |
        Where-Object { $_.CommandLine -and $_.CommandLine.Contains($command) }
    if ($active) {
        Write-Output "$LogName already running ($($active.ProcessId))"
        return
    }
    $log = Join-Path $project "storage\logs\$LogName"
    $process = Start-Process -FilePath $php -ArgumentList $command -WorkingDirectory $project -WindowStyle Hidden -PassThru -RedirectStandardOutput "$log.log" -RedirectStandardError "$log-error.log"
    if ($process.WaitForExit(1000)) {
        throw "$LogName exited. Check $log-error.log."
    }
    Write-Output "$LogName started ($($process.Id))"
}

Start-GtmsCleanupProcess 'queue:work database --queue=application-deletions --sleep=2 --rest=2 --timeout=90 --tries=4' 'application-deletions'
Start-GtmsCleanupProcess 'schedule:work' 'application-scheduler'
