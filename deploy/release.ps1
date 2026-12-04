<#
.SYNOPSIS
    Maarifazone One-Run Release & Deployment Orchestrator (Windows PowerShell).

.DESCRIPTION
    Replaces manual multi-step Git push, GHCR release tagging, and remote VPS deployment
    with a single safe, idempotent PowerShell command:
      1. Optional pre-flight checks (clean tree check, PHP lint, optional PHPUnit tests)
      2. Syncs & pushes `media-platform-suite` (triggers GHCR build for Console :9003 & MCP :9002)
      3. Rebases & pushes `main` (triggers app CI/CD & updates production source)
      4. Optionally creates & pushes an immutable media release tag (e.g. `media-v1.0.1`)
      5. Optionally SSHs into your production server and runs `deploy/deploy-all.sh`

.EXAMPLE
    .\deploy\release.ps1

.EXAMPLE
    .\deploy\release.ps1 -Tag media-v1.0.1 -RunTests

.EXAMPLE
    .\deploy\release.ps1 -Tag media-v1.0.1 -DeployHost "root@maarifa23.com" -DeployDir "/home/maarifa23/public_html"
#>
[CmdletBinding()]
param(
    [string]$MainBranch = "main",
    [string]$MediaBranch = "media-platform-suite",
    [string]$Tag = "",
    [string]$CommitMessage = "",
    [switch]$AllowDirty,
    [switch]$SkipMediaBranch,
    [switch]$SkipLint,
    [switch]$RunTests,
    [string]$DeployHost = "",
    [string]$DeployDir = "/home/maarifa23/public_html",
    [int]$DeployPort = 22,
    [string]$DeployArgs = "--seed"
)

$ErrorActionPreference = "Stop"

