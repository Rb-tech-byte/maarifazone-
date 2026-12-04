#!/usr/bin/env bash
# ==============================================================================
# Maarifazone Sovereign Media Stack — Safe Docker Engine + Pre-Built GHCR Deploy
# Supports: Ubuntu / Debian (apt) AND AlmaLinux / Rocky / CloudLinux / RHEL (dnf/yum)
# Safe for cPanel/WHM + CSF Firewall (binds media ports to 127.0.0.1 by default).
# ZERO server-side Docker builds — pulls pre-built GHCR images only (--no-build).
#
# Usage:
#   bash deploy/install-docker-media.sh \
#     --ghcr-user="Rb-tech-byte" \
#     --ghcr-token="<YOUR_GHCR_PAT>" \
#     --media-tag="latest"
# ==============================================================================
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"

GHCR_USER="${GHCR_USER:-Rb-tech-byte}"
GHCR_TOKEN="${GHCR_TOKEN:-}"
MEDIA_TAG="${MEDIA_RELEASE_TAG:-latest}"
MEDIA_BIND_HOST="${MEDIA_BIND_HOST:-127.0.0.1}"
DOCKER_TAR="${DOCKER_TAR:-}"
SKIP_DEPLOY_ALL="false"

for arg in "$@"; do
  case "${arg}" in
    --ghcr-user=*) GHCR_USER="${arg#*=}" ;;
    --ghcr-token=*) GHCR_TOKEN="${arg#*=}" ;;
    --media-tag=*) MEDIA_TAG="${arg#*=}" ;;
    --media-bind-host=*) MEDIA_BIND_HOST="${arg#*=}" ;;
    --docker-tar=*) DOCKER_TAR="${arg#*=}" ;;
    --install-only) SKIP_DEPLOY_ALL="true" ;;
    -h|--help)
      sed -n '2,12p' "$0"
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
  echo "ERROR: Must be run as root to install Docker Engine & configure daemon/CSF." >&2
  exit 1
fi

# 1. Check OS & Virtualization compatibility
. /etc/os-release
OS_ID="${ID:-unknown}"
OS_LIKE="${ID_LIKE:-}"
VIRT="$(systemd-detect-virt 2>/dev/null || echo unknown)"
log "Detected OS: ${PRETTY_NAME:-${OS_ID}} | Virtualization: ${VIRT}"
free -h | head -n 2
df -h / | tail -n 1

if [[ "${VIRT}" =~ ^(openvz|virtuozzo)$ ]]; then
  echo "ERROR: Virtualization '${VIRT}' does not support Docker Engine kernel namespaces." >&2
  echo "Use a KVM/dedicated VPS for the Sovereign Media Docker stack." >&2
  exit 1
fi

# 2. Install Docker Engine + Docker Compose v2 Plugin (distro-aware)
if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
  log "Installing Docker Engine + Compose v2 plugin for ${OS_ID}..."
  if [[ "${OS_ID}" =~ ^(ubuntu|debian)$ ]] || [[ "${OS_LIKE}" == *debian* ]]; then
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -y
    apt-get install -y ca-certificates curl gnupg
    install -m 0755 -d /etc/apt/keyrings
    if [[ ! -f /etc/apt/keyrings/docker.asc ]]; then
      curl -fsSL "https://download.docker.com/linux/${OS_ID}/gpg" -o /etc/apt/keyrings/docker.asc
      chmod a+r /etc/apt/keyrings/docker.asc
    fi
    CODENAME="${VERSION_CODENAME:-$(lsb_release -cs 2>/dev/null || echo jammy)}"
    echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/${OS_ID} ${CODENAME} stable" \
      > /etc/apt/sources.list.d/docker.list
    apt-get update -y
    apt-get install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
  elif [[ "${OS_ID}" =~ ^(almalinux|rocky|centos|rhel|cloudlinux|ol)$ ]] || [[ "${OS_LIKE}" == *rhel* ]] || [[ "${OS_LIKE}" == *fedora* ]]; then
    PKG_MGR="$(command -v dnf || command -v yum)"
    "${PKG_MGR}" install -y dnf-plugins-core curl ca-certificates 2>/dev/null || "${PKG_MGR}" install -y yum-utils curl ca-certificates
    if command -v dnf >/dev/null 2>&1; then
      dnf config-manager --add-repo https://download.docker.com/linux/rhel/docker-ce.repo 2>/dev/null \
        || dnf config-manager --add-repo https://download.docker.com/linux/centos/docker-ce.repo
      # Replace AlmaLinux/RHEL default podman-docker shim cleanly with Docker CE
      dnf install -y --allowerasing docker-ce docker-ce-cli containerd.io docker-compose-plugin
    else
      yum-config-manager --add-repo https://download.docker.com/linux/centos/docker-ce.repo
      yum remove -y podman-docker 2>/dev/null || true
      yum install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
    fi
  else
    echo "ERROR: Unsupported OS '${OS_ID}'. Install Docker Engine manually and re-run deploy/deploy-all.sh --with-media." >&2
    exit 1
  fi
