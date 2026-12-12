$ErrorActionPreference = 'Stop'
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
$env:PATH = (Split-Path -Parent $phpPath) + [IO.Path]::PathSeparator + $env:PATH
Set-Location $projectRoot

function Get-EnvSetting([string]$Name) {
    $pattern = '^\s*' + [regex]::Escape($Name) + '\s*=(.*)$'

    foreach ($line in [IO.File]::ReadAllLines((Join-Path $projectRoot '.env'))) {
        if ($line -match $pattern) {
            $value = $Matches[1].Trim()

            if ($value.Length -ge 2 -and (($value[0] -eq '"' -and $value[$value.Length - 1] -eq '"') -or ($value[0] -eq "'" -and $value[$value.Length - 1] -eq "'"))) {
                $value = $value.Substring(1, $value.Length - 2)
            }

            return $value
        }
    }

    return $null
}

function Assert-EnvSetting([string]$Name, [string]$Expected) {
    $actual = Get-EnvSetting $Name

    if ($actual -ine $Expected) {
        throw "Required setting $Name is missing or differs from the approved development value; its current value was not displayed."
    }

    Write-Host "PASS $Name"
}

function Invoke-CheckedCommand([string]$Name, [scriptblock]$Command) {
    Write-Host "`n== $Name =="
    & $Command
    $exitCode = $LASTEXITCODE

    if ($exitCode -ne 0) {
        throw "$Name failed with exit code $exitCode. No Windows services, scheduled tasks, or migrations were changed."
    }
}

$envPath = Join-Path $projectRoot '.env'
if (-not (Test-Path -LiteralPath $envPath -PathType Leaf)) {
    throw 'Ignored .env file is missing. Copy .env.example and generate credentials before running checks.'
}

& git check-ignore --quiet -- .env
if ($LASTEXITCODE -ne 0) {
    throw '.env is not ignored by Git.'
}
Write-Host 'PASS .env is ignored by Git'

foreach ($setting in @{
    APP_DEBUG = 'false'
    DB_CONNECTION = 'pgsql'
    CACHE_STORE = 'database'
    SESSION_DRIVER = 'database'
    SESSION_ENCRYPT = 'true'
    QUEUE_CONNECTION = 'database'
    FILESYSTEM_DISK = 's3'
    AWS_DEFAULT_REGION = 'us-east-1'
    AWS_BUCKET = 'agentdesk-private'
    AWS_ENDPOINT = 'http://127.0.0.1:8333'
    AWS_USE_PATH_STYLE_ENDPOINT = 'true'
    BROADCAST_CONNECTION = 'reverb'
    REVERB_HOST = '127.0.0.1'
    REVERB_PORT = '8081'
    REVERB_SCHEME = 'http'
    REVERB_SERVER_HOST = '127.0.0.1'
    REVERB_SERVER_PORT = '8081'
    REVERB_ALLOWED_ORIGINS = 'localhost,127.0.0.1'
    LOG_STACK = 'daily'
    LOG_LEVEL = 'info'
    LOG_DAILY_DAYS = '14'
}.GetEnumerator()) {
    Assert-EnvSetting $setting.Key $setting.Value
}

$appKey = Get-EnvSetting 'APP_KEY'
if ($appKey -notmatch '^base64:[A-Za-z0-9+/=]{32,}$') {
    throw 'APP_KEY is missing or not a generated Laravel key; its value was not displayed.'
}
Write-Host 'PASS APP_KEY is present (value withheld)'

$s3AccessKey = Get-EnvSetting 'AWS_ACCESS_KEY_ID'
$s3SecretKey = Get-EnvSetting 'AWS_SECRET_ACCESS_KEY'
if ($s3AccessKey.Length -lt 20 -or $s3SecretKey.Length -lt 40) {
    throw 'Local S3 credentials are missing or too short; values were not displayed.'
}
Write-Host 'PASS local S3 credentials are present (values withheld)'

