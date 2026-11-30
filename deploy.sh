#!/bin/bash
# Copies the site into public_html. Run by cron after `git pull`.
set -e
cd "$(dirname "$0")"
DEST="$HOME/public_html/"
EXCLUDES=(--exclude='.git' --exclude='.cpanel.yml' --exclude='deploy.sh' --exclude='README.md')
if command -v rsync >/dev/null 2>&1; then
  rsync -a "${EXCLUDES[@]}" ./ "$DEST"
else
  tar -c "${EXCLUDES[@]}" . | tar -x -C "$DEST"
fi
