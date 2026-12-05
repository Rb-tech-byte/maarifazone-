#!/usr/bin/env bash
# ==============================================================================
# Maarifazone Unified One-Run Full-Stack Deployment Script
# Target Live URL : https://maarifa23.com/
# Covers          : Git Sync + .env & MySQL DB Provisioning + Composer +
#                   Migrations + Complete Data Seeding + Sovereign Media Stack
#                   (GHCR RustFS, FFmpeg HLS Worker, Custom Console :9003,
#                   MCP :9002) + RustFS Course & Iceberg Catalog Sync + Cron
#
# PUBLIC REPO SAFE: Never commit real passwords, PATs, or API secrets to Git.
#
# Usage (routine update on an already-configured server — zero args needed):
#   bash deploy/deploy-all.sh
#
# Usage (first-time full-stack provisioning on Ubuntu VPS or cPanel):
#   bash deploy/deploy-all.sh \
#     --app-url="https://maarifa23.com" \
#     --db-name="maarifa23_db" \
#     --db-user="maarifa23_ak" \
#     --db-pass='<YOUR_DB_PASSWORD>' \
#     --ghcr-user="Rb-tech-byte" \
#     --ghcr-token='<YOUR_GHCR_PAT>' \
#     --media-tag="latest"
#
# Usage (pre-built offline Docker image tarballs — ZERO builds on server):
#   bash deploy/deploy-all.sh --docker-tar="/path/to/maarifazone-media-images.tar.gz"
#
# Usage (one-liner on a brand-new server via curl):
#   curl -fsSL https://raw.githubusercontent.com/Rb-tech-byte/maarifazone-/main/deploy/deploy-all.sh \
#     | bash -s -- --target-dir="$HOME/public_html" --app-url="https://maarifa23.com" \
#       --db-name="maarifa23_db" --db-user="maarifa23_ak" --db-pass='<DB_PASS>'
# ==============================================================================
set -Eeuo pipefail

GIT_REPO="${GIT_REPO:-https://github.com/Rb-tech-byte/maarifazone-.git}"
BRANCH="${DEPLOY_BRANCH:-main}"
TARGET_DIR="${TARGET_DIR:-}"

APP_URL="${APP_URL:-}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
DB_NAME="${DB_DATABASE:-${DB_NAME:-}}"
DB_USER="${DB_USERNAME:-${DB_USER:-}}"
DB_PASS="${DB_PASSWORD:-${DB_PASS:-}}"
DB_ROOT_USER="${DB_ROOT_USER:-root}"
DB_ROOT_PASS="${DB_ROOT_PASS:-}"
CREATE_DB="${CREATE_DB:-false}"

PESAPAL_KEY="${PESAPAL_CONSUMER_KEY:-}"
PESAPAL_SECRET="${PESAPAL_CONSUMER_SECRET:-}"
PESAPAL_IPN="${PESAPAL_IPN_ID:-}"
PESAPAL_MODE="${PESAPAL_MODE:-}"

MEDIA_MODE="${MEDIA_MODE:-auto}"          # auto | yes | no
MEDIA_REGISTRY="${MZ_IMAGE_REGISTRY:-ghcr.io/rb-tech-byte}"
MEDIA_TAG="${MEDIA_RELEASE_TAG:-latest}"
RUSTFS_TAG="${RUSTFS_RELEASE_TAG:-1.0.7}"
GHCR_USER="${GHCR_USER:-Rb-tech-byte}"
GHCR_TOKEN="${GHCR_TOKEN:-}"
RUSTFS_ACCESS_KEY_ARG="${RUSTFS_ACCESS_KEY:-}"
RUSTFS_SECRET_KEY_ARG="${RUSTFS_SECRET_KEY:-}"
MEDIA_WEBHOOK_SECRET_ARG="${MEDIA_WEBHOOK_SECRET:-}"
RUSTFS_S3_PORT="${RUSTFS_S3_PORT:-9000}"
RUSTFS_CONSOLE_PORT="${RUSTFS_CONSOLE_PORT:-9001}"
RUSTFS_MCP_PORT="${RUSTFS_MCP_PORT:-9002}"
RUSTFS_CUSTOM_CONSOLE_PORT="${RUSTFS_CUSTOM_CONSOLE_PORT:-9003}"
FFMPEG_WORKER_PORT="${FFMPEG_WORKER_PORT:-9005}"
MEDIA_BIND_HOST="${MEDIA_BIND_HOST:-127.0.0.1}"
DOCKER_TAR="${DOCKER_TAR:-}"
SKIP_MEDIA_SEED="${SKIP_MEDIA_SEED:-false}"

SQL_DUMP="${SQL_DUMP:-}"
RUN_SEED="${RUN_SEED:-true}"
FRESH_SEED="${FRESH_SEED:-false}"
FRESH_CONFIRMED="${FRESH_CONFIRMED:-false}"
BUILD_ASSETS="${BUILD_ASSETS:-false}"
SKIP_CRON="${SKIP_CRON:-false}"
SKIP_HEALTH="${SKIP_HEALTH:-false}"
NO_GIT="${NO_GIT:-false}"
NON_INTERACTIVE="${NON_INTERACTIVE:-false}"
PHP_BIN="${PHP_BIN:-}"

