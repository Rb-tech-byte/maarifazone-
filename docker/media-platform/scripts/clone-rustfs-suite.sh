#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SOURCES_DIR="${ROOT_DIR}/sources"
mkdir -p "${SOURCES_DIR}"

clone_or_update() {
  local name="$1" url="$2" ref="$3"
  local target="${SOURCES_DIR}/${name}"
  if [[ -d "${target}/.git" ]]; then
    echo "==> Updating ${name} (${ref})..."
    git -C "${target}" fetch --depth 1 origin "${ref}"
    git -C "${target}" checkout -f FETCH_HEAD
  else
    echo "==> Cloning ${url} (${ref}) -> ${target}..."
    git clone --depth 1 --branch "${ref}" "${url}" "${target}"
  fi
}

clone_or_update "rustfs"  "https://github.com/rustfs/rustfs.git"  "1.0.7"
clone_or_update "console" "https://github.com/rustfs/console.git" "main"
clone_or_update "cli"     "https://github.com/rustfs/cli.git"     "main"
clone_or_update "mcp"     "https://github.com/rustfs/mcp.git"     "main"

echo ""
echo "All RustFS Apache-2.0 repositories cloned cleanly into ${SOURCES_DIR}."
echo "Build custom images: cd ${ROOT_DIR} && docker compose --profile custom-console --profile mcp build"

