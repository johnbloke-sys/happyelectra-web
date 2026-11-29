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
OLD=$(git -C "$REPO_DIR" rev-parse HEAD)
git -C "$REPO_DIR" fetch -q origin live
NEW=$(git -C "$REPO_DIR" rev-parse origin/live)
if [ "$OLD" != "$NEW" ] || [ ! -f "$WEB_DIR/manifest.json" ]; then
  git -C "$REPO_DIR" reset -q --hard origin/live
  find "$REPO_DIR" -mindepth 1 -maxdepth 1 ! -name ".git" ! -name "setup-hetzner.sh" -exec cp -af {} "$WEB_DIR/" \;
fi
EOF

chmod +x /usr/local/bin/sync-happyelectra.sh
find "$REPO_DIR" -mindepth 1 -maxdepth 1 ! -name ".git" ! -name "setup-hetzner.sh" -exec cp -af {} "$WEB_DIR/" \;

printf '* * * * * root /usr/local/bin/sync-happyelectra.sh >/dev/null 2>&1\n' > /etc/cron.d/happyelectra-sync
chmod 644 /etc/cron.d/happyelectra-sync

echo "✅ Klaar! Automatische sync staat aan. Bestanden in $WEB_DIR:"
ls -lh "$WEB_DIR/"
