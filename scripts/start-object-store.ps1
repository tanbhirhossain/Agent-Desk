$ErrorActionPreference = 'Stop'
$root = Join-Path $env:ProgramData 'AgentDesk\SeaweedFS'
$executable = Join-Path $env:ProgramFiles 'AgentDesk\SeaweedFS\weed.exe'
$dataDirectory = Join-Path $root 'data'
$configFile = Join-Path $root 'config\s3.json'
$logDirectory = Join-Path $root 'logs'
$stdout = Join-Path $logDirectory 'weed.stdout.log'
$stderr = Join-Path $logDirectory 'weed.stderr.log'

foreach ($requiredPath in @($executable, $dataDirectory, $configFile, $logDirectory)) {
    if (-not (Test-Path -LiteralPath $requiredPath)) {
        throw 'SeaweedFS startup prerequisite is missing; path details withheld.'
    }
}

$env:S3_BUCKET = 'agentdesk-private'
$arguments = @(
    'mini',
    "-dir=$dataDirectory",
    '-ip=127.0.0.1',
    '-ip.bind=127.0.0.1',
    '-master.port=9333',
    '-volume.port=8082',
    '-filer.port=8888',
    '-s3.port=8333',
    '-master.volumeSizeLimitMB=512',
    '-volume.max=4',
    "-s3.config=$configFile",
    '-s3.port.iceberg=0',
    '-s3.port.lance=0',
    '-webdav=false',
    '-admin.ui=false',
    '-admin.port.legacy=0'
)

Remove-Item -LiteralPath $stdout, $stderr -Force -ErrorAction SilentlyContinue
$process = Start-Process -FilePath $executable -ArgumentList $arguments -WorkingDirectory $dataDirectory -NoNewWindow -PassThru -Wait -RedirectStandardOutput $stdout -RedirectStandardError $stderr
exit $process.ExitCode
