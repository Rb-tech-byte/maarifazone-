# Clone all official Apache-2.0 RustFS suite repositories locally for customization & custom image builds.
# Sources are placed in docker/media-platform/sources/ (gitignored from the main Laravel repo).

$ErrorActionPreference = "Stop"
$RootDir = Split-Path -Parent $PSScriptRoot
$SourcesDir = Join-Path $RootDir "sources"
New-Item -ItemType Directory -Force -Path $SourcesDir | Out-Null

$Repos = @(
    @{ Name = "rustfs";  Url = "https://github.com/rustfs/rustfs.git";  Branch = "1.0.7" },
    @{ Name = "console"; Url = "https://github.com/rustfs/console.git"; Branch = "main" },
    @{ Name = "cli";     Url = "https://github.com/rustfs/cli.git";     Branch = "main" },
    @{ Name = "mcp";     Url = "https://github.com/rustfs/mcp.git";     Branch = "main" }
)

foreach ($repo in $Repos) {
    $target = Join-Path $SourcesDir $repo.Name
    if (Test-Path $target) {
        Write-Host "==> Updating $($repo.Name) in $target ..." -ForegroundColor Cyan
        git -C $target fetch --depth 1 origin $repo.Branch
        git -C $target checkout -f FETCH_HEAD
    } else {
        Write-Host "==> Cloning $($repo.Url) ($($repo.Branch)) -> $target ..." -ForegroundColor Green
        git clone --depth 1 --branch $repo.Branch $repo.Url $target
    }
}

Write-Host "`nAll RustFS Apache-2.0 tools cloned into $SourcesDir" -ForegroundColor Green
Write-Host "Build custom images with: docker compose --profile custom-console --profile mcp build" -ForegroundColor Yellow

