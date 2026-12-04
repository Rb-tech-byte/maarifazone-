# Maarifazone One-Run Release & Full-Stack Deployment Guide (`https://maarifa23.com/`)

> **Security Notice (Public Repository):** Never commit plaintext database passwords, GHCR PATs, or production API secrets to Git. Pass secrets via terminal environment variables or single-quoted CLI flags on the server.

---

## 1. Local Windows PowerShell — One-Run Release (`deploy/release.ps1`)

Replaces all manual Git push, GHCR release tagging, and remote server commands with **one command**:

```powershell
# Standard release (lint + push media-platform-suite + rebase/push main)
.\deploy\release.ps1

# Versioned GHCR release + PHPUnit smoke tests
.\deploy\release.ps1 -Tag media-v1.0.1 -RunTests

# Release + automatically deploy the full stack on your production server over SSH
.\deploy\release.ps1 -Tag media-v1.0.1 -DeployHost "root@maarifa23.com" -DeployDir "/home/maarifa23/public_html"
```

What `deploy/release.ps1` runs automatically:
1. Verifies Git working tree cleanliness (or commits if `-CommitMessage "..."` is supplied).
2. Runs PHP syntax validation (`php -l`) and optional PHPUnit smoke tests (`-RunTests`).
3. Pushes `media-platform-suite` to GitHub (triggers GHCR builds for the branded Console `:9003` & MCP `:9002`).
4. Rebases and pushes `main`.
5. Creates and pushes an annotated immutable tag (`-Tag media-v1.0.1`) to publish versioned GHCR images.
6. Optionally SSHs into your production server and runs `bash deploy/deploy-all.sh` automatically.

---

## 2. Production Server / VPS — One-Run Full-Stack Deploy (`deploy/deploy-all.sh`)

### A. Brand-New cPanel or Ubuntu Server (One Command — Pre-Built GHCR Images Only, Zero Server Builds)

> **Important:** First push your local commits from Windows PowerShell (`.\deploy\release.ps1`) so `deploy/deploy-all.sh` and the pre-built GHCR images are published on GitHub before running `curl` on the server.

**On cPanel (uses existing cPanel database & user — auto-detects `$HOME/public_html`):**
```bash
curl -fsSL https://raw.githubusercontent.com/Rb-tech-byte/maarifazone-/main/deploy/deploy-all.sh \
  | bash -s -- \
    --target-dir="$HOME/public_html" \
    --app-url="https://maarifa23.com" \
    --db-name="maarifa23_db" \
    --db-user="maarifa23_ak" \
    --db-pass='<YOUR_DB_PASSWORD>' \
    --skip-media
```

**On Ubuntu VPS with Docker (App + MySQL + Pre-Built GHCR Media Stack — Zero Builds on Server):**
```bash
curl -fsSL https://raw.githubusercontent.com/Rb-tech-byte/maarifazone-/main/deploy/deploy-all.sh \
  | bash -s -- \
    --target-dir="/var/www/maarifa23" \
    --app-url="https://maarifa23.com" \
    --db-name="maarifa23_db" \
    --db-user="maarifa23_ak" \
    --db-pass='<YOUR_DB_PASSWORD>' \
    --create-db \
    --ghcr-user="Rb-tech-byte" \
    --ghcr-token='<YOUR_GHCR_PAT>' \
    --media-tag="latest"
```

**Offline / Air-Gapped Pre-Built Docker Image Tarball (Zero Builds, Zero Registry Pull):**
```bash
bash deploy/deploy-all.sh --docker-tar="/path/to/maarifazone-media-images.tar.gz"
```

*(Always wrap `--db-pass='...'` in single quotes when the password contains `$`, `^`, or `%`. Append `--fresh-seed --i-am-sure` to wipe & freshly re-seed all tables.)*

### B. Routine Full-Stack Updates (Zero Flags Needed)

Once `.env` is configured on the server, every subsequent update — Git sync, Composer, migrations, idempotent seeding, GHCR Media pull/restart, RustFS course & Iceberg catalog sync, and cache warming — is just:

```bash
bash deploy/deploy-all.sh
```

### What `deploy/deploy-all.sh` Automates in One Run:
1. **Git Sync**: Initializes/fetches `origin/main` cleanly into the deployment directory.
2. **`.env` & MySQL Auto-Configuration (`chmod 600`)**: Writes `APP_URL=https://maarifa23.com`, DB credentials, auto-creates the MySQL database & user (`--create-db`), verifies PDO connectivity (with automatic `127.0.0.1` → `localhost` socket fallback), and auto-generates strong `RUSTFS_SECRET_KEY` / `MEDIA_WEBHOOK_SECRET` on first run.
3. **Laravel Core Build & Complete Data Seeding**: Installs Composer production dependencies (`ea-php83` / PHP `8.2+`), generates `APP_KEY`, runs `migrate --force`, and seeds all baseline data idempotently (`RoleSeeder`, `AdminSeeder`, `PlatformSettingSeeder`, `FrontendSettingSeeder`, `PaymentGatewaySettingSeeder`, `DemoContentSeeder`, `PayPerTopicDemoSeeder`, `VersionUpdateSeeder`).
4. **Sovereign Media Platform from GHCR (Auto-Detected)**: Syncs `docker/media-platform/.env` with Laravel's `.env`, authenticates to `ghcr.io` (when `--ghcr-token` / `GHCR_TOKEN` is supplied), pulls & starts `maarifazone-rustfs`, `maarifazone-ffmpeg-worker`, `maarifazone-media-console` (`:9003`), and `maarifazone-media-mcp` (`:9002`), and waits for healthchecks.
5. **RustFS Browser & Iceberg Table Catalog Sync**: Runs `php artisan media:sync-rustfs-catalog` to seed all courses, HLS previews/streams, PDFs, and Iceberg catalog tables (`maarifazone-catalog` → `maarifazone_lms.*`).
6. **Storage Symlinks, Scheduler Cron & Health Verification**: Links `public/storage`, restores cPanel ownership if running as `root`, installs `* * * * * php artisan schedule:run`, warms Laravel caches, and checks live HTTP health.

---

## 3. Standalone App-Only Scripts (cPanel / Manual Use)

- **First-time app-only setup**: `bash deploy/first-time-server-setup.sh --app-url="https://maarifa23.com" --db-name="maarifazone_db" --db-user="maarifazone_ak" --db-pass='<YOUR_DB_PASSWORD>' --non-interactive`
- **App-only update**: `bash deploy/deploy.sh --seed`
