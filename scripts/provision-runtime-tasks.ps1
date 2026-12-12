$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot '.env'
$phpPath = $env:AGENTDESK_PHP_PATH
if ([string]::IsNullOrWhiteSpace($phpPath)) {
    $phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($phpCommand) {
        $phpPath = $phpCommand.Source
    } else {
        $phpPath = Join-Path $env:SystemDrive 'php83\php.exe'
    }
}
$objectStoreConfig = Join-Path $env:ProgramData 'AgentDesk\SeaweedFS\config\s3.json'
$accountName = 'AgentDeskRuntime'
$account = "$env:COMPUTERNAME\$accountName"
$runtimeLogDirectory = Join-Path $env:ProgramData 'AgentDesk\Runtime\logs'

function Get-EnvSetting([string]$Name) {
    $pattern = '^\s*' + [regex]::Escape($Name) + '\s*=(.*)$'
    foreach ($line in [IO.File]::ReadAllLines($envPath)) {
        if ($line -match $pattern) {
            $value = $Matches[1].Trim()
            if ($value.Length -ge 2 -and (($value[0] -eq '"' -and $value[$value.Length - 1] -eq '"') -or ($value[0] -eq "'" -and $value[$value.Length - 1] -eq "'"))) {
                return $value.Substring(1, $value.Length - 2)
            }
            return $value
        }
    }
    return $null
}

function Invoke-Icacls([string[]]$Arguments, [string]$Label) {
    & "$env:SystemRoot\System32\icacls.exe" @Arguments | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Failed to apply the required ACL for $Label."
    }
}

foreach ($path in @($envPath, $phpPath, $objectStoreConfig, (Join-Path $projectRoot 'config\reverb.php'), (Join-Path $projectRoot 'config\broadcasting.php'))) {
    if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
        throw "Required runtime file is missing: $path. No runtime tasks were registered."
    }
}

foreach ($name in @('REVERB_APP_ID', 'REVERB_APP_KEY', 'REVERB_APP_SECRET')) {
    if ([string]::IsNullOrWhiteSpace((Get-EnvSetting $name))) {
        throw "Required Reverb setting $name is missing; its value was not displayed."
    }
}
if ((Get-EnvSetting 'REVERB_SERVER_HOST') -ne '127.0.0.1' -or (Get-EnvSetting 'REVERB_SERVER_PORT') -ne '8081') {
    throw 'Reverb must be configured for the approved loopback listener 127.0.0.1:8081.'
}
if ((Get-EnvSetting 'QUEUE_CONNECTION') -ne 'database') {
    throw 'The Windows worker is configured for the database queue; no task was registered.'
}
if (-not (Get-ScheduledTask -TaskName 'AgentDesk-ObjectStorage' -ErrorAction SilentlyContinue)) {
    throw 'The AgentDesk-ObjectStorage startup task is missing.'
}
if (-not (Get-Command New-LocalUser -ErrorAction SilentlyContinue)) {
    throw 'The Windows LocalAccounts module is unavailable; no runtime task was registered.'
}

$listener = Get-NetTCPConnection -LocalPort 8081 -State Listen -ErrorAction SilentlyContinue
$existingReverbTask = Get-ScheduledTask -TaskName 'AgentDesk-Reverb' -ErrorAction SilentlyContinue
if ($listener -and -not $existingReverbTask) {
    throw 'Port 8081 is already in use by an unrelated process; no runtime task was registered.'
}

# Keep SeaweedFS's credential-bearing S3 config readable only by its service identity and administrators.
Invoke-Icacls @($objectStoreConfig, '/inheritance:r') 'SeaweedFS S3 config'
Invoke-Icacls @($objectStoreConfig, '/grant:r', 'NT AUTHORITY\LOCAL SERVICE:(R)', 'NT AUTHORITY\SYSTEM:(F)', 'BUILTIN\Administrators:(F)') 'SeaweedFS S3 config'

# Create a dedicated non-administrator identity. Its password is generated in memory, never displayed or written
# to a file, and passed to Task Scheduler's protected credential store for startup logon.
$randomBytes = [byte[]]::new(48)
$rng = [Security.Cryptography.RandomNumberGenerator]::Create()
try { $rng.GetBytes($randomBytes) } finally { $rng.Dispose() }
$plainPassword = [Convert]::ToBase64String($randomBytes) + '!Aa1'
$securePassword = ConvertTo-SecureString $plainPassword -AsPlainText -Force
$localUser = Get-LocalUser -Name $accountName -ErrorAction SilentlyContinue
if ($localUser) {
    $inAdministrators = Get-LocalGroupMember -Group 'Administrators' -ErrorAction SilentlyContinue | Where-Object { $_.Name -ieq $account }
    if ($inAdministrators) {
        $securePassword.Dispose()
        throw 'The existing AgentDeskRuntime identity is an administrator; no task was registered.'
    }
    Set-LocalUser -Name $accountName -Password $securePassword -PasswordNeverExpires $true
    Enable-LocalUser -Name $accountName
} else {
    New-LocalUser -Name $accountName -Password $securePassword -Description 'AgentDesk Reverb and queue worker runtime' -AccountNeverExpires -PasswordNeverExpires -UserMayNotChangePassword | Out-Null
}
$securePassword.Dispose()
$randomBytes = $null

