#!/bin/bash
# Copies the site into public_html with web-readable permissions.
set -e
cd "$(dirname "$0")"
DEST="$HOME/public_html/"
EXCLUDES=(--exclude='.git' --exclude='.cpanel.yml' --exclude='deploy.sh' --exclude='README.md' --exclude='tools')
if command -v rsync >/dev/null 2>&1; then
  rsync -a --chmod=D755,F644 "${EXCLUDES[@]}" ./ "$DEST"
else
  tar -c "${EXCLUDES[@]}" . | tar -x -C "$DEST" --no-same-permissions
  find . -path ./.git -prune -o -type d ! -name . -print | while read -r d; do chmod 755 "$DEST$d" 2>/dev/null || true; done
  find . -path ./.git -prune -o -type f ! -name .cpanel.yml ! -name deploy.sh ! -name README.md -print | while read -r f; do chmod 644 "$DEST$f" 2>/dev/null || true; done
fi

# Remove the old static .html pages from the first version of the site.
# Their addresses still work: .htaccess redirects them to the new pages.
for f in index.html about.html courses.html blog.html gallery.html contact.html thanks.html 404.html \
         style.css script.js contact.js gallery.js gallery-list.php; do
  rm -f "$DEST$f"
done
rm -f "$DEST"courses/*.html "$DEST"blog/*.html
rmdir "$DEST"courses "$DEST"blog 2>/dev/null || true