if (-not (Test-NetConnection -ComputerName 127.0.0.1 -Port 8333 -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    throw 'The approved local S3 endpoint is not listening on 127.0.0.1:8333.'
}
Write-Host 'PASS local S3 endpoint is listening on loopback'

$appEnvironment = Get-EnvSetting 'APP_ENV'
$secureCookie = Get-EnvSetting 'SESSION_SECURE_COOKIE'
if ($appEnvironment -ieq 'production' -and $secureCookie -ine 'true') {
    throw 'SESSION_SECURE_COOKIE must be true for production HTTPS.'
}

$forbiddenSids = @('S-1-1-0', 'S-1-5-11', 'S-1-5-32-545')
foreach ($rule in (Get-Acl -LiteralPath $envPath).Access) {
    if ($rule.AccessControlType -ne [Security.AccessControl.AccessControlType]::Allow) {
        continue
    }

    try {
        $sid = $rule.IdentityReference.Translate([Security.Principal.SecurityIdentifier]).Value
    } catch {
        continue
    }

    if ($forbiddenSids -contains $sid) {
        throw '.env has an allow rule for a broad Windows principal; review its ACL without printing credentials.'
    }
}
Write-Host 'PASS .env ACL has no broad Users/Everyone/Authenticated Users allow rule'

$runtimeUser = Get-LocalUser -Name 'AgentDeskRuntime' -ErrorAction SilentlyContinue
if (-not $runtimeUser) {
    throw 'The dedicated non-administrator AgentDeskRuntime account is missing.'
}
$runtimeAccount = "$env:COMPUTERNAME\AgentDeskRuntime"
$runtimeSid = $runtimeUser.SID.Value
$adminMembership = Get-LocalGroupMember -Group 'Administrators' -ErrorAction SilentlyContinue | Where-Object { $_.Name -ieq $runtimeAccount }
if ($adminMembership) {
    throw 'AgentDeskRuntime must not be a member of local Administrators.'
}
$envAcl = Get-Acl -LiteralPath $envPath
$runtimeCanReadEnv = $false
foreach ($rule in $envAcl.Access) {
    if ($rule.AccessControlType -ne [Security.AccessControl.AccessControlType]::Allow) { continue }
    try { $ruleSid = $rule.IdentityReference.Translate([Security.Principal.SecurityIdentifier]).Value } catch { continue }
    if ($ruleSid -eq $runtimeSid) { $runtimeCanReadEnv = $true }
}
if (-not $runtimeCanReadEnv) {
    throw 'The dedicated runtime identity cannot read .env; no credentials were displayed.'
}
Write-Host 'PASS dedicated runtime account is non-admin and has explicit .env read access'

$s3ConfigPath = Join-Path $env:ProgramData 'AgentDesk\SeaweedFS\config\s3.json'
if (-not (Test-Path -LiteralPath $s3ConfigPath -PathType Leaf)) {
    throw 'SeaweedFS S3 config is missing.'
}
$s3ConfigAcl = Get-Acl -LiteralPath $s3ConfigPath
if (-not $s3ConfigAcl.AreAccessRulesProtected) {
    throw 'SeaweedFS s3.json still inherits ACLs; its credential-bearing file must have inheritance disabled.'
}
$allowedS3Sids = @('S-1-5-18', 'S-1-5-32-544', 'S-1-5-19')
$observedS3Sids = @()
foreach ($rule in $s3ConfigAcl.Access) {
    if ($rule.AccessControlType -ne [Security.AccessControl.AccessControlType]::Allow) {
        throw 'SeaweedFS s3.json has an unexpected deny ACL; review it manually.'
    }
    try { $ruleSid = $rule.IdentityReference.Translate([Security.Principal.SecurityIdentifier]).Value } catch { throw 'SeaweedFS s3.json has an unresolved ACL principal.' }
    if ($allowedS3Sids -notcontains $ruleSid) {
        throw 'SeaweedFS s3.json grants access to an unapproved principal.'
    }
    $observedS3Sids += $ruleSid
}
foreach ($sid in $allowedS3Sids) {
    if ($observedS3Sids -notcontains $sid) { throw 'SeaweedFS s3.json is missing an expected service/admin ACL.' }
}
$s3ConfigData = [IO.File]::ReadAllText($s3ConfigPath, [Text.Encoding]::UTF8) | ConvertFrom-Json
$s3Identity = @($s3ConfigData.identities | Where-Object { $_.name -eq 'agentdesk_app' }) | Select-Object -First 1
$requiredS3Actions = @(
    'Read:agentdesk-private',
    'Write:agentdesk-private',
    'List:agentdesk-private',
    'WriteAcp:agentdesk-private',
    'ReadAcp:agentdesk-private'
)
$actualS3Actions = @($s3Identity.actions)
if (-not $s3Identity -or @($s3Identity.credentials).Count -eq 0 -or $actualS3Actions.Count -ne $requiredS3Actions.Count) {
    throw 'The S3 application identity or its bucket-scoped actions are missing.'
}
foreach ($action in $requiredS3Actions) {
    if ($actualS3Actions -notcontains $action) {
        throw 'The S3 application identity must remain limited to the private AgentDesk bucket.'
    }
}
Write-Host 'PASS SeaweedFS identity is bucket-scoped, includes ACL metadata access, and file ACL is limited to Local Service, SYSTEM, and Administrators'

$storageAcl = Get-Acl -LiteralPath (Join-Path $projectRoot 'storage')
if (-not $storageAcl.AreAccessRulesProtected) {
    throw 'Laravel storage ACL inherits from the broad site tree; review it before use.'
}
Write-Host 'PASS Laravel storage ACL inheritance is restricted'

$runtimeTasks = @{
    'AgentDesk-ObjectStorage' = 'LOCAL SERVICE'
    'AgentDesk-Reverb' = 'AgentDeskRuntime'
    'AgentDesk-QueueWorker' = 'AgentDeskRuntime'
}
foreach ($taskName in $runtimeTasks.Keys) {
    $task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
    if (-not $task) { throw "Required scheduled task $taskName is missing." }
    if ($task.State -ne 'Running') { throw "Required scheduled task $taskName is not running." }
    if ($taskName -eq 'AgentDesk-ObjectStorage') {
        if ($task.Principal.UserId -ine $runtimeTasks[$taskName]) {
            throw "Scheduled task $taskName has an unexpected run-as identity."
        }
    } elseif ($task.Principal.UserId -notmatch '(^|\\)AgentDeskRuntime$') {
        throw "Scheduled task $taskName has an unexpected run-as identity."
    }
}
Write-Host 'PASS object storage, Reverb, and queue-worker tasks are running under their approved identities'

$s3Listeners = @(Get-NetTCPConnection -LocalPort 8333 -State Listen -ErrorAction SilentlyContinue)
if ($s3Listeners.Count -eq 0 -or @($s3Listeners | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') }).Count -gt 0) {
    throw 'The S3 listener must exist and remain loopback-only on port 8333.'
}
$reverbListeners = @(Get-NetTCPConnection -LocalPort 8081 -State Listen -ErrorAction SilentlyContinue)
if ($reverbListeners.Count -eq 0 -or @($reverbListeners | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') }).Count -gt 0) {
    throw 'The Reverb listener must exist and remain loopback-only on port 8081.'
}
$reverbKey = Get-EnvSetting 'REVERB_APP_KEY'
$reverbSecret = Get-EnvSetting 'REVERB_APP_SECRET'
$reverbAppId = Get-EnvSetting 'REVERB_APP_ID'
if ([string]::IsNullOrWhiteSpace($reverbAppId) -or [string]::IsNullOrWhiteSpace($reverbKey) -or [string]::IsNullOrWhiteSpace($reverbSecret) -or $reverbKey.Length -lt 32 -or $reverbSecret.Length -lt 48) {
    throw 'Reverb application credentials are missing or too short; values were not displayed.'
}
Write-Host 'PASS Reverb uses generated app credentials and loopback-only listener'

$allProcesses = @(Get-CimInstance Win32_Process -ErrorAction SilentlyContinue)
$reverbSupervisorIds = @($allProcesses | Where-Object { $_.CommandLine -match 'supervise-reverb\.ps1' } | ForEach-Object { $_.ProcessId.ToString() })
$queueSupervisorIds = @($allProcesses | Where-Object { $_.CommandLine -match 'supervise-queue-worker\.ps1' } | ForEach-Object { $_.ProcessId.ToString() })
$reverbProcess = @($allProcesses | Where-Object { $reverbSupervisorIds -contains $_.ParentProcessId.ToString() -and $_.ExecutablePath -ieq $phpPath -and $_.CommandLine -match 'artisan\s+reverb:start' })
$queueProcess = @($allProcesses | Where-Object { $queueSupervisorIds -contains $_.ParentProcessId.ToString() -and $_.ExecutablePath -ieq $phpPath -and $_.CommandLine -match 'artisan\s+queue:work' })
if ($reverbProcess.Count -eq 0 -or $queueProcess.Count -eq 0) {
    throw 'The supervised Reverb or Laravel queue-worker PHP child process is missing.'
}
Write-Host 'PASS supervised Reverb and database queue-worker processes are present'

Invoke-CheckedCommand 'PHP 8.3+' { php -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" }
# Prefer IPv4 for Composer network checks on hosts with unreliable IPv6 routes.
$env:COMPOSER_IPRESOLVE = '4'
Invoke-CheckedCommand 'Per-process PostgreSQL driver' { php -d extension=pdo_pgsql -r "exit(extension_loaded('pdo_pgsql') ? 0 : 1);" }
Invoke-CheckedCommand 'Composer manifest validation' { composer validate --strict --no-check-publish --no-interaction }
Write-Host "`n== Composer audit =="
$auditOutput = & composer audit --no-interaction 2>&1
$auditExitCode = $LASTEXITCODE
$auditOutput | ForEach-Object { Write-Host $_ }
if ($auditExitCode -ne 0) {
    $auditText = $auditOutput -join "`n"
    if ($auditText -match 'curl error 28|Connection time(d)? out|timed out|Could not resolve host|Failed to download.*security-advisories') {
        Write-Warning 'The live Packagist advisory endpoint is unreachable. Retrying with Composer --ignore-unreachable; this fallback is not a fresh online advisory check.'
        Invoke-CheckedCommand 'Composer audit (unreachable advisory endpoint)' { composer audit --no-interaction --ignore-unreachable }
    } else {
        throw "Composer audit failed with exit code $auditExitCode. No Windows services, scheduled tasks, or migrations were changed."
    }
} else {
    Write-Host 'PASS Composer audit completed with live advisory lookup'
}
Invoke-CheckedCommand 'PHP format check' { composer format-check --no-interaction }
Invoke-CheckedCommand 'PHP static analysis' { composer analyse }
Invoke-CheckedCommand 'PHP tests (SQLite)' { composer test -- --no-ansi }
$probeQueue = 'agentdesk_foundation_probe_' + [Guid]::NewGuid().ToString('N')
Invoke-CheckedCommand 'Windows database queue worker (isolated empty queue)' { php -d extension=pdo_pgsql artisan queue:work database --once --queue=$probeQueue --sleep=0 --tries=1 --no-ansi --no-interaction }

Write-Host "`n== PostgreSQL migration status (read-only) =="
$migrationOutput = & php -d extension=pdo_pgsql artisan migrate:status --no-ansi 2>&1
$migrationExitCode = $LASTEXITCODE
$migrationOutput | ForEach-Object { Write-Host $_ }
if ($migrationExitCode -ne 0) {
    throw 'PostgreSQL migration status failed. No migrations were applied.'
}
if (($migrationOutput -join "`n") -match '\bPending\b') {
    throw 'Pending migrations remain. This check does not apply migrations.'
}

Write-Host "`nFoundation checks passed. This script does not apply migrations or change Windows services or scheduled tasks."
