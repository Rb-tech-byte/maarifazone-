#!/usr/bin/env bash
# ==============================================================================
# Maarifazone Hybrid RustFS + Cloudflare R2 Zero-Latency Edge Cluster Setup
#
# PUBLIC REPO SAFE: Never commit R2 keys or Cloudflare API tokens to Git.
# Configures Laravel .env + Docker FFmpeg Worker .env, verifies Cloudflare token,
# pulls pre-built GHCR worker (--no-build), applies R2 HLS CORS policy, and
# mirrors all courses, AES-128 HLS streams, PDFs & catalog manifests to R2.
#
# Usage:
#   bash /home/maarifa23/public_html/deploy/setup-cloudflare-r2.sh \
#     --account-id="<CF_ACCOUNT_ID>" \
#     --access-key="<R2_ACCESS_KEY_ID>" \
#     --secret-key="<R2_SECRET_ACCESS_KEY>" \
#     --bucket="maarifa23" \
#     --public-url="https://pub-xxxx.r2.dev" \
#     --api-token="<CF_API_TOKEN>"
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "${APP_DIR}"

CF_ACCOUNT_ID="${CLOUDFLARE_ACCOUNT_ID:-}"
R2_ACCESS_KEY="${CLOUDFLARE_R2_ACCESS_KEY_ID:-}"
R2_SECRET_KEY="${CLOUDFLARE_R2_SECRET_ACCESS_KEY:-}"
R2_BUCKET="${CLOUDFLARE_R2_BUCKET:-maarifa23}"
R2_ENDPOINT="${CLOUDFLARE_R2_ENDPOINT:-}"
R2_PUBLIC_URL="${CLOUDFLARE_R2_PUBLIC_URL:-}"
R2_CATALOG_URI="${CLOUDFLARE_R2_CATALOG_URI:-}"
R2_WAREHOUSE="${CLOUDFLARE_R2_WAREHOUSE:-}"
CF_API_TOKEN="${CLOUDFLARE_API_TOKEN:-}"
CPANEL_USER="${CPANEL_USER:-maarifa23}"
SKIP_PULL="false"

for arg in "$@"; do
  case "${arg}" in
    --account-id=*) CF_ACCOUNT_ID="${arg#*=}" ;;
    --access-key=*) R2_ACCESS_KEY="${arg#*=}" ;;
    --secret-key=*) R2_SECRET_KEY="${arg#*=}" ;;
    --bucket=*) R2_BUCKET="${arg#*=}" ;;
    --endpoint=*) R2_ENDPOINT="${arg#*=}" ;;
    --public-url=*) R2_PUBLIC_URL="${arg#*=}" ;;
    --catalog-uri=*) R2_CATALOG_URI="${arg#*=}" ;;
    --warehouse=*) R2_WAREHOUSE="${arg#*=}" ;;
    --api-token=*) CF_API_TOKEN="${arg#*=}" ;;
    --cpanel-user=*) CPANEL_USER="${arg#*=}" ;;
    --skip-pull) SKIP_PULL="true" ;;
    -h|--help)
      sed -n '2,20p' "$0"
      exit 0
      ;;
    *)
      echo "ERROR: Unknown option: ${arg}" >&2
      exit 1
      ;;
  esac
done

