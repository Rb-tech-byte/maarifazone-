#!/usr/bin/env bash
# ==============================================================================
# Maarifazone cPanel/WHM Apache Reverse-Proxy Bridge for Sovereign Media Stack
# Bridges Cloudflare HTTPS subdomains -> Localhost Docker containers (127.0.0.1)
# Survives cPanel/EasyApache rebuilds using official Apache 2.4 userdata includes.
#
# Subdomains configured (point A records to 161.97.131.194 in Cloudflare):
#   - media-console.maarifa23.com -> http://127.0.0.1:9003 (Branded Console)
#   - media-api.maarifa23.com     -> http://127.0.0.1:9000 (RustFS S3 API)
#   - media-mcp.maarifa23.com     -> http://127.0.0.1:9002 (RustFS AI MCP)
#
# Usage:
#   bash /home/maarifa23/public_html/deploy/setup-cpanel-media-proxy.sh
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"

CPANEL_USER="${CPANEL_USER:-maarifa23}"
BASE_DOMAIN="${BASE_DOMAIN:-maarifa23.com}"
CONSOLE_SUB="${CONSOLE_SUB:-media-console}"
API_SUB="${API_SUB:-media-api}"
MCP_SUB="${MCP_SUB:-media-mcp}"
CONSOLE_PORT="${RUSTFS_CUSTOM_CONSOLE_PORT:-9003}"
API_PORT="${RUSTFS_S3_PORT:-9000}"
MCP_PORT="${RUSTFS_MCP_PORT:-9002}"
SKIP_AUTOSSL="false"

for arg in "$@"; do
  case "${arg}" in
    --cpanel-user=*) CPANEL_USER="${arg#*=}" ;;
    --domain=*) BASE_DOMAIN="${arg#*=}" ;;
    --console-sub=*) CONSOLE_SUB="${arg#*=}" ;;
    --api-sub=*) API_SUB="${arg#*=}" ;;
    --mcp-sub=*) MCP_SUB="${arg#*=}" ;;
    --console-port=*) CONSOLE_PORT="${arg#*=}" ;;
    --api-port=*) API_PORT="${arg#*=}" ;;
    --mcp-port=*) MCP_PORT="${arg#*=}" ;;
    --skip-autossl) SKIP_AUTOSSL="true" ;;
    -h|--help)
      sed -n '2,15p' "$0"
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

if [[ "$(id -u)" -ne 0 ]]; then
  echo "ERROR: Must be run as root on the cPanel/WHM server." >&2
  exit 1
fi

CONSOLE_FQDN="${CONSOLE_SUB}.${BASE_DOMAIN}"
API_FQDN="${API_SUB}.${BASE_DOMAIN}"
MCP_FQDN="${MCP_SUB}.${BASE_DOMAIN}"

# 1. Verify NTP / system clock (prevents CERT_NOT_YET_VALID SSL errors)
log "Step 1/6: Checking system clock & NTP synchronization"
echo "Current server time: $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
if command -v chronyc >/dev/null 2>&1; then
  chronyc makestep >/dev/null 2>&1 || true
  chronyc tracking 2>/dev/null | grep -E 'Reference ID|System time|Leap status' || true
elif command -v timedatectl >/dev/null 2>&1; then
  timedatectl set-ntp true >/dev/null 2>&1 || true
  timedatectl status | grep -E 'Universal time|NTP|synchronized' || true
fi

# 2. Ensure subdomains exist in cPanel account (so vhosts + AutoSSL work natively)
log "Step 2/6: Ensuring cPanel subdomains exist for user '${CPANEL_USER}'"
ensure_cpanel_subdomain() {
  local sub="$1"
  local fqdn="${sub}.${BASE_DOMAIN}"
  local docroot="media-proxy/${sub}"
  mkdir -p "/home/${CPANEL_USER}/${docroot}/.well-known/acme-challenge"
  chown -R "${CPANEL_USER}:${CPANEL_USER}" "/home/${CPANEL_USER}/media-proxy" 2>/dev/null || true

  if command -v uapi >/dev/null 2>&1; then
    if uapi --user="${CPANEL_USER}" DomainInfo list_domains 2>/dev/null | grep -Fq "${fqdn}"; then
      echo "  [OK] Subdomain already exists in cPanel: ${fqdn}"
    else
      echo "  Creating cPanel subdomain: ${fqdn} ..."
      uapi --user="${CPANEL_USER}" SubDomain addsubdomain \
        domain="${sub}" \
        rootdomain="${BASE_DOMAIN}" \
        dir="${docroot}" >/dev/null 2>&1 \
      || echo "  [WARN] uapi addsubdomain returned non-zero for ${fqdn} (may already exist)."
    fi
  else
    echo "  [WARN] uapi command not found; create ${fqdn} in cPanel -> Domains if missing."
  fi
}

ensure_cpanel_subdomain "${CONSOLE_SUB}"
ensure_cpanel_subdomain "${API_SUB}"
ensure_cpanel_subdomain "${MCP_SUB}"