# Grant only the batch-logon user right needed by Task Scheduler, preserving every other exported right.
$accountSid = (Get-LocalUser -Name $accountName).SID.Value
$rightsFile = Join-Path $env:TEMP 'agentdesk-runtime-rights.inf'
& secedit.exe /export /cfg $rightsFile /areas USER_RIGHTS | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Could not export local user-rights policy; no runtime task was registered.' }
$rightsLines = [Collections.Generic.List[string]]::new()
[IO.File]::ReadAllLines($rightsFile) | ForEach-Object { $rightsLines.Add($_) }
$batchRightIndex = -1
for ($i = 0; $i -lt $rightsLines.Count; $i++) {
    if ($rightsLines[$i] -match '^SeBatchLogonRight\s*=') { $batchRightIndex = $i; break }
}
if ($batchRightIndex -lt 0) { throw 'SeBatchLogonRight was not found; no runtime task was registered.' }
if ($rightsLines[$batchRightIndex] -notmatch [regex]::Escape($accountName) -and $rightsLines[$batchRightIndex] -notmatch [regex]::Escape($accountSid)) {
    $rightsLines[$batchRightIndex] = $rightsLines[$batchRightIndex] + ',*' + $accountSid
    [IO.File]::WriteAllLines($rightsFile, $rightsLines, [Text.Encoding]::Unicode)
    $policyDb = Join-Path $env:SystemRoot 'security\database\agentdesk-runtime.sdb'
    & secedit.exe /configure /db $policyDb /cfg $rightsFile /areas USER_RIGHTS /quiet
    if ($LASTEXITCODE -ne 0) { throw 'Could not grant AgentDeskRuntime batch logon; no runtime task was registered.' }
}

# Runtime processes need read/execute on code, read-only access to .env, and write access only to runtime state.
Invoke-Icacls @($projectRoot, '/grant', "${account}:(OI)(CI)(RX)") 'AgentDesk project read access'
Invoke-Icacls @($envPath, '/grant:r', "${account}:(R)") 'AgentDesk environment read access'
Invoke-Icacls @('C:\php83', '/grant', "${account}:(OI)(CI)(RX)", '/T', '/C') 'PHP runtime read access'

$storagePath = Join-Path $projectRoot 'storage'
$cachePath = Join-Path $projectRoot 'bootstrap\cache'
foreach ($path in @($storagePath, $cachePath, $runtimeLogDirectory)) {
    New-Item -ItemType Directory -Path $path -Force | Out-Null
    Invoke-Icacls @($path, '/inheritance:r') "$path inheritance removal"
    Invoke-Icacls @($path, '/grant:r', "${account}:(OI)(CI)(M)", 'NT AUTHORITY\SYSTEM:(OI)(CI)(F)', 'BUILTIN\Administrators:(OI)(CI)(F)') "$path restricted runtime ACL"
}

$powerShell = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe'
function Register-AgentDeskTask([string]$TaskName, [string]$ScriptPath, [int]$DelaySeconds, [string]$Description, [string]$TaskPassword) {
    $arguments = '-NoLogo -NoProfile -NonInteractive -ExecutionPolicy Bypass -File "' + $ScriptPath + '"'
    $action = New-ScheduledTaskAction -Execute $powerShell -Argument $arguments
    $trigger = New-ScheduledTaskTrigger -AtStartup -RandomDelay (New-TimeSpan -Seconds $DelaySeconds)
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit ([TimeSpan]::Zero) -MultipleInstances IgnoreNew -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1)
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -User $account -Password $TaskPassword -RunLevel Limited -Description $Description -Force | Out-Null
}

Register-AgentDeskTask 'AgentDesk-Reverb' (Join-Path $PSScriptRoot 'supervise-reverb.ps1') 45 'Supervise the loopback-only AgentDesk Reverb server.' $plainPassword
Register-AgentDeskTask 'AgentDesk-QueueWorker' (Join-Path $PSScriptRoot 'supervise-queue-worker.ps1') 60 'Supervise the AgentDesk Laravel database queue worker.' $plainPassword
$plainPassword = $null

foreach ($taskName in @('AgentDesk-Reverb', 'AgentDesk-QueueWorker')) {
    Start-ScheduledTask -TaskName $taskName
}

$deadline = [DateTime]::UtcNow.AddSeconds(90)
do {
    $reverbState = (Get-ScheduledTask -TaskName 'AgentDesk-Reverb').State
    $queueState = (Get-ScheduledTask -TaskName 'AgentDesk-QueueWorker').State
    if ($reverbState -eq 'Running' -and $queueState -eq 'Running') { break }
    Start-Sleep -Seconds 2
} while ([DateTime]::UtcNow -lt $deadline)
if ($reverbState -ne 'Running' -or $queueState -ne 'Running') {
    $reverbInfo = Get-ScheduledTaskInfo -TaskName 'AgentDesk-Reverb'
    $queueInfo = Get-ScheduledTaskInfo -TaskName 'AgentDesk-QueueWorker'
    throw "Runtime task launch failed (Reverb state/result: $reverbState/$($reverbInfo.LastTaskResult); queue state/result: $queueState/$($queueInfo.LastTaskResult))."
}

$listenerDeadline = [DateTime]::UtcNow.AddSeconds(60)
do {
    $ready = Test-NetConnection -ComputerName 127.0.0.1 -Port 8081 -InformationLevel Quiet -WarningAction SilentlyContinue
    if ($ready) { break }
    Start-Sleep -Seconds 2
} while ([DateTime]::UtcNow -lt $listenerDeadline)
if (-not $ready) {
    throw 'Reverb task is running but 127.0.0.1:8081 did not become available; review the restricted runtime log without exposing secrets.'
}

Write-Output 'Registered AgentDesk-Reverb and AgentDesk-QueueWorker under the non-administrator AgentDeskRuntime identity; credentials are not written to files or displayed.'
Write-Output 'Hardened the SeaweedFS S3 config ACL; verified Reverb loopback listener on 127.0.0.1:8081.'
