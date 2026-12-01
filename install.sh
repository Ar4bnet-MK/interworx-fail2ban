#!/bin/bash
# Install InterWorx Fail2Ban plugin (+ optional ModSecurity for max security).
#
# Usage:
#   ./install.sh [fresh|adopt|plugin-only|stack] [--with-modsecurity [/path/to/modsec-package-dir]]
set -euo pipefail
if [[ $(id -u) -ne 0 ]]; then echo "Run as root" >&2; exit 1; fi

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_SRC="$ROOT_DIR/plugin"
PLUGIN_DST="/usr/local/interworx/plugins/fail2ban"

MODE="fresh"
WITH_MODSEC=0
MODSEC_PKG_DIR=""

usage() {
  echo "Usage: $0 [fresh|adopt|plugin-only|stack] [--with-modsecurity [MODSEC_PKG_DIR]]" >&2
  exit 2
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    fresh|adopt|plugin-only|stack) MODE="$1"; shift ;;
    --with-modsecurity)
      WITH_MODSEC=1; shift
      if [[ $# -gt 0 && "$1" != -* ]]; then MODSEC_PKG_DIR="$1"; shift; fi
      ;;
    -h|--help) usage ;;
    *) echo "Unknown: $1" >&2; usage ;;
  esac
done

if [[ "$MODE" == "stack" ]]; then
  MODE="fresh"
  WITH_MODSEC=1
fi

if [[ ! -d /usr/local/interworx ]]; then echo "InterWorx not found" >&2; exit 1; fi

find_modsec_pkg() {
  local cand
  if [[ -n "$MODSEC_PKG_DIR" && -d "$MODSEC_PKG_DIR/plugin" && -f "$MODSEC_PKG_DIR/install.sh" ]]; then
    echo "$MODSEC_PKG_DIR"; return 0
  fi
  for cand in \
    "$ROOT_DIR/../interworx-modsecurity-0.5.3" \
    "$ROOT_DIR/../interworx-modsecurity-0.5.2" \
    "/root/iworx-modsecurity-release/interworx-modsecurity-0.5.3" \
    "/root/iworx-modsecurity-release/interworx-modsecurity-0.5.2"
  do
    if [[ -d "$cand/plugin" && -f "$cand/install.sh" ]]; then echo "$cand"; return 0; fi
  done
  for cand in "$ROOT_DIR"/../interworx-modsecurity-*/; do
    if [[ -d "${cand}plugin" && -f "${cand}install.sh" ]]; then echo "${cand%/}"; return 0; fi
  done
  return 1
}

echo "==> Installing Fail2Ban plugin to $PLUGIN_DST"
mkdir -p "$PLUGIN_DST"
rsync -a --delete --exclude '.git' --exclude 'var/*' "$PLUGIN_SRC/" "$PLUGIN_DST/"
mkdir -p "$PLUGIN_DST/var"; touch "$PLUGIN_DST/var/.gitkeep"
chown -R iworx:iworx "$PLUGIN_DST"
chown root:root "$PLUGIN_DST/bin/f2b-priv"
chmod 755 "$PLUGIN_DST/bin/f2b-priv" "$PLUGIN_DST/bin/f2b-ctl" \
  "$PLUGIN_DST/bin/smoke-test.sh" 2>/dev/null || true

echo "==> Installing MK branded security blocked page (403/406/429/503)"
bash "$ROOT_DIR/share/install-blocked-page.sh" "$ROOT_DIR/share/blocked.html"

echo "==> Enabling Fail2Ban plugin"
if [[ -x /home/interworx/bin/nodeworx.pex ]]; then
  /home/interworx/bin/nodeworx.pex -u -n -c Plugins -a edit --plugin_name fail2ban --status 1 || true
fi

if [[ "$MODE" == "plugin-only" ]]; then
  echo "plugin-only done. Open NodeWorx → Fail2Ban → Setup"
else
  echo "==> Running Fail2Ban setup ($MODE)"
  php "$PLUGIN_DST/bin/f2b-ctl" setup "$MODE"
fi

if [[ "$WITH_MODSEC" -eq 1 ]]; then
  echo
  echo "==> Maximum security: installing ModSecurity plugin as well"
  if ! MOD_DIR="$(find_modsec_pkg)"; then
    echo "ERROR: ModSecurity package directory not found." >&2
    echo "  $0 $MODE --with-modsecurity /path/to/interworx-modsecurity-*" >&2
    exit 1
  fi
  echo "    Using ModSecurity package: $MOD_DIR"
  # Avoid recursion: call modsec install without --with-fail2ban
  bash "$MOD_DIR/install.sh" "$MODE"
else
  if [[ ! -d /usr/local/interworx/plugins/modsecurity ]]; then
    echo
    echo "NOTE: ModSecurity plugin is not installed."
    echo "      For maximum security, re-run: $0 stack"
  fi
fi

echo "Done. Open NodeWorx → Server → Fail2Ban"
