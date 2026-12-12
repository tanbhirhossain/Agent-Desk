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
$runtimeLog = Join-Path $env:ProgramData 'AgentDesk\Runtime\logs\reverb.log'
$arguments = @('-d', 'extension=pdo_pgsql', 'artisan', 'reverb:start', '--host=127.0.0.1', '--port=8081', '--no-ansi', '--no-interaction')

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
        Write-SupervisorLog 'Starting Reverb bound to 127.0.0.1:8081.'
        & $phpPath @arguments 2>&1 | ForEach-Object { Write-SupervisorLog ([string]$_) }
        $exitCode = $LASTEXITCODE
        Write-SupervisorLog "Reverb exited with code $exitCode; retrying in five seconds."
    } catch {
        Write-SupervisorLog ("Reverb launch error: " + $_.Exception.Message)
    }

    Start-Sleep -Seconds 5
}
