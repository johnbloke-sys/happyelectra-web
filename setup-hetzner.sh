#!/bin/sh
set -e

REPO_URL="https://github.com/johnbloke-sys/happyelectra-web.git"
REPO_DIR="/opt/happyelectra-web"
WEB_DIR="/var/www/html"

rm -rf "$REPO_DIR"
git clone -b live "$REPO_URL" "$REPO_DIR"

cat <<'EOF' > /usr/local/bin/sync-happyelectra.sh
#!/bin/sh
set -e
REPO_DIR="/opt/happyelectra-web"
WEB_DIR="/var/www/html"

kopieer_schoon() {
  # Kopieer alleen bestanden voor de website; sla interne mappen en .py-bestanden over.
  # kennis/nl.txt, kennis/en.txt, kennis/koken.json en kennis/bedragen.js blijven meegekopieerd.
  for item in "$REPO_DIR"/*; do
    naam=$(basename "$item")
    case "$naam" in
      .git|setup-hetzner.sh|tests|.github|server|AGENTS.md|ongebruikte-code.md|*.py)
        continue
        ;;
    esac
    cp -af "$item" "$WEB_DIR/"
  done
  # Verwijder .py-bestanden die in submappen (zoals kennis/) meegekopieerd zouden zijn
  find "$WEB_DIR" -maxdepth 2 -type f -name '*.py' -delete 2>/dev/null || true
}

OLD=$(git -C "$REPO_DIR" rev-parse HEAD)
git -C "$REPO_DIR" fetch -q origin live
NEW=$(git -C "$REPO_DIR" rev-parse origin/live)
if [ "$OLD" != "$NEW" ] || [ ! -f "$WEB_DIR/manifest.json" ]; then
  # Haal precies de bestanden weg die in git zijn verwijderd tussen OLD en NEW.
  # Verwijder NOOIT bestanden die niet in git staan.
  git -C "$REPO_DIR" diff --name-only --diff-filter=D "$OLD" "$NEW" | while IFS= read -r pad; do
    case "$pad" in
      ""|/*|*../*|*/../*|..) continue ;;
    esac
    if [ -f "$WEB_DIR/$pad" ]; then
      rm -f "$WEB_DIR/$pad"
    fi
  done
  git -C "$REPO_DIR" reset -q --hard origin/live
  kopieer_schoon
fi
EOF

chmod +x /usr/local/bin/sync-happyelectra.sh

# Eenmalige opruiming van bekende oude/interne bestanden op de website (vaste lijst)
rm -rf \
  "$WEB_DIR/tests" \
  "$WEB_DIR/.github" \
  "$WEB_DIR/server" \
  "$WEB_DIR/AGENTS.md" \
  "$WEB_DIR/ongebruikte-code.md" \
  "$WEB_DIR/wash/INSTELLEN.md" \
  "$WEB_DIR/kennis/meet_kaders.py"

for item in "$REPO_DIR"/*; do
  naam=$(basename "$item")
  case "$naam" in
    .git|setup-hetzner.sh|tests|.github|server|AGENTS.md|ongebruikte-code.md|*.py)
      continue
      ;;
  esac
  cp -af "$item" "$WEB_DIR/"
done
find "$WEB_DIR" -maxdepth 2 -type f -name '*.py' -delete 2>/dev/null || true

printf '* * * * * root /usr/local/bin/sync-happyelectra.sh >/dev/null 2>&1\n' > /etc/cron.d/happyelectra-sync
chmod 644 /etc/cron.d/happyelectra-sync

echo "Klaar. Automatische sync staat aan. Bestanden in $WEB_DIR:"
ls -lh "$WEB_DIR/"
