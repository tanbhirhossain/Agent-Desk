$ErrorActionPreference = 'Continue'
$projectRoot = Split-Path -Parent $PSScriptRoot
$phpPath = $env:AGENTDESK_PHP_PATH
if ([string]::IsNullOrWhiteSpace($phpPath)) {
    $phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($phpCommand) {
        $phpPath = $phpCommand.Source
    } else {
        $phpPath = Join-Path $env:SystemDrive 'php83\php.exe'
    }
}
$runtimeLog = Join-Path $env:ProgramData 'AgentDesk\Runtime\logs\queue-worker.log'
$arguments = @('-d', 'extension=pdo_pgsql', 'artisan', 'queue:work', 'database', '--queue=default', '--sleep=3', '--tries=3', '--backoff=5', '--timeout=90', '--max-time=3600', '--max-jobs=1000', '--memory=128', '--no-ansi', '--no-interaction')

function Write-SupervisorLog([string]$Message) {
    try {
        $entry = '{0:yyyy-MM-ddTHH:mm:ss.fffZ} {1}' -f [DateTime]::UtcNow, $Message
        Add-Content -LiteralPath $runtimeLog -Value $entry -Encoding UTF8
    } catch {
        # Keep supervising even if diagnostics cannot be written.
    }
}

if (-not (Test-Path -LiteralPath $phpPath -PathType Leaf)) {
    Write-SupervisorLog 'PHP CLI executable is missing; supervisor will exit for Task Scheduler recovery.'
    exit 2
}

while ($true) {
    try {
        Set-Location -LiteralPath $projectRoot
        Write-SupervisorLog 'Starting Laravel database queue worker on the default queue.'
        & $phpPath @arguments 2>&1 | ForEach-Object { Write-SupervisorLog ([string]$_) }
        $exitCode = $LASTEXITCODE
        Write-SupervisorLog "Queue worker exited with code $exitCode; retrying in five seconds."
    } catch {
        Write-SupervisorLog ("Queue worker launch error: " + $_.Exception.Message)
    }

    Start-Sleep -Seconds 5
}