print_help() {
  cat <<'EOF'
Maarifazone Unified One-Run Full-Stack Deployment Script

Options:
  --target-dir=PATH         Directory to clone/deploy into (auto-detected if omitted)
  --repo=URL                Git repository URL (default: https://github.com/Rb-tech-byte/maarifazone-.git)
  --branch=BRANCH           Git branch to deploy (default: main)
  --no-git                  Skip git fetch/reset (use current working directory files)
  --php=PATH                Explicit PHP 8.2+ CLI binary path

  --app-url=URL             Public application URL (default: https://maarifa23.com)
  --db-host=HOST            MySQL host (default: 127.0.0.1)
  --db-port=PORT            MySQL port (default: 3306)
  --db-name=NAME            MySQL database name (default: maarifa23_db)
  --db-user=USER            MySQL username (default: maarifa23_ak)
  --db-pass=PASS            MySQL password (wrap in single quotes if it contains $, ^, %)
  --create-db               Auto-create MySQL database & user if missing (Ubuntu root MySQL)
  --db-root-user=USER       MySQL admin user for --create-db (default: root)
  --db-root-pass=PASS       MySQL admin password for --create-db (optional on Ubuntu socket)
  --with-sql=FILE           Optional .sql or .sql.gz snapshot to import before migrate

  --seed                    Run idempotent full database seeding (default: enabled)
  --skip-seed               Skip database seeding
  --fresh-seed --i-am-sure  Drop all tables and run migrate:fresh --seed
  --build-assets            Run npm ci && npm run build

  --with-media              Require & deploy pre-built Sovereign Media Docker images (zero builds on server)
  --skip-media              Skip Docker Sovereign Media stack (e.g. shared cPanel)
  --docker-tar=FILE         Load pre-built Docker images from a .tar/.tar.gz archive (offline/no-build)
  --skip-media-seed         Skip `php artisan media:sync-rustfs-catalog`
  --media-tag=TAG           GHCR media image tag (default: latest; e.g. 1.0.0)
  --rustfs-tag=TAG          GHCR RustFS core tag (default: 1.0.7)
  --ghcr-user=USER          GHCR username (default: Rb-tech-byte)
  --ghcr-token=PAT          GHCR Personal Access Token for private packages
  --rustfs-access-key=KEY   RustFS root access key (default: maarifazone_vault)
  --rustfs-secret-key=SEC   RustFS root secret key (auto-generated if omitted)

  --pesapal-key=KEY         Pesapal consumer key
  --pesapal-secret=SEC      Pesapal consumer secret
  --pesapal-ipn=ID          Pesapal IPN ID
  --pesapal-mode=MODE       sandbox | live

  --skip-cron               Skip installing Laravel scheduler cron job
  --skip-health-check       Skip post-deploy HTTP smoke checks
  --non-interactive         Disable interactive prompts (for CI/CD)
  -h, --help                Show this help text
EOF
}

for arg in "$@"; do
  case "${arg}" in
    --target-dir=*) TARGET_DIR="${arg#*=}" ;;
    --repo=*) GIT_REPO="${arg#*=}" ;;
    --branch=*) BRANCH="${arg#*=}" ;;
    --no-git) NO_GIT="true" ;;
    --php=*) PHP_BIN="${arg#*=}" ;;
    --app-url=*) APP_URL="${arg#*=}" ;;
    --db-host=*) DB_HOST="${arg#*=}" ;;
    --db-port=*) DB_PORT="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --create-db) CREATE_DB="true" ;;
    --db-root-user=*) DB_ROOT_USER="${arg#*=}" ;;
    --db-root-pass=*) DB_ROOT_PASS="${arg#*=}" ;;
    --with-sql=*) SQL_DUMP="${arg#*=}" ;;
    --seed) RUN_SEED="true" ;;
    --skip-seed) RUN_SEED="false" ;;
    --fresh-seed) FRESH_SEED="true" ;;
    --i-am-sure) FRESH_CONFIRMED="true" ;;
    --build-assets) BUILD_ASSETS="true" ;;
    --with-media) MEDIA_MODE="yes" ;;
    --skip-media) MEDIA_MODE="no" ;;
    --docker-tar=*) DOCKER_TAR="${arg#*=}"; MEDIA_MODE="yes" ;;
    --media-bind-host=*) MEDIA_BIND_HOST="${arg#*=}" ;;
    --skip-media-seed) SKIP_MEDIA_SEED="true" ;;
    --media-tag=*) MEDIA_TAG="${arg#*=}" ;;
    --rustfs-tag=*) RUSTFS_TAG="${arg#*=}" ;;
    --ghcr-user=*) GHCR_USER="${arg#*=}" ;;
    --ghcr-token=*) GHCR_TOKEN="${arg#*=}" ;;
    --rustfs-access-key=*) RUSTFS_ACCESS_KEY_ARG="${arg#*=}" ;;
    --rustfs-secret-key=*) RUSTFS_SECRET_KEY_ARG="${arg#*=}" ;;
    --pesapal-key=*) PESAPAL_KEY="${arg#*=}" ;;
    --pesapal-secret=*) PESAPAL_SECRET="${arg#*=}" ;;
    --pesapal-ipn=*) PESAPAL_IPN="${arg#*=}" ;;
    --pesapal-mode=*) PESAPAL_MODE="${arg#*=}" ;;
    --skip-cron) SKIP_CRON="true" ;;
    --skip-health-check) SKIP_HEALTH="true" ;;
    --non-interactive) NON_INTERACTIVE="true" ;;
    -h|--help)
      print_help
      exit 0
      ;;
    *)
      echo "ERROR: Unknown option: ${arg}" >&2
      echo "Run with --help for usage." >&2
      exit 1
      ;;
  esac
