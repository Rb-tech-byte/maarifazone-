#!/usr/bin/env bash
# ==============================================================================
# Maarifazone All-in-One Cloudflare Edge + DNS + R2 Custom Domain + RustFS Setup
#
# PUBLIC REPO SAFE: Never commit R2 keys or Cloudflare API tokens to Git.
# Automates end-to-end via Cloudflare API v4:
#   1. Verifies API token & inspects R2 bucket `maarifa23`
#   2. Resolves Cloudflare Zone ID for `maarifa23.com`
#   3. Upserts DNS A records -> server IP (maarifa23.com, www, media-console, media-api, media-mcp)
#   4. Attaches R2 Custom Edge Domain (`cdn.maarifa23.com`) to bucket `maarifa23`
#   5. Applies R2 browser HLS CORS policy (allows maarifa23.com & media-console)
#   6. Tunes Cloudflare Zone SSL (`full`), Always-HTTPS, HTTP/3 (QUIC), 0-RTT, Brotli, Early Hints
#   7. Syncs Laravel .env + Docker FFmpeg Worker .env & mirrors all RustFS media -> R2
#
# Usage:
#   bash /home/maarifa23/public_html/deploy/setup-cloudflare-r2.sh \
#     --domain="maarifa23.com" \
#     --server-ip="161.97.131.194" \
#     --account-id="<CF_ACCOUNT_ID>" \
#     --access-key="<R2_ACCESS_KEY_ID>" \
#     --secret-key="<R2_SECRET_ACCESS_KEY>" \
#     --bucket="maarifa23" \
#     --cdn-domain="cdn.maarifa23.com" \
#     --public-url="https://pub-xxxx.r2.dev" \
#     --api-token="<CF_API_TOKEN>"
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "${APP_DIR}"

DOMAIN="${DOMAIN:-maarifa23.com}"
SERVER_IP="${SERVER_IP:-161.97.131.194}"
CDN_DOMAIN="${CDN_DOMAIN:-cdn.maarifa23.com}"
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
SKIP_DNS="false"

for arg in "$@"; do
  case "${arg}" in
    --domain=*) DOMAIN="${arg#*=}" ;;
    --server-ip=*) SERVER_IP="${arg#*=}" ;;
    --cdn-domain=*) CDN_DOMAIN="${arg#*=}" ;;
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
    --skip-dns) SKIP_DNS="true" ;;
    -h|--help)
      sed -n '2,25p' "$0"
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

# ------------------------------------------------------------------------------
# STEP 1: Full Cloudflare API v4 Provisioning (DNS + R2 Custom Domain + CORS + HTTP/3)
# ------------------------------------------------------------------------------
if [[ -n "${CF_API_TOKEN}" ]] && [[ -x "${PHP_BIN}" ]]; then
  log "Step 1/5: Configuring Cloudflare DNS, R2 Custom Domain (${CDN_DOMAIN}), CORS & Edge Speed via API v4"
  CF_OUT="$(CF_TOKEN="${CF_API_TOKEN}" \
    CF_ACC="${CF_ACCOUNT_ID}" \
    CF_DOMAIN="${DOMAIN}" \
    CF_IP="${SERVER_IP}" \
    CF_BUCKET="${R2_BUCKET}" \
    CF_CDN="${CDN_DOMAIN}" \
    CF_SKIP_DNS="${SKIP_DNS}" \
    "${PHP_BIN}" <<'EOPHP'
<?php
$token = getenv('CF_TOKEN');
$acc = getenv('CF_ACC');
$domain = getenv('CF_DOMAIN');
$ip = getenv('CF_IP');
$bucket = getenv('CF_BUCKET');
$cdnDomain = getenv('CF_CDN');
$skipDns = getenv('CF_SKIP_DNS') === 'true';

function cfReq(string $method, string $path, ?array $payload = null): array {
    global $token;
    $ch = curl_init('https://api.cloudflare.com/client/v4' . $path);
    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $decoded = json_decode((string) $raw, true) ?: [];
    $decoded['_http'] = $code;
    return $decoded;
}