log() {
  printf '\n[%s] ==> %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

if [[ -z "${CF_ACCOUNT_ID}" ]] || [[ -z "${R2_ACCESS_KEY}" ]] || [[ -z "${R2_SECRET_KEY}" ]]; then
  echo "ERROR: --account-id, --access-key, and --secret-key are required." >&2
  exit 1
fi

R2_ENDPOINT="${R2_ENDPOINT:-https://${CF_ACCOUNT_ID}.r2.cloudflarestorage.com}"
R2_CATALOG_URI="${R2_CATALOG_URI:-https://catalog.cloudflarestorage.com/${CF_ACCOUNT_ID}/${R2_BUCKET}}"
R2_WAREHOUSE="${R2_WAREHOUSE:-${CF_ACCOUNT_ID}_${R2_BUCKET}}"

# Guard against stale podman DOCKER_HOST
if [[ "${DOCKER_HOST:-}" == *podman* ]] && [[ -S /var/run/docker.sock ]]; then
  unset DOCKER_HOST
fi

PHP_BIN="/opt/cpanel/ea-php83/root/usr/bin/php"
[[ -x "${PHP_BIN}" ]] || PHP_BIN="$(command -v ea-php83 || command -v php)"

# 1. Verify Cloudflare API token & configure R2 bucket CORS via Cloudflare REST API if supplied
if [[ -n "${CF_API_TOKEN}" ]] && command -v curl >/dev/null 2>&1; then
  log "Step 1/5: Verifying Cloudflare API token & setting R2 CORS policy..."
  VERIFY_OUT="$(curl -s "https://api.cloudflare.com/client/v4/accounts/${CF_ACCOUNT_ID}/tokens/verify" \
    -H "Authorization: Bearer ${CF_API_TOKEN}" || true)"
  if printf '%s' "${VERIFY_OUT}" | grep -q '"success":true'; then
    echo "  [OK] Cloudflare API token verified active."
    CORS_OUT="$(curl -s -X PUT "https://api.cloudflare.com/client/v4/accounts/${CF_ACCOUNT_ID}/r2/buckets/${R2_BUCKET}/cors" \
      -H "Authorization: Bearer ${CF_API_TOKEN}" \
      -H "Content-Type: application/json" \
      --data '{"rules":[{"allowed":{"origins":["https://maarifa23.com","https://www.maarifa23.com","https://media-console.maarifa23.com","http://localhost"],"methods":["GET","HEAD","PUT"],"headers":["*"]},"exposeHeaders":["ETag","Content-Length","Content-Range","Accept-Ranges"],"maxAgeSeconds":86400}]}' || true)"
    if printf '%s' "${CORS_OUT}" | grep -q '"success":true'; then
      echo "  [OK] Cloudflare R2 CORS policy applied via REST API."
    else
      echo "  [INFO] R2 CORS API note (set in Cloudflare Dashboard -> R2 -> ${R2_BUCKET} -> Settings -> CORS if needed)."
    fi
  else
    echo "  [WARN] Cloudflare token verify response: ${VERIFY_OUT}"
  fi
fi

# 2. Write synchronized Cloudflare R2 + Basin Catalog settings into Laravel .env
log "Step 2/5: Writing Hybrid RustFS + Cloudflare R2 settings to ${APP_DIR}/.env"
ENV_FILE="${APP_DIR}/.env" \
W_ACC="${CF_ACCOUNT_ID}" \
W_EP="${R2_ENDPOINT}" \
W_PUB="${R2_PUBLIC_URL}" \
W_KEY="${R2_ACCESS_KEY}" \
W_SEC="${R2_SECRET_KEY}" \
W_BKT="${R2_BUCKET}" \
W_CAT="${R2_CATALOG_URI}" \
W_WH="${R2_WAREHOUSE}" \
"${PHP_BIN}" <<'EOPHP'
<?php
$file = getenv('ENV_FILE');
$content = file_exists($file) ? file_get_contents($file) : '';
$updates = [
    'MEDIA_STORAGE_DRIVER' => 'rustfs_r2',
    'CLOUDFLARE_ACCOUNT_ID' => (string) getenv('W_ACC'),
    'CLOUDFLARE_R2_ENABLED' => 'true',
    'CLOUDFLARE_R2_ENDPOINT' => rtrim((string) getenv('W_EP'), '/'),
    'CLOUDFLARE_R2_PUBLIC_URL' => rtrim((string) getenv('W_PUB'), '/'),
    'CLOUDFLARE_R2_ACCESS_KEY_ID' => (string) getenv('W_KEY'),
    'CLOUDFLARE_R2_SECRET_ACCESS_KEY' => (string) getenv('W_SEC'),
    'CLOUDFLARE_R2_BUCKET' => (string) getenv('W_BKT'),
    'CLOUDFLARE_R2_CATALOG_URI' => rtrim((string) getenv('W_CAT'), '/'),
    'CLOUDFLARE_R2_WAREHOUSE' => (string) getenv('W_WH'),
    'HLS_SEGMENT_SECONDS' => '2',
    'R2_ENABLED' => 'true',
    'R2_ACCOUNT_ID' => (string) getenv('W_ACC'),
    'R2_ENDPOINT' => rtrim((string) getenv('W_EP'), '/'),
    'R2_PUBLIC_DOMAIN' => rtrim((string) getenv('W_PUB'), '/'),
    'R2_ACCESS_KEY_ID' => (string) getenv('W_KEY'),
    'R2_SECRET_ACCESS_KEY' => (string) getenv('W_SEC'),
    'R2_BUCKET_HLS' => (string) getenv('W_BKT'),
    'R2_BUCKET_DOCS' => (string) getenv('W_BKT'),
];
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
chown "${CPANEL_USER}:${CPANEL_USER}" "${APP_DIR}/.env" 2>/dev/null || true

# 3. Sync Docker Media Platform .env & refresh pre-built FFmpeg Worker (--no-build)
MEDIA_DIR="${APP_DIR}/docker/media-platform"
MEDIA_ENV="${MEDIA_DIR}/.env"
COMPOSE_FILE="${MEDIA_DIR}/docker-compose.prod.yml"