function Write-Step([string]$Message) {
    Write-Host ""
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Write-Ok([string]$Message) {
    Write-Host "  [OK] $Message" -ForegroundColor Green
}

function Write-Warn([string]$Message) {
    Write-Host "  [WARN] $Message" -ForegroundColor Yellow
}

function Invoke-Git {
    param([Parameter(ValueFromRemainingArguments = $true)][string[]]$GitArgs)
    & git @GitArgs
    if ($LASTEXITCODE -ne 0) {
        throw "git $($GitArgs -join ' ') failed with exit code $LASTEXITCODE"
    }
}

$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
Push-Location $RepoRoot

try {
    Write-Host "======================================================================" -ForegroundColor DarkCyan
    Write-Host " Maarifazone One-Run Release Orchestrator (https://maarifa23.com/)" -ForegroundColor White
    Write-Host " Repository: $RepoRoot" -ForegroundColor Gray
    Write-Host "======================================================================" -ForegroundColor DarkCyan

    $StartBranch = (& git rev-parse --abbrev-ref HEAD).Trim()
    if ($LASTEXITCODE -ne 0) {
        throw "Current directory is not a valid Git repository."
    }

    # 1. Working tree check / optional auto-commit
    Write-Step "Step 1/5: Checking Git working tree (current branch: $StartBranch)"
    $Dirty = (& git status --porcelain)
    if ($Dirty) {
        if (-not [string]::IsNullOrWhiteSpace($CommitMessage)) {
            Write-Host "  Staging and committing changes: $CommitMessage" -ForegroundColor Gray
            Invoke-Git add -A
            Invoke-Git commit -m $CommitMessage
            Write-Ok "Committed pending changes."
        }
        elseif (-not $AllowDirty) {
            Write-Host $Dirty -ForegroundColor Yellow
            throw "Working tree has uncommitted changes. Commit first, pass -CommitMessage '...', or use -AllowDirty."
        }
        else {
            Write-Warn "Proceeding with uncommitted changes (-AllowDirty)."
        }
    }
    else {
        Write-Ok "Working tree is clean."
    }

    # 2. Optional syntax lint & PHPUnit verification
    if (-not $SkipLint) {
        Write-Step "Step 2/5: Running PHP syntax check on modified/core files"
        $PhpCmd = Get-Command php -ErrorAction SilentlyContinue
        if ($PhpCmd) {
            $CheckFiles = @(
                "config/demo_accounts.php",
                "config/media_platform.php",
                "database/seeders/DatabaseSeeder.php",
                "database/seeders/AdminSeeder.php"
            ) | Where-Object { Test-Path $_ }
            foreach ($File in $CheckFiles) {
                $LintOut = & php -l $File 2>&1
                if ($LASTEXITCODE -ne 0) {
                    throw "PHP syntax error in ${File}: $LintOut"
                }
            }
            Write-Ok "Core PHP files passed syntax validation."
        }
        else {
            Write-Warn "php binary not found on PATH; skipping syntax check."
        }
    }
    else {
        Write-Step "Step 2/5: Skipping PHP syntax check (-SkipLint)"
    }

    if ($RunTests) {
        Write-Host "  Running PHPUnit smoke suite..." -ForegroundColor Gray
        $env:CACHE_STORE = "array"
        & php artisan test tests/Feature/MaarifazoneThreeRoleWorkflowTest.php tests/Feature/SovereignMediaVaultTest.php
        if ($LASTEXITCODE -ne 0) {
            throw "PHPUnit verification failed. Aborting release."
        }
        Write-Ok "PHPUnit smoke suite passed."
    }

    # 3. Push audited Media Platform branch (triggers GHCR Docker image builds)
    Write-Step "Step 3/5: Syncing & pushing Media Platform branch ($MediaBranch)"
    if ($SkipMediaBranch) {
        Write-Warn "Skipped $MediaBranch (-SkipMediaBranch)."
    }
    else {
        & git show-ref --verify --quiet "refs/heads/$MediaBranch"
        if ($LASTEXITCODE -eq 0) {
            Invoke-Git push -u origin $MediaBranch
            Write-Ok "Pushed $MediaBranch -> origin/$MediaBranch (GHCR workflow triggered if media files changed)."
        }
        else {
            Write-Warn "Local branch '$MediaBranch' not found; skipping."
        }
    }

    # 4. Rebase & push main branch
    Write-Step "Step 4/5: Rebasing & pushing $MainBranch -> origin/$MainBranch"
    if ($StartBranch -ne $MainBranch) {
        Invoke-Git checkout $MainBranch
    }
    Invoke-Git fetch origin $MainBranch --prune
    Invoke-Git pull --rebase origin $MainBranch
    Invoke-Git push -u origin $MainBranch
    Write-Ok "Pushed $MainBranch -> origin/$MainBranch."

    # 5. Optional immutable release tag (normalizes `1.0.1` -> `media-v1.0.1` if no prefix)
    Write-Step "Step 5/5: Release tag & optional remote server deployment"
    $NormalizedTag = ""
    if (-not [string]::IsNullOrWhiteSpace($Tag)) {
        $NormalizedTag = if ($Tag -match "^(media-v|v)") { $Tag } else { "media-v$Tag" }
        & git rev-parse -q --verify "refs/tags/$NormalizedTag" *> $null
        if ($LASTEXITCODE -eq 0) {
            $TagCommit = (& git rev-list -n 1 $NormalizedTag).Trim()
            $HeadCommit = (& git rev-parse HEAD).Trim()
            if ($TagCommit -eq $HeadCommit) {
                Write-Ok "Tag '$NormalizedTag' already exists on HEAD ($HeadCommit); pushing to origin."
            }
            else {
                throw "Tag '$NormalizedTag' already exists on a different commit ($TagCommit). Choose a new tag version (e.g. media-v1.0.1)."
            }
        }
        else {
            Invoke-Git tag -a $NormalizedTag -m "Maarifazone release $NormalizedTag"
            Write-Ok "Created annotated tag '$NormalizedTag'."
        }
        Invoke-Git push origin $NormalizedTag
        Write-Ok "Pushed tag '$NormalizedTag' -> origin (triggers GHCR release build)."
    }
    else {
        Write-Host "  No release tag requested (pass -Tag media-v1.0.1 to publish a versioned GHCR release)." -ForegroundColor Gray
    }

    # Optional remote SSH full-stack deploy
    if (-not [string]::IsNullOrWhiteSpace($DeployHost)) {
        Write-Host ""
        Write-Host "==> Triggering remote full-stack deployment on $DeployHost ($DeployDir)..." -ForegroundColor Cyan
        $MediaTagFlag = ""
        if ($NormalizedTag -match "^media-v(.+)$") {
            $MediaTagFlag = " --media-tag=$($Matches[1])"
        }
        $RemoteCmd = "cd '$DeployDir' && git fetch origin $MainBranch --prune && git checkout -f -B $MainBranch origin/$MainBranch && bash deploy/deploy-all.sh $DeployArgs$MediaTagFlag --non-interactive"
        & ssh -p $DeployPort $DeployHost $RemoteCmd
        if ($LASTEXITCODE -ne 0) {
            throw "Remote deployment failed on $DeployHost (exit code $LASTEXITCODE)."
        }
        Write-Ok "Remote full-stack deployment completed on $DeployHost."
    }

    if ($StartBranch -ne $MainBranch) {
        Invoke-Git checkout $StartBranch
    }

    $HeadShort = (& git rev-parse --short HEAD).Trim()
    Write-Host ""
    Write-Host "======================================================================" -ForegroundColor Green
    Write-Host " Maarifazone Release Complete!" -ForegroundColor Green
    Write-Host " Active Commit   : $HeadShort ($MainBranch)" -ForegroundColor White
    if ($NormalizedTag) {
        Write-Host " Release Tag     : $NormalizedTag" -ForegroundColor White
    }
    Write-Host " GitHub Actions  : https://github.com/Rb-tech-byte/maarifazone-/actions" -ForegroundColor White
    Write-Host " Server One-Run  : bash deploy/deploy-all.sh --seed" -ForegroundColor Yellow
    Write-Host "======================================================================" -ForegroundColor Green
}
finally {
    Pop-Location
}