// 1. Verify token
$verify = cfReq('GET', "/accounts/{$acc}/tokens/verify");
if (!empty($verify['success'])) {
    echo "  [OK] Cloudflare API token verified active.\n";
} else {
    echo "  [WARN] Token verify: " . json_encode($verify['errors'] ?? $verify) . "\n";
}

// 2. Inspect R2 bucket via Cloudflare API
$bkt = cfReq('GET', "/accounts/{$acc}/r2/buckets/{$bucket}");
if (!empty($bkt['success'])) {
    $loc = $bkt['result']['location'] ?? 'auto';
    echo "  [OK] Cloudflare R2 bucket '{$bucket}' verified via API (location: {$loc}).\n";
} else {
    echo "  [WARN] R2 bucket lookup: " . json_encode($bkt['errors'] ?? []) . "\n";
}

// 3. Apply R2 CORS Policy via Cloudflare REST API v4
$corsPayload = [
    'rules' => [[
        'allowed' => [
            'origins' => [
                "https://{$domain}",
                "https://www.{$domain}",
                "https://media-console.{$domain}",
                "https://{$cdnDomain}",
                'http://localhost',
            ],
            'methods' => ['GET', 'HEAD', 'PUT'],
            'headers' => ['*'],
        ],
        'exposeHeaders' => ['ETag', 'Content-Length', 'Content-Range', 'Accept-Ranges'],
        'maxAgeSeconds' => 86400,
    ]],
];
$corsRes = cfReq('PUT', "/accounts/{$acc}/r2/buckets/{$bucket}/cors", $corsPayload);
if (!empty($corsRes['success'])) {
    echo "  [OK] R2 CORS policy applied to bucket '{$bucket}'.\n";
} else {
    echo "  [WARN] R2 CORS API response (HTTP {$corsRes['_http']}): " . json_encode($corsRes['errors'] ?? []) . "\n";
}

// 4. Resolve Zone ID for domain
$zones = cfReq('GET', "/zones?name=" . urlencode($domain));
$zoneId = $zones['result'][0]['id'] ?? '';
if ($zoneId === '') {
    echo "  [WARN] Could not resolve Cloudflare Zone ID for '{$domain}': " . json_encode($zones['errors'] ?? []) . "\n";
    exit(0);
}
echo "  [OK] Resolved Cloudflare Zone ID for {$domain}: {$zoneId}\n";

// 5. Upsert all DNS A records -> server IP
if (!$skipDns && $ip !== '') {
    $records = [
        ['name' => $domain, 'proxied' => true],
        ['name' => "www.{$domain}", 'proxied' => true],
        ['name' => "media-console.{$domain}", 'proxied' => true],
        ['name' => "media-api.{$domain}", 'proxied' => true],
        ['name' => "media-mcp.{$domain}", 'proxied' => true],
    ];
    foreach ($records as $rec) {
        $existing = cfReq('GET', "/zones/{$zoneId}/dns_records?type=A&name=" . urlencode($rec['name']));
        $existingId = $existing['result'][0]['id'] ?? '';
        $body = [
            'type' => 'A',
            'name' => $rec['name'],
            'content' => $ip,
            'ttl' => 1,
            'proxied' => $rec['proxied'],
        ];
        if ($existingId !== '') {
            $res = cfReq('PUT', "/zones/{$zoneId}/dns_records/{$existingId}", $body);
            $verb = 'Updated';
        } else {
            $res = cfReq('POST', "/zones/{$zoneId}/dns_records", $body);
            $verb = 'Created';
        }
        if (!empty($res['success'])) {
            echo "  [OK] DNS A {$verb}: {$rec['name']} -> {$ip} (proxied)\n";
        } else {
            echo "  [WARN] DNS A failed for {$rec['name']}: " . json_encode($res['errors'] ?? []) . "\n";
        }
    }
}