if [[ -f "${MEDIA_ENV}" ]] && command -v docker >/dev/null 2>&1 && docker info >/dev/null 2>&1; then
  log "Step 3/5: Syncing Cloudflare R2 config into Docker Media Cluster & refreshing FFmpeg Worker"
  ENV_FILE="${MEDIA_ENV}" \
  W_EP="${R2_ENDPOINT}" \
  W_KEY="${R2_ACCESS_KEY}" \
  W_SEC="${R2_SECRET_KEY}" \
  W_BKT="${R2_BUCKET}" \
  "${PHP_BIN}" <<'EOPHP'
<?php
$file = getenv('ENV_FILE');
$content = file_get_contents($file);
$updates = [
    'CLOUDFLARE_R2_ENABLED' => 'true',
    'CLOUDFLARE_R2_ENDPOINT' => rtrim((string) getenv('W_EP'), '/'),
    'CLOUDFLARE_R2_ACCESS_KEY_ID' => (string) getenv('W_KEY'),
    'CLOUDFLARE_R2_SECRET_ACCESS_KEY' => (string) getenv('W_SEC'),
    'CLOUDFLARE_R2_BUCKET' => (string) getenv('W_BKT'),
    'HLS_SEGMENT_SECONDS' => '2',
];
foreach ($updates as $key => $val) {
    $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
    $line = $key . '=' . $val;
    if (preg_match($pattern, $content)) {
        $content = preg_replace_callback($pattern, static fn () => $line, $content, 1);
    } else {
        $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
    }
}
file_put_contents($file, $content);
EOPHP
  chmod 600 "${MEDIA_ENV}"

  if [[ "${SKIP_PULL}" != "true" ]]; then
    docker compose -f "${COMPOSE_FILE}" --env-file "${MEDIA_ENV}" pull ffmpeg-worker || true
  fi
  docker compose -f "${COMPOSE_FILE}" --env-file "${MEDIA_ENV}" up -d --no-build --force-recreate ffmpeg-worker
fi

# 4. Refresh Laravel caches & sync CORS + all RustFS HLS streams/PDFs/catalog to Cloudflare R2
log "Step 4/5: Caching Laravel config & mirroring RustFS Vault -> Cloudflare R2 (${R2_BUCKET})"
"${PHP_BIN}" artisan config:cache --no-interaction
"${PHP_BIN}" artisan view:clear --no-interaction
CACHE_STORE=array "${PHP_BIN}" artisan media:sync-rustfs-catalog --no-interaction

# 5. Live Cluster Health Verification
log "Step 5/5: Running Hybrid RustFS + Cloudflare R2 Cluster Health Check"
"${PHP_BIN}" <<'EOPHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$health = app(App\Services\MediaVaultService::class)->checkHealth();
echo "Driver         : " . ($health['driver'] ?? 'auto') . PHP_EOL;
echo "RustFS Vault   : " . (!empty($health['rustfs']['ok']) ? 'ONLINE (' . implode(', ', $health['rustfs']['buckets'] ?? []) . ')' : 'OFFLINE') . PHP_EOL;
echo "FFmpeg Worker  : " . (!empty($health['worker']['ok']) ? 'ONLINE' : 'OFFLINE') . PHP_EOL;
echo "Cloudflare R2  : " . (!empty($health['r2']['ok']) ? 'ONLINE -> bucket ' . ($health['r2']['bucket'] ?? '') : 'ERROR: ' . ($health['r2']['error'] ?? 'unknown')) . PHP_EOL;
echo "R2 Edge CDN    : " . (($health['r2']['public_domain'] ?? '') ?: '(presigned S3 URLs)') . PHP_EOL;
echo "Basin Catalog  : " . (($health['r2']['catalog_uri'] ?? '') ?: '(not set)') . PHP_EOL;
echo "Mirrored Assets: " . ($health['stats']['r2_synced'] ?? 0) . " / " . ($health['stats']['total_assets'] ?? 0) . PHP_EOL;
EOPHP

echo ""
echo "======================================================================"
echo " Maarifazone Hybrid RustFS + Cloudflare R2 Edge Cluster is LIVE!"
echo "----------------------------------------------------------------------"
echo " R2 Bucket         : ${R2_BUCKET} (WEUR)"
echo " R2 Edge CDN URL   : ${R2_PUBLIC_URL:-'(presigned URLs)'}"
echo " Basin Catalog URI : ${R2_CATALOG_URI}"
echo " Warehouse Name    : ${R2_WAREHOUSE}"
echo "======================================================================"