done

log() {
  printf '\n[%s] ==> %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

warn() {
  printf '[%s] [WARN] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >&2
}

# Resolve APP_DIR safely (supports running locally from deploy/ OR piped via curl | bash)
if [[ -n "${TARGET_DIR}" ]]; then
  APP_DIR="${TARGET_DIR}"
elif [[ -n "${BASH_SOURCE[0]:-}" ]] && [[ -f "${BASH_SOURCE[0]}" ]]; then
  SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
else
  if [[ -f "./artisan" ]]; then
    APP_DIR="$(pwd)"
  else
    APP_DIR="$(pwd)"
    for docroot in \
      "${HOME:-}/public_html" \
      /home/maarifa23/public_html \
      /home/maarifa23.com/public_html \
      /home/maarifazone/public_html \
      /var/www/maarifa23; do
      if [[ -n "${docroot}" ]] && [[ "${docroot}" != "/public_html" ]] && [[ -d "${docroot}" ]]; then
        APP_DIR="${docroot}"
        break
      fi
    done
  fi
fi

mkdir -p "${APP_DIR}"
cd "${APP_DIR}"

log "Maarifazone Full-Stack One-Run Deployment starting in: ${APP_DIR}"

# ------------------------------------------------------------------------------
# PHASE 1: Sync Source Code from Git
# ------------------------------------------------------------------------------
if [[ "${NO_GIT}" != "true" ]] && command -v git >/dev/null 2>&1; then
  log "Phase 1/7: Syncing repository (${GIT_REPO} -> branch ${BRANCH})"
  git config --global --add safe.directory "${APP_DIR}" >/dev/null 2>&1 || true
  if [[ ! -d "${APP_DIR}/.git" ]]; then
    git init -b "${BRANCH}"
    git remote add origin "${GIT_REPO}" 2>/dev/null || git remote set-url origin "${GIT_REPO}"
  else
    git remote set-url origin "${GIT_REPO}" 2>/dev/null || true
  fi
  git fetch origin "${BRANCH}" --prune
  git checkout -f -B "${BRANCH}" "origin/${BRANCH}"
  git reset --hard "origin/${BRANCH}"
else
  log "Phase 1/7: Skipping Git sync (--no-git or git unavailable)."
fi

# ------------------------------------------------------------------------------
# Discover PHP 8.2+ CLI binary with pdo_mysql & tokenizer (prefers cPanel ea-php83)
# ------------------------------------------------------------------------------
detect_php_bin() {
  local candidates=()
  [[ -n "${PHP_BIN:-}" ]] && candidates+=("${PHP_BIN}")
  for opt_bin in \
    /opt/cpanel/ea-php83/root/usr/bin/php \
    /opt/cpanel/ea-php84/root/usr/bin/php \
    /opt/cpanel/ea-php82/root/usr/bin/php \
    /usr/local/bin/ea-php83 \
    /usr/local/bin/ea-php84 \
    /usr/local/bin/ea-php82 \
    /usr/local/bin/php; do
    [[ -x "${opt_bin}" ]] && candidates+=("${opt_bin}")
  done
  for cmd in ea-php83 ea-php84 ea-php82 php8.3 php8.4 php8.2 php-cli php; do
    if command -v "${cmd}" >/dev/null 2>&1; then
      candidates+=("$(command -v "${cmd}")")
    fi
  done

  for bin in "${candidates[@]}"; do
    if [[ -n "${bin}" ]] && [[ -x "${bin}" ]]; then
      if "${bin}" -v 2>/dev/null | grep -q "(cli)" \
         && "${bin}" -m 2>/dev/null | grep -iq "^pdo_mysql$" \
         && "${bin}" -m 2>/dev/null | grep -iq "^tokenizer$" \
         && "${bin}" -r 'exit(version_compare(PHP_VERSION,"8.2.0",">=")?0:1);' >/dev/null 2>&1; then
        printf '%s' "${bin}"
        return 0
      fi
    fi
  done
  command -v php || true
}

PHP_BIN="$(detect_php_bin)"
if [[ -z "${PHP_BIN}" ]] || ! "${PHP_BIN}" -v >/dev/null 2>&1; then
  echo "ERROR: PHP 8.2+ CLI binary not found. Install PHP 8.3+ or pass --php=/path/to/php." >&2
  exit 1
fi
echo "Using PHP CLI: ${PHP_BIN} ($("${PHP_BIN}" -r 'echo PHP_VERSION;'))"

# Helper: read an existing key from .env safely via STDIN PHP
read_env_key() {
  local env_path="$1"
  local key="$2"
  [[ -f "${env_path}" ]] || return 0
  ENV_FILE="${env_path}" TARGET_KEY="${key}" "${PHP_BIN}" <<'EOPHP'
<?php
$lines = @file(getenv('ENV_FILE'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$target = getenv('TARGET_KEY');
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    if (trim($k) !== $target) continue;
    $v = trim($v);
    if (strlen($v) >= 2 && (($v[0] === '"' && str_ends_with($v, '"')) || ($v[0] === "'" && str_ends_with($v, "'")))) {
        $v = substr($v, 1, -1);
        $v = str_replace(['\\\\', '\"', '\$'], ['\\', '"', '$'], $v);
    }
    echo $v;
    exit(0);
}
EOPHP
}

gen_secret() {
  if command -v openssl >/dev/null 2>&1; then
    openssl rand -hex 24
  else
    "${PHP_BIN}" -r 'echo bin2hex(random_bytes(24));'
  fi
}

# Guard against leftover AlmaLinux/RHEL podman DOCKER_HOST pointing at podman.sock
if [[ "${DOCKER_HOST:-}" == *podman* ]] && [[ -S /var/run/docker.sock ]]; then
  unset DOCKER_HOST
fi

# Detect whether Docker Media Platform should run
DOCKER_AVAILABLE="false"
if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
  if docker info >/dev/null 2>&1; then
    DOCKER_AVAILABLE="true"
  fi
fi

DEPLOY_MEDIA="false"
if [[ "${MEDIA_MODE}" == "yes" ]]; then
  if [[ "${DOCKER_AVAILABLE}" != "true" ]]; then
    echo "ERROR: --with-media requested, but Docker daemon / docker compose is not reachable." >&2
    exit 1
  fi
  DEPLOY_MEDIA="true"
elif [[ "${MEDIA_MODE}" == "auto" ]] && [[ "${DOCKER_AVAILABLE}" == "true" ]]; then
  DEPLOY_MEDIA="true"
fi

# ------------------------------------------------------------------------------
# PHASE 2: .env & MySQL Database Configuration (Idempotent)
# ------------------------------------------------------------------------------
log "Phase 2/7: Configuring .env & MySQL database"

ENV_EXISTED="false"
if [[ -f "${APP_DIR}/.env" ]]; then
  ENV_EXISTED="true"
else
  cp "${APP_DIR}/.env.production.example" "${APP_DIR}/.env"
  chmod 600 "${APP_DIR}/.env"
fi

# Preserve existing .env values when CLI flags are not explicitly passed
EXISTING_APP_URL="$(read_env_key "${APP_DIR}/.env" APP_URL)"
EXISTING_DB_HOST="$(read_env_key "${APP_DIR}/.env" DB_HOST)"
EXISTING_DB_PORT="$(read_env_key "${APP_DIR}/.env" DB_PORT)"
EXISTING_DB_NAME="$(read_env_key "${APP_DIR}/.env" DB_DATABASE)"
EXISTING_DB_USER="$(read_env_key "${APP_DIR}/.env" DB_USERNAME)"
EXISTING_DB_PASS="$(read_env_key "${APP_DIR}/.env" DB_PASSWORD)"
EXISTING_RUSTFS_KEY="$(read_env_key "${APP_DIR}/.env" RUSTFS_ACCESS_KEY)"
EXISTING_RUSTFS_SEC="$(read_env_key "${APP_DIR}/.env" RUSTFS_SECRET_KEY)"
EXISTING_WEBHOOK_SEC="$(read_env_key "${APP_DIR}/.env" MEDIA_WEBHOOK_SECRET)"

APP_URL="${APP_URL:-${EXISTING_APP_URL:-https://maarifa23.com}}"
DB_HOST="${DB_HOST:-${EXISTING_DB_HOST:-127.0.0.1}}"
DB_PORT="${DB_PORT:-${EXISTING_DB_PORT:-3306}}"
DB_NAME="${DB_NAME:-${EXISTING_DB_NAME:-maarifa23_db}}"
DB_USER="${DB_USER:-${EXISTING_DB_USER:-maarifa23_ak}}"
DB_PASS="${DB_PASS:-${EXISTING_DB_PASS:-}}"

if [[ "${NON_INTERACTIVE}" != "true" ]] && [[ -t 0 ]] && [[ -z "${DB_PASS}" || "${DB_PASS}" == "CHANGE_ME_STRONG_PASSWORD" ]]; then
  echo "=== Maarifazone Database Setup (${APP_URL}) ==="
  read -r -p "MySQL Database Name [${DB_NAME}]: " INPUT_DB_NAME
  DB_NAME="${INPUT_DB_NAME:-${DB_NAME}}"
  read -r -p "MySQL Database User [${DB_USER}]: " INPUT_DB_USER
  DB_USER="${INPUT_DB_USER:-${DB_USER}}"
  read -r -s -p "MySQL Database Password for ${DB_USER} (hidden): " DB_PASS
  echo ""
fi

# Resolve Media Platform credentials (auto-generate secure keys if placeholder/empty)
RUSTFS_ACCESS_KEY_VAL="${RUSTFS_ACCESS_KEY_ARG:-${EXISTING_RUSTFS_KEY:-maarifazone_vault}}"
RUSTFS_SECRET_KEY_VAL="${RUSTFS_SECRET_KEY_ARG:-${EXISTING_RUSTFS_SEC:-}}"
if [[ -z "${RUSTFS_SECRET_KEY_VAL}" ]] || [[ "${RUSTFS_SECRET_KEY_VAL}" == CHANGE_ME* ]]; then
  RUSTFS_SECRET_KEY_VAL="$(gen_secret)"
fi

MEDIA_WEBHOOK_SECRET_VAL="${MEDIA_WEBHOOK_SECRET_ARG:-${EXISTING_WEBHOOK_SEC:-}}"
if [[ -z "${MEDIA_WEBHOOK_SECRET_VAL}" ]] || [[ "${MEDIA_WEBHOOK_SECRET_VAL}" == CHANGE_ME* ]]; then
  MEDIA_WEBHOOK_SECRET_VAL="$(gen_secret)"
fi

# Optional auto-create MySQL database & user
if [[ "${CREATE_DB}" == "true" ]] && command -v mysql >/dev/null 2>&1; then
  log "Ensuring MySQL database '${DB_NAME}' and user '${DB_USER}' exist..."
  SQL_DB_NAME="${DB_NAME//\`/}"
  SQL_DB_USER="${DB_USER//\'/\'\'}"
  SQL_DB_PASS="${DB_PASS//\'/\'\'}"
  SQL_INIT="CREATE DATABASE IF NOT EXISTS \`${SQL_DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${SQL_DB_USER}'@'localhost' IDENTIFIED BY '${SQL_DB_PASS}';
CREATE USER IF NOT EXISTS '${SQL_DB_USER}'@'127.0.0.1' IDENTIFIED BY '${SQL_DB_PASS}';
ALTER USER '${SQL_DB_USER}'@'localhost' IDENTIFIED BY '${SQL_DB_PASS}';
ALTER USER '${SQL_DB_USER}'@'127.0.0.1' IDENTIFIED BY '${SQL_DB_PASS}';
GRANT ALL PRIVILEGES ON \`${SQL_DB_NAME}\`.* TO '${SQL_DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`${SQL_DB_NAME}\`.* TO '${SQL_DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;"
  if [[ -n "${DB_ROOT_PASS}" ]]; then
    MYSQL_PWD="${DB_ROOT_PASS}" mysql -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_ROOT_USER}" <<< "${SQL_INIT}" \
      || warn "Could not auto-create DB via ${DB_ROOT_USER}@${DB_HOST}; continuing to PDO check."
  elif [[ "$(id -u)" -eq 0 ]]; then
    mysql <<< "${SQL_INIT}" \
      || warn "Could not auto-create DB via local root socket; continuing to PDO check."
  elif command -v sudo >/dev/null 2>&1 && sudo -n mysql -e "SELECT 1" >/dev/null 2>&1; then
    sudo mysql <<< "${SQL_INIT}" \
      || warn "Could not auto-create DB via sudo mysql; continuing to PDO check."
  else
    warn "--create-db requested without root MySQL access (pass --db-root-pass=... or run as root)."
  fi
fi

# Write synchronized production .env safely
write_laravel_env() {
  ENV_FILE="${APP_DIR}/.env" \
  W_APP_URL="${APP_URL}" \
  W_DB_HOST="${DB_HOST}" \
  W_DB_PORT="${DB_PORT}" \
  W_DB_NAME="${DB_NAME}" \
  W_DB_USER="${DB_USER}" \
  W_DB_PASS="${DB_PASS}" \
  W_PSP_KEY="${PESAPAL_KEY}" \
  W_PSP_SEC="${PESAPAL_SECRET}" \
  W_PSP_IPN="${PESAPAL_IPN}" \
  W_PSP_MODE="${PESAPAL_MODE}" \
  W_DEPLOY_MEDIA="${DEPLOY_MEDIA}" \
  W_RUSTFS_PORT="${RUSTFS_S3_PORT}" \
  W_WORKER_PORT="${FFMPEG_WORKER_PORT}" \
  W_RUSTFS_KEY="${RUSTFS_ACCESS_KEY_VAL}" \
  W_RUSTFS_SEC="${RUSTFS_SECRET_KEY_VAL}" \
  W_WEBHOOK_SEC="${MEDIA_WEBHOOK_SECRET_VAL}" \
  "${PHP_BIN}" <<'EOPHP'
<?php
$file = getenv('ENV_FILE');
$content = file_exists($file) ? file_get_contents($file) : '';
$appUrl = (string) getenv('W_APP_URL');

$updates = [
    'APP_NAME' => 'Maarifazone',
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_URL' => $appUrl,
    'APP_TIMEZONE' => 'Africa/Dar_es_Salaam',
    'APP_CURRENCY' => 'TZS',
    'SESSION_SECURE_COOKIE' => str_starts_with($appUrl, 'https://') ? 'true' : 'false',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => (string) getenv('W_DB_HOST'),
    'DB_PORT' => (string) getenv('W_DB_PORT'),
    'DB_DATABASE' => (string) getenv('W_DB_NAME'),
    'DB_USERNAME' => (string) getenv('W_DB_USER'),
    'DB_PASSWORD' => (string) getenv('W_DB_PASS'),
    'MEDIA_WEBHOOK_SECRET' => (string) getenv('W_WEBHOOK_SEC'),
    'RUSTFS_ACCESS_KEY' => (string) getenv('W_RUSTFS_KEY'),
    'RUSTFS_SECRET_KEY' => (string) getenv('W_RUSTFS_SEC'),
];

if (getenv('W_DEPLOY_MEDIA') === 'true') {
    $updates['MEDIA_STORAGE_DRIVER'] = 'rustfs';
    $updates['MEDIA_LOCAL_FALLBACK'] = 'true';
    $updates['RUSTFS_ENDPOINT'] = 'http://127.0.0.1:' . getenv('W_RUSTFS_PORT');
    $updates['FFMPEG_WORKER_URL'] = 'http://127.0.0.1:' . getenv('W_WORKER_PORT');
    $updates['FFMPEG_WORKER_ENABLED'] = 'true';
}

foreach ([
    'PESAPAL_CONSUMER_KEY' => 'W_PSP_KEY',
    'PESAPAL_CONSUMER_SECRET' => 'W_PSP_SEC',
    'PESAPAL_IPN_ID' => 'W_PSP_IPN',
    'PESAPAL_MODE' => 'W_PSP_MODE',
] as $envKey => $srcKey) {
    $v = getenv($srcKey);
    if ($v !== false && $v !== '') {
        $updates[$envKey] = (string) $v;
    }
}

foreach ($updates as $key => $val) {
    $str = (string) $val;
    $needsQuotes = $str !== '' && (preg_match('/[\s#"\'\\\\$!=^%]/', $str) === 1);
    $formatted = $needsQuotes
        ? '"' . str_replace(['\\', '"', '$'], ['\\\\', '\"', '\$'], $str) . '"'
        : $str;
    $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
    $line = $key . '=' . $formatted;
    if (preg_match($pattern, $content)) {
        $content = preg_replace_callback($pattern, static fn () => $line, $content, 1);
    } else {
        $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
    }
}
file_put_contents($file, $content);
EOPHP
  chmod 600 "${APP_DIR}/.env"
}

write_laravel_env

# Verify MySQL PDO connectivity (auto-switches 127.0.0.1 -> localhost for cPanel MariaDB sockets)
test_pdo() {
  T_HOST="$1" T_PORT="${DB_PORT}" T_DB="${DB_NAME}" T_USER="${DB_USER}" T_PASS="${DB_PASS}" "${PHP_BIN}" <<'EOPHP'
<?php
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('T_HOST'), getenv('T_PORT'), getenv('T_DB'));
new PDO($dsn, (string) getenv('T_USER'), (string) getenv('T_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
EOPHP
}

if ! test_pdo "${DB_HOST}" 2>/dev/null; then
  if [[ "${DB_HOST}" == "127.0.0.1" ]] && test_pdo "localhost" 2>/dev/null; then
    echo "Switched DB_HOST to 'localhost' for socket authentication."
    DB_HOST="localhost"
    write_laravel_env
  else
    test_pdo "${DB_HOST}"
    echo "ERROR: Cannot connect to MySQL (${DB_USER}@${DB_HOST}:${DB_PORT}/${DB_NAME})." >&2
    exit 1
  fi
fi
echo "MySQL connection verified: ${DB_USER}@${DB_HOST}:${DB_PORT}/${DB_NAME}"

# ------------------------------------------------------------------------------
# PHASE 3: Laravel Core Build, Migrations & Complete Data Seeding
# ------------------------------------------------------------------------------
log "Phase 3/7: Installing dependencies, migrating DB & seeding all data"
DEPLOY_SH_ARGS=(--no-git --branch="${BRANCH}" --php="${PHP_BIN}" --skip-health-check)
[[ -n "${SQL_DUMP}" ]] && DEPLOY_SH_ARGS+=(--with-sql="${SQL_DUMP}")
[[ "${BUILD_ASSETS}" == "true" ]] && DEPLOY_SH_ARGS+=(--build-assets)

if [[ "${FRESH_SEED}" == "true" ]]; then
  DEPLOY_SH_ARGS+=(--fresh-seed)
  [[ "${FRESH_CONFIRMED}" == "true" ]] && DEPLOY_SH_ARGS+=(--i-am-sure)
elif [[ "${RUN_SEED}" == "true" ]]; then
  DEPLOY_SH_ARGS+=(--seed)
fi

bash "${APP_DIR}/deploy/deploy.sh" "${DEPLOY_SH_ARGS[@]}"

# ------------------------------------------------------------------------------
# PHASE 4: Sovereign Media Platform (Docker + GHCR)
# ------------------------------------------------------------------------------
MEDIA_STATUS="skipped (Docker not detected or --skip-media)"
if [[ "${DEPLOY_MEDIA}" == "true" ]]; then
  log "Phase 4/7: Deploying Maarifazone Sovereign Media Platform from GHCR (${MEDIA_REGISTRY}, tag=${MEDIA_TAG})"
  MEDIA_DIR="${APP_DIR}/docker/media-platform"
  MEDIA_ENV="${MEDIA_DIR}/.env"
  COMPOSE_FILE="${MEDIA_DIR}/docker-compose.prod.yml"

  # Write synchronized docker/media-platform/.env (chmod 600)
  cat > "${MEDIA_ENV}" <<EOF
# Auto-generated & synchronized by deploy/deploy-all.sh ($(date '+%Y-%m-%d %H:%M:%S'))
MZ_IMAGE_REGISTRY=${MEDIA_REGISTRY}
MEDIA_RELEASE_TAG=${MEDIA_TAG}
RUSTFS_RELEASE_TAG=${RUSTFS_TAG}

RUSTFS_S3_PORT=${RUSTFS_S3_PORT}
RUSTFS_CONSOLE_PORT=${RUSTFS_CONSOLE_PORT}
RUSTFS_MCP_PORT=${RUSTFS_MCP_PORT}
RUSTFS_CUSTOM_CONSOLE_PORT=${RUSTFS_CUSTOM_CONSOLE_PORT}
FFMPEG_WORKER_PORT=${FFMPEG_WORKER_PORT}
MEDIA_BIND_HOST=${MEDIA_BIND_HOST}

RUSTFS_ACCESS_KEY=${RUSTFS_ACCESS_KEY_VAL}
RUSTFS_SECRET_KEY=${RUSTFS_SECRET_KEY_VAL}
RUSTFS_REGION=us-east-1
BUCKET_RAW=maarifazone-raw
BUCKET_HLS=maarifazone-hls
BUCKET_DOCS=maarifazone-docs

LARAVEL_WEBHOOK_URL=${APP_URL%/}/api/internal/media/transcode-callback
MEDIA_WEBHOOK_SECRET=${MEDIA_WEBHOOK_SECRET_VAL}

CLOUDFLARE_R2_ENABLED=$(read_env_key "${APP_DIR}/.env" CLOUDFLARE_R2_ENABLED || echo false)
CLOUDFLARE_R2_ENDPOINT=$(read_env_key "${APP_DIR}/.env" CLOUDFLARE_R2_ENDPOINT || true)
CLOUDFLARE_R2_ACCESS_KEY_ID=$(read_env_key "${APP_DIR}/.env" CLOUDFLARE_R2_ACCESS_KEY_ID || true)
CLOUDFLARE_R2_SECRET_ACCESS_KEY=$(read_env_key "${APP_DIR}/.env" CLOUDFLARE_R2_SECRET_ACCESS_KEY || true)
CLOUDFLARE_R2_BUCKET=$(read_env_key "${APP_DIR}/.env" CLOUDFLARE_R2_BUCKET || echo maarifa23)
HLS_SEGMENT_SECONDS=$(read_env_key "${APP_DIR}/.env" HLS_SEGMENT_SECONDS || echo 2)
EOF
  chmod 600 "${MEDIA_ENV}"

  if [[ -n "${DOCKER_TAR}" ]]; then
    if [[ ! -f "${DOCKER_TAR}" ]]; then
      echo "ERROR: Pre-built Docker image archive not found: ${DOCKER_TAR}" >&2
      exit 1
    fi
    echo "Loading pre-built Docker images from ${DOCKER_TAR} (zero server-side build)..."
    docker load -i "${DOCKER_TAR}"
    docker compose -f "${COMPOSE_FILE}" --env-file "${MEDIA_ENV}" up -d --no-build --pull never
  else
    if [[ -n "${GHCR_TOKEN}" ]]; then
      echo "Logging in to ghcr.io as ${GHCR_USER}..."
      printf '%s' "${GHCR_TOKEN}" | docker login ghcr.io -u "${GHCR_USER}" --password-stdin
    fi
    echo "Pulling pre-built GHCR images (zero server-side build)..."
    docker compose -f "${COMPOSE_FILE}" --env-file "${MEDIA_ENV}" pull
    docker compose -f "${COMPOSE_FILE}" --env-file "${MEDIA_ENV}" up -d --no-build
  fi

  echo "Waiting for RustFS S3 (:${RUSTFS_S3_PORT}) and FFmpeg Worker (:${FFMPEG_WORKER_PORT}) to become ready..."
  MEDIA_READY="false"
  for _ in $(seq 1 30); do
    S3_CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${RUSTFS_S3_PORT}/" 2>/dev/null || true)"
    WK_CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${FFMPEG_WORKER_PORT}/health" 2>/dev/null || true)"
    if [[ "${S3_CODE}" =~ ^(200|301|302|307|400|403)$ ]] && [[ "${WK_CODE}" == "200" ]]; then
      MEDIA_READY="true"
      break
    fi
    sleep 2
  done

  if [[ "${MEDIA_READY}" == "true" ]]; then
    MEDIA_STATUS="online (RustFS :${RUSTFS_S3_PORT}, Console :${RUSTFS_CUSTOM_CONSOLE_PORT}, MCP :${RUSTFS_MCP_PORT}, Worker :${FFMPEG_WORKER_PORT})"
  else
    warn "Media containers started, but health endpoints did not respond within 60s. Check: docker compose -f ${COMPOSE_FILE} ps"
    MEDIA_STATUS="started (verify docker compose ps)"
  fi

  # ----------------------------------------------------------------------------
  # PHASE 5: Seed Courses, HLS Media & Iceberg Table Catalog into RustFS
  # ----------------------------------------------------------------------------
  if [[ "${SKIP_MEDIA_SEED}" != "true" ]] && [[ "${MEDIA_READY}" == "true" ]]; then
    log "Phase 5/7: Syncing all courses, HLS previews & Iceberg Table Catalog into RustFS"
    CACHE_STORE=array "${PHP_BIN}" artisan media:sync-rustfs-catalog --no-interaction \
      || warn "media:sync-rustfs-catalog reported a warning; re-run manually if needed."
  else
    log "Phase 5/7: Skipping RustFS catalog sync (--skip-media-seed or RustFS not ready)."
  fi
else
  log "Phase 4/7 & 5/7: Skipping Sovereign Media Docker stack (${MEDIA_STATUS})."
fi

# ------------------------------------------------------------------------------
# PHASE 6: Install Scheduler Cron Idempotently
# ------------------------------------------------------------------------------
log "Phase 6/7: Verifying Laravel scheduler cron job"
if [[ "${SKIP_CRON}" != "true" ]] && command -v crontab >/dev/null 2>&1; then
  CRON_LINE="* * * * * cd ${APP_DIR} && ${PHP_BIN} artisan schedule:run >> /dev/null 2>&1"
  EXISTING_CRON="$(crontab -l 2>/dev/null || true)"
  if ! printf '%s\n' "${EXISTING_CRON}" | grep -Fq "${APP_DIR} && ${PHP_BIN} artisan schedule:run"; then
    (printf '%s\n' "${EXISTING_CRON}"; printf '%s\n' "${CRON_LINE}") | awk 'NF' | crontab - || true
    echo "Installed Laravel scheduler cron job."
  else
    echo "Laravel scheduler cron job already configured."
  fi
fi

# ------------------------------------------------------------------------------
# PHASE 7: End-to-End Health Verification & Summary
# ------------------------------------------------------------------------------
APP_HTTP="skipped"
if [[ "${SKIP_HEALTH}" != "true" ]] && command -v curl >/dev/null 2>&1; then
  log "Phase 7/7: Running end-to-end HTTP smoke check"
  HEALTH_URL="${APP_URL%/}/"
  HEALTH_HOST="$(printf '%s' "${HEALTH_URL}" | sed -E 's|^https?://([^/:]+).*|\1|')"
  APP_HTTP="$(curl -k -s -L -o /dev/null -w '%{http_code}' --max-time 20 "${HEALTH_URL}" 2>/dev/null || true)"
  if [[ "${APP_HTTP}" == "000" || -z "${APP_HTTP}" ]]; then
    APP_HTTP="$(curl -k -s -L -o /dev/null -w '%{http_code}' --resolve "${HEALTH_HOST}:443:127.0.0.1" --resolve "${HEALTH_HOST}:80:127.0.0.1" --max-time 20 "${HEALTH_URL}" 2>/dev/null || true)"
  fi
  APP_HTTP="${APP_HTTP:-000}"
  echo "Web App (${HEALTH_URL}) -> HTTP ${APP_HTTP}"
fi

echo ""
echo "======================================================================"
echo " Maarifazone Full-Stack Automated Deployment Complete!"
echo "----------------------------------------------------------------------"
echo " Deployed Directory : ${APP_DIR}"
echo " Live URL           : ${APP_URL} (HTTP ${APP_HTTP})"
echo " Database           : ${DB_NAME} @ ${DB_HOST}:${DB_PORT} (User: ${DB_USER})"
echo " Sovereign Media    : ${MEDIA_STATUS}"
if [[ "${DEPLOY_MEDIA}" == "true" ]]; then
echo " Branded Console    : http://127.0.0.1:${RUSTFS_CUSTOM_CONSOLE_PORT}/rustfs/console/auth/login/"
echo " RustFS Access Key  : ${RUSTFS_ACCESS_KEY_VAL}"
fi
echo "----------------------------------------------------------------------"
echo " Seeded Accounts (password: password):"
echo "   Admin            : admin@maarifa23.com"
echo "   Instructor       : instructor@maarifa23.com"
echo "   Scholar (Demo)   : scholar@maarifa23.com"
echo " Lipa Namba / TANQR : 61237100 (KOMANYA LUCAS NGONZELA)"
echo "======================================================================"