# 3. Write official cPanel Apache 2.4 userdata reverse-proxy includes (std + ssl)
log "Step 3/6: Writing cPanel Apache 2.4 userdata reverse-proxy configs"
write_proxy_include() {
  local fqdn="$1"
  local port="$2"
  local mode="$3" # console | s3 | mcp

  for proto_dir in std ssl; do
    local dir="/etc/apache2/conf.d/userdata/${proto_dir}/2_4/${CPANEL_USER}/${fqdn}"
    mkdir -p "${dir}"
    local fwd_proto="http"
    [[ "${proto_dir}" == "ssl" ]] && fwd_proto="https"

    local extra_opts=""
    local proxy_flags=""
    if [[ "${mode}" == "s3" ]]; then
      extra_opts="AllowEncodedSlashes NoDecode
LimitRequestBody 0"
      proxy_flags=" nocanon retry=0 timeout=600"
    elif [[ "${mode}" == "mcp" ]]; then
      proxy_flags=" flushpackets=on retry=0 timeout=600"
    else
      extra_opts="AllowEncodedSlashes NoDecode
LimitRequestBody 0"
      proxy_flags=" retry=0 timeout=300"
    fi

    cat > "${dir}/media_proxy.conf" <<EOF
# Managed by Maarifazone deploy/setup-cpanel-media-proxy.sh
ProxyRequests Off
ProxyPreserveHost On
${extra_opts}

RequestHeader set X-Forwarded-Proto "${fwd_proto}"
RequestHeader set X-Forwarded-Port "$([[ "${fwd_proto}" == "https" ]] && echo 443 || echo 80)"

# Keep ACME / AutoSSL HTTP-01 validation served directly by Apache
ProxyPass /.well-known !
ProxyPass /cgi-bin !

# WebSocket upgrade support (Console / Live streams)
RewriteEngine On
RewriteCond %{HTTP:Upgrade} =websocket [NC]
RewriteRule ^/(.*)$ ws://127.0.0.1:${port}/\$1 [P,L]

ProxyPass / http://127.0.0.1:${port}/${proxy_flags}
ProxyPassReverse / http://127.0.0.1:${port}/
EOF
  done
  echo "  [OK] Configured Apache reverse proxy: https://${fqdn} -> http://127.0.0.1:${port}"
}

write_proxy_include "${CONSOLE_FQDN}" "${CONSOLE_PORT}" "console"
write_proxy_include "${API_FQDN}" "${API_PORT}" "s3"
write_proxy_include "${MCP_FQDN}" "${MCP_PORT}" "mcp"

# 4. Rebuild & restart cPanel Apache cleanly
log "Step 4/6: Rebuilding cPanel Apache vhosts and restarting httpd"
/usr/local/cpanel/scripts/ensure_vhost_includes --user="${CPANEL_USER}"
/usr/local/cpanel/scripts/rebuildhttpdconf
httpd -t
/usr/local/cpanel/scripts/restartsrv_httpd

# 5. Update Laravel .env public media URLs & refresh config cache
log "Step 5/6: Updating Laravel .env media URLs (${API_FQDN}, ${CONSOLE_FQDN})"
PHP_BIN="/opt/cpanel/ea-php83/root/usr/bin/php"
[[ -x "${PHP_BIN}" ]] || PHP_BIN="$(command -v ea-php83 || command -v php)"

if [[ -f "${APP_DIR}/.env" ]] && [[ -x "${PHP_BIN}" ]]; then
  ENV_FILE="${APP_DIR}/.env" \
  W_PUBLIC_EP="https://${API_FQDN}" \
  W_CONSOLE_URL="https://${CONSOLE_FQDN}" \
  "${PHP_BIN}" <<'EOPHP'
<?php
$file = getenv('ENV_FILE');
$content = file_get_contents($file);
$updates = [
    'RUSTFS_PUBLIC_ENDPOINT' => getenv('W_PUBLIC_EP'),
    'RUSTFS_CONSOLE_URL' => getenv('W_CONSOLE_URL'),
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
  chmod 600 "${APP_DIR}/.env"
  chown "${CPANEL_USER}:${CPANEL_USER}" "${APP_DIR}/.env" 2>/dev/null || true
  (cd "${APP_DIR}" && "${PHP_BIN}" artisan config:cache --no-interaction) || true
fi

# 6. Trigger cPanel AutoSSL so all domains/subdomains receive fresh valid certs
if [[ "${SKIP_AUTOSSL}" != "true" ]] && [[ -x /usr/local/cpanel/bin/autossl_check ]]; then
  log "Step 6/6: Triggering cPanel AutoSSL check for user '${CPANEL_USER}'"
  /usr/local/cpanel/bin/autossl_check --user="${CPANEL_USER}" || true
else
  log "Step 6/6: Skipping AutoSSL check (--skip-autossl)."
fi

echo ""
echo "======================================================================"
echo " Maarifazone cPanel Subdomain Reverse-Proxy Bridge Ready!"
echo "----------------------------------------------------------------------"
echo " Branded Media Console : https://${CONSOLE_FQDN}/rustfs/console/auth/login/"
echo " RustFS S3 Public API  : https://${API_FQDN}"
echo " RustFS AI MCP Server  : https://${MCP_FQDN}"
echo "----------------------------------------------------------------------"
echo " Required Cloudflare DNS A Records (Target IP: 161.97.131.194):"
echo "   A  maarifa23.com      -> 161.97.131.194  (Proxied)"
echo "   A  media-console      -> 161.97.131.194  (Proxied)"
echo "   A  media-api          -> 161.97.131.194  (Proxied or DNS-only)"
echo "   A  media-mcp          -> 161.97.131.194  (Proxied)"
echo "======================================================================"