else
  log "Docker Engine & Compose plugin already installed: $(docker --version) / $(docker compose version)"
fi

# 3. Configure Docker daemon safely (log rotation; cPanel/CSF friendly)
log "Configuring /etc/docker/daemon.json with safe log rotation..."
mkdir -p /etc/docker
if [[ ! -f /etc/docker/daemon.json ]]; then
  cat > /etc/docker/daemon.json <<'EOF'
{
  "log-driver": "json-file",
  "log-opts": {
    "max-size": "10m",
    "max-file": "3"
  }
}
EOF
fi

# Guard against leftover AlmaLinux/RHEL podman DOCKER_HOST pointing at podman.sock
if [[ "${DOCKER_HOST:-}" == *podman* ]]; then
  unset DOCKER_HOST
fi

systemctl enable --now docker
docker info >/dev/null
echo "Docker daemon is running: $(docker --version)"
echo "Docker Compose plugin   : $(docker compose version)"

# 4. If cPanel CSF Firewall is present, enable CSF Docker compatibility safely
if [[ -f /etc/csf/csf.conf ]] && command -v csf >/dev/null 2>&1; then
  if grep -qE '^DOCKER\s*=\s*"0"' /etc/csf/csf.conf; then
    log "Detected CSF Firewall (/etc/csf/csf.conf) -> enabling DOCKER = \"1\" and restarting CSF..."
    cp /etc/csf/csf.conf "/etc/csf/csf.conf.bak.$(date +%Y%m%d%H%M%S)"
    sed -i 's/^DOCKER\s*=\s*"0"/DOCKER = "1"/' /etc/csf/csf.conf
    csf -ra >/dev/null 2>&1 || true
  else
    log "CSF Firewall detected (DOCKER compatibility already enabled)."
  fi
fi

# 5. Deploy pre-built Sovereign Media stack + sync all courses & Iceberg catalog into RustFS
if [[ "${SKIP_DEPLOY_ALL}" != "true" ]]; then
  log "Running full-stack deploy with pre-built GHCR Media images (bound to ${MEDIA_BIND_HOST})..."
  DEPLOY_ARGS=(
    --no-git
    --with-media
    --media-bind-host="${MEDIA_BIND_HOST}"
    --media-tag="${MEDIA_TAG}"
    --ghcr-user="${GHCR_USER}"
    --non-interactive
  )
  [[ -n "${GHCR_TOKEN}" ]] && DEPLOY_ARGS+=(--ghcr-token="${GHCR_TOKEN}")
  [[ -n "${DOCKER_TAR}" ]] && DEPLOY_ARGS+=(--docker-tar="${DOCKER_TAR}")

  bash "${APP_DIR}/deploy/deploy-all.sh" "${DEPLOY_ARGS[@]}"
fi
