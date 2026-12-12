$ErrorActionPreference = 'Stop'
$taskNames = @('AgentDesk-ObjectStorage', 'AgentDesk-Reverb', 'AgentDesk-QueueWorker')
$phpPath = $env:AGENTDESK_PHP_PATH
if ([string]::IsNullOrWhiteSpace($phpPath)) {
    $phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($phpCommand) {
        $phpPath = $phpCommand.Source
    } else {
        $phpPath = Join-Path $env:SystemDrive 'php83\php.exe'
    }
}
$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = [Security.Principal.WindowsPrincipal]::new($identity)
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Run scripts\boot.ps1 from an elevated PowerShell session.'
}

function Test-LocalPort([int]$Port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try {
        $async = $client.BeginConnect([System.Net.IPAddress]::Loopback, $Port, $null, $null)
        if (-not $async.AsyncWaitHandle.WaitOne(1000)) { return $false }
        $client.EndConnect($async)
        return $client.Connected
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

# Validate all prerequisites before starting anything. This script is Windows-native and never runs Docker,
# Composer, or database migrations. IIS/public HTTPS is intentionally a separate pending Gate 0 item.
$tasks = @{}
foreach ($name in $taskNames) {
    $task = Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
    if (-not $task) {
        throw "Required startup task $name is missing. Run scripts\provision-runtime-tasks.ps1 as Administrator first. No tasks were started."
    }
    $tasks[$name] = $task
}

$databaseService = Get-Service -Name 'postgresql-x64-16' -ErrorAction Stop
if ($databaseService.Status -ne 'Running') {
    Start-Service -Name 'postgresql-x64-16'
}
$databaseDeadline = [DateTime]::UtcNow.AddSeconds(45)
do {
    $databaseReady = Test-LocalPort 5432
    if ($databaseReady) { break }
    Start-Sleep -Seconds 2
} while ([DateTime]::UtcNow -lt $databaseDeadline)
if (-not $databaseReady) { throw 'PostgreSQL did not become available on its loopback listener at 127.0.0.1:5432.' }

foreach ($name in $taskNames) {
    if ($tasks[$name].State -ne 'Running') {
        Start-ScheduledTask -TaskName $name
    }
}

$deadline = [DateTime]::UtcNow.AddSeconds(90)
do {
    $allRunning = $true
    foreach ($name in $taskNames) {
        if ((Get-ScheduledTask -TaskName $name).State -ne 'Running') { $allRunning = $false }
    }
    if ($allRunning) { break }
    Start-Sleep -Seconds 2
} while ([DateTime]::UtcNow -lt $deadline)
if (-not $allRunning) {
    throw 'One or more AgentDesk startup tasks did not reach Running state; inspect Task Scheduler results and restricted runtime logs.'
}

$listenerDeadline = [DateTime]::UtcNow.AddSeconds(60)
do {
    $s3Ready = Test-LocalPort 8333
    $reverbReady = Test-LocalPort 8081
    if ($s3Ready -and $reverbReady) { break }
    Start-Sleep -Seconds 2
} while ([DateTime]::UtcNow -lt $listenerDeadline)
if (-not $s3Ready) { throw 'SeaweedFS is not listening on 127.0.0.1:8333.' }
if (-not $reverbReady) { throw 'Reverb is not listening on 127.0.0.1:8081.' }

$processes = @(Get-CimInstance Win32_Process -ErrorAction Stop)
$reverbSupervisorIds = @($processes | Where-Object { $_.CommandLine -match 'supervise-reverb\.ps1' } | ForEach-Object { $_.ProcessId.ToString() })
$queueSupervisorIds = @($processes | Where-Object { $_.CommandLine -match 'supervise-queue-worker\.ps1' } | ForEach-Object { $_.ProcessId.ToString() })
$reverbChildren = @($processes | Where-Object { $reverbSupervisorIds -contains $_.ParentProcessId.ToString() -and $_.ExecutablePath -ieq $phpPath -and $_.CommandLine -match 'artisan\s+reverb:start' })
$queueChildren = @($processes | Where-Object { $queueSupervisorIds -contains $_.ParentProcessId.ToString() -and $_.ExecutablePath -ieq $phpPath -and $_.CommandLine -match 'artisan\s+queue:work' })
if ($reverbChildren.Count -eq 0) { throw 'The Reverb listener has no supervised PHP child process.' }
if ($queueChildren.Count -eq 0) { throw 'The queue-worker task has no supervised PHP child process.' }

Write-Host 'AgentDesk Windows runtime is ready: object storage, Reverb, and the database queue worker are supervised by Task Scheduler.'
Write-Host 'S3 and Reverb are loopback-only. This does not claim IIS/public HTTPS is configured.'
