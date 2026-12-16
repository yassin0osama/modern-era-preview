#!/bin/sh
set -eu

cd /app
BASE="${PERSIST_ROOT:-/var/data/modern-era}"
DATA_DIR="$BASE/data"
UPLOAD_DIR="$BASE/uploads"
ASSET_DIR="$BASE/assets"
MARKER="$BASE/.initialized-v1"

mkdir -p "$DATA_DIR" "$UPLOAD_DIR" "$ASSET_DIR"

if [ ! -f "$MARKER" ]; then
  if [ -d /seed/data ]; then
    cp -a /seed/data/. "$DATA_DIR/" 2>/dev/null || true
  fi
  if [ -d /seed/uploads ]; then
    cp -a /seed/uploads/. "$UPLOAD_DIR/" 2>/dev/null || true
  fi
  # Admin credentials are generated from Render's ADMIN_USERNAME / ADMIN_PASSWORD.
  rm -f "$DATA_DIR/admins.json"
  touch "$MARKER"
fi

# Assets (logo, favicon, hero art) live on the persistent disk so a logo
# replaced from the dashboard survives restarts and redeploys. Files shipped
# with the image are only added when missing; replaced files are never overwritten.
if [ -d /seed/assets ]; then
  for f in /seed/assets/* /seed/assets/.[!.]*; do
    [ -e "$f" ] || continue
    name=$(basename "$f")
    [ -e "$ASSET_DIR/$name" ] || cp -a "$f" "$ASSET_DIR/$name"
  done
fi

rm -rf /app/data /app/uploads /app/assets
ln -s "$DATA_DIR" /app/data
ln -s "$UPLOAD_DIR" /app/uploads
ln -s "$ASSET_DIR" /app/assets

exec php \
  -d upload_max_filesize=20M \
  -d post_max_size=24M \
  -d memory_limit=256M \
  -d max_execution_time=120 \
  -S "0.0.0.0:${PORT:-10000}" router.php