// 6. Attach Custom Edge Domain (cdn.maarifa23.com) directly to R2 bucket
if ($cdnDomain !== '') {
    $customList = cfReq('GET', "/accounts/{$acc}/r2/buckets/{$bucket}/domains/custom");
    $alreadyAttached = false;
    foreach (($customList['result']['domains'] ?? []) as $d) {
        if (strtolower((string) ($d['domain'] ?? '')) === strtolower($cdnDomain)) {
            $alreadyAttached = true;
            break;
        }
    }
    if ($alreadyAttached) {
        echo "  [OK] R2 Custom Edge Domain already attached: https://{$cdnDomain}\n";
        echo "CF_PROMOTED_CDN=https://{$cdnDomain}\n";
    } else {
        $attach = cfReq('POST', "/accounts/{$acc}/r2/buckets/{$bucket}/domains/custom", [
            'domain' => $cdnDomain,
            'enabled' => true,
            'zoneId' => $zoneId,
            'minTLS' => '1.2',
        ]);
        if (!empty($attach['success'])) {
            echo "  [OK] Attached R2 Custom Edge Domain: https://{$cdnDomain} -> bucket '{$bucket}'\n";
            echo "CF_PROMOTED_CDN=https://{$cdnDomain}\n";
        } else {
            echo "  [WARN] R2 Custom Domain attach (HTTP {$attach['_http']}): " . json_encode($attach['errors'] ?? []) . "\n";
        }
    }
}

// 7. Tune Cloudflare Zone SSL & Low-Latency Edge Performance
$settings = [
    'ssl' => 'full',
    'always_use_https' => 'on',
    'http3' => 'on',
    '0rtt' => 'on',
    'brotli' => 'on',
    'early_hints' => 'on',
];
foreach ($settings as $key => $val) {
    $r = cfReq('PATCH', "/zones/{$zoneId}/settings/{$key}", ['value' => $val]);
    if (!empty($r['success'])) {
        echo "  [OK] Cloudflare Edge setting '{$key}' = {$val}\n";
    }
}
EOPHP
)"
  printf '%s\n' "${CF_OUT}" | grep -v '^CF_PROMOTED_CDN=' || true
  PROMOTED_CDN="$(printf '%s\n' "${CF_OUT}" | sed -n 's/^CF_PROMOTED_CDN=//p' | tail -n 1 || true)"
  if [[ -n "${PROMOTED_CDN}" ]]; then
    echo "  [OK] Upgrading active R2 Edge CDN URL -> ${PROMOTED_CDN}"
    R2_PUBLIC_URL="${PROMOTED_CDN}"
  fi
fi

# ------------------------------------------------------------------------------
# STEP 2: Write Synchronized Settings to Laravel .env (chmod 600)
# ------------------------------------------------------------------------------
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

# ------------------------------------------------------------------------------
# STEP 3: Sync Docker Media Platform .env & Refresh Pre-Built FFmpeg Worker
# ------------------------------------------------------------------------------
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

# ------------------------------------------------------------------------------
# STEP 4: Cache Laravel Config & Mirror All RustFS Media -> Cloudflare R2
# ------------------------------------------------------------------------------
log "Step 4/5: Caching Laravel config & mirroring RustFS Vault -> Cloudflare R2 (${R2_BUCKET})"
"${PHP_BIN}" artisan config:cache --no-interaction
"${PHP_BIN}" artisan view:clear --no-interaction
CACHE_STORE=array "${PHP_BIN}" artisan media:sync-rustfs-catalog --no-interaction

# ------------------------------------------------------------------------------
# STEP 5: Live End-to-End Cluster Health Check (PHP S3 + Worker + R2 Edge)
# ------------------------------------------------------------------------------
log "Step 5/5: Running Hybrid RustFS + Cloudflare R2 Cluster Health Check"
if command -v curl >/dev/null 2>&1; then
  echo "Worker /health : $(curl -s http://127.0.0.1:9005/health || echo unreachable)"
fi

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
echo " Maarifazone Hybrid RustFS + Cloudflare Edge Cluster Complete!"
echo "----------------------------------------------------------------------"
echo " Main Platform     : https://${DOMAIN}/"
echo " R2 Edge Video CDN : ${R2_PUBLIC_URL:-'(presigned URLs)'}"
echo " Branded Console   : https://media-console.${DOMAIN}/rustfs/console/auth/login/"
echo " RustFS S3 API     : https://media-api.${DOMAIN}"
echo " RustFS AI MCP     : https://media-mcp.${DOMAIN}"
echo " Basin Catalog URI : ${R2_CATALOG_URI}"
echo "======================================================================"
