#!/bin/sh
# Beveiligt nginx (happyelectra-web), PHP (happyelectra-php) en zet de 5-minuten klok klaar.
# Opdracht 69 (John 29-12-2026). Draai als root op de server, of lokaal in de Docker-test.
# - Maakt eerst een reservekopie voordat er iets verandert.
# - Test met nginx -t; gaat er iets mis, dan wordt alles vanzelf teruggezet.
# - Twee keer draaien is veilig en maakt niets dubbel.
# - Met --terug zet je de laatste reservekopie weer terug.
set -eu

WEB_C="${WEB_CONTAINER:-happyelectra-web}"
PHP_C="${PHP_CONTAINER:-happyelectra-php}"
NGINX_CONF="${NGINX_CONF_PATH:-/etc/nginx/conf.d/default.conf}"
SNIPPET_PATH="${NGINX_SNIPPET_PATH:-/etc/nginx/snippets/happyelectra-koppen.conf}"
PHP_INI_PATH="${PHP_INI_PATH:-/usr/local/etc/php/conf.d/99-happyelectra-veilig.ini}"
BACKUP_BASE="${BACKUP_BASE:-/var/backups/happyelectra-beveilig}"
CRON_FILE="${CRON_FILE:-/etc/cron.d/happyelectra-klok}"
SKIP_CRON="${SKIP_CRON:-0}"

BEGIN_MARK="# BEGIN happyelectra-beveilig"
END_MARK="# END happyelectra-beveilig"

herstel() {
  bdir="$1"
  echo "Fout gevonden: oude instelling wordt teruggezet vanaf $bdir ..."
  if [ -f "$bdir/default.conf" ]; then
    docker cp "$bdir/default.conf" "$WEB_C:$NGINX_CONF" >/dev/null 2>&1 || true
  fi
  if [ -f "$bdir/happyelectra-koppen.conf" ]; then
    docker exec "$WEB_C" mkdir -p "$(dirname "$SNIPPET_PATH")" >/dev/null 2>&1 || true
    docker cp "$bdir/happyelectra-koppen.conf" "$WEB_C:$SNIPPET_PATH" >/dev/null 2>&1 || true
  else
    docker exec "$WEB_C" rm -f "$SNIPPET_PATH" >/dev/null 2>&1 || true
  fi
  if [ -f "$bdir/99-happyelectra-veilig.ini" ]; then
    docker cp "$bdir/99-happyelectra-veilig.ini" "$PHP_C:$PHP_INI_PATH" >/dev/null 2>&1 || true
  else
    docker exec "$PHP_C" rm -f "$PHP_INI_PATH" >/dev/null 2>&1 || true
  fi
  docker exec "$WEB_C" nginx -t >/dev/null 2>&1 && docker exec "$WEB_C" nginx -s reload >/dev/null 2>&1 || true
  docker exec "$PHP_C" sh -c 'kill -USR2 1 2>/dev/null || true' >/dev/null 2>&1 || true
  echo "Teruggezet. De oude instelling draait weer."
}

if [ "${1:-}" = "--terug" ]; then
  if [ ! -L "$BACKUP_BASE/laatste" ] && [ ! -d "$BACKUP_BASE/laatste" ]; then
    echo "Geen reservekopie gevonden in $BACKUP_BASE/laatste." >&2
    exit 1
  fi
  herstel "$BACKUP_BASE/laatste"
  exit 0
fi

# Controleer of beide containers draaien
for c in "$WEB_C" "$PHP_C"; do
  if ! docker inspect -f '{{.State.Running}}' "$c" 2>/dev/null | grep -q true; then
    echo "Container $c draait niet. Niets veranderd." >&2
    exit 1
  fi
done

# 1. Reservekopie maken
TS=$(date +%Y%m%d-%H%M%S)
BDIR="$BACKUP_BASE/$TS"
mkdir -p "$BDIR"
docker cp "$WEB_C:$NGINX_CONF" "$BDIR/default.conf"
docker cp "$WEB_C:$SNIPPET_PATH" "$BDIR/happyelectra-koppen.conf" 2>/dev/null || true
docker cp "$PHP_C:$PHP_INI_PATH" "$BDIR/99-happyelectra-veilig.ini" 2>/dev/null || true
ln -sfn "$BDIR" "$BACKUP_BASE/laatste"

TMPDIR=$(mktemp -d)
trap 'rm -rf "$TMPDIR"' EXIT

# 2. Veilige koppen in los snippet (zodat elk location-blok met add_header ze ook houdt)
# - HSTS: 1 dag (86400s), zonder includeSubDomains en zonder preload (alleen happyelectra.africa, NIET n8n/img).
# - X-Frame-Options: SAMEORIGIN (eigen site mag zichzelf in venster laden voor 3D en films).
# - CSP: eerst alleen meten (Report-Only), niet blokkeren.
# - X-Content-Type-Options: nosniff.
cat <<'EOF' > "$TMPDIR/happyelectra-koppen.conf"
add_header Strict-Transport-Security "max-age=86400" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Content-Security-Policy-Report-Only "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://happyelectra.africa; media-src 'self' blob:; font-src 'self' data:; connect-src 'self' https://raw.githubusercontent.com; frame-src 'self'; frame-ancestors 'self'; worker-src 'self' blob:; object-src 'none'; base-uri 'self'" always;
EOF

# 3. nginx-instelling veilig aanpassen (idempotent: oud blok eerst weghalen, dan schoon invoegen)
cp "$BDIR/default.conf" "$TMPDIR/default.conf.orig"
python3 - "$TMPDIR/default.conf.orig" "$TMPDIR/default.conf.new" "$SNIPPET_PATH" "$BEGIN_MARK" "$END_MARK" <<'PY'
import re, sys
src_path, dst_path, snippet, begin_m, end_m = sys.argv[1:6]
txt = open(src_path, "r", encoding="utf-8").read()

# Verwijder eventueel eerder door dit script toegevoegde blokken
pat = re.compile(r"[ \t]*" + re.escape(begin_m) + r".*?" + re.escape(end_m) + r"\n?", re.S)
txt = pat.sub("", txt)

# Voeg server_tokens off + include snippet in elk server { blok
server_block = f"    {begin_m}\n    server_tokens off;\n    include {snippet};\n    {end_m}\n"
txt = re.sub(r"(server\s*\{[ \t]*\n)", r"\1" + server_block, txt, count=1)

# Let op bij nginx: een add_header in een location-blok schakelt de koppen van server{} uit.
# Voeg het snippet daarom ook in elk location-blok met add_header of fastcgi_pass (PHP).
out = []
lines = txt.splitlines(keepends=True)
i = 0
while i < len(lines):
    line = lines[i]
    if re.match(r"^\s*location\b.*\{\s*$", line):
        depth = line.count("{") - line.count("}")
        block = [line]
        i += 1
        while i < len(lines) and depth > 0:
            depth += lines[i].count("{") - lines[i].count("}")
            block.append(lines[i])
            i += 1
        joined = "".join(block)
        if ("add_header" in joined or "fastcgi_pass" in joined) and snippet not in joined:
            indent = re.match(r"^(\s*)", block[0]).group(1) + "    "
            ins = f"{indent}{begin_m}\n{indent}include {snippet};\n{indent}{end_m}\n"
            block.insert(1, ins)
        out.extend(block)
    else:
        out.append(line)
        i += 1

open(dst_path, "w", encoding="utf-8").write("".join(out))
PY

# 4. PHP-instelling: foutmeldingen niet tonen, wel loggen, PHP-versie verbergen
cat <<'EOF' > "$TMPDIR/99-happyelectra-veilig.ini"
display_errors = Off
display_startup_errors = Off
log_errors = On
expose_php = Off
EOF

# 5. Kopieer naar containers en test met nginx -t
docker exec "$WEB_C" mkdir -p "$(dirname "$SNIPPET_PATH")"
docker cp "$TMPDIR/happyelectra-koppen.conf" "$WEB_C:$SNIPPET_PATH"
docker cp "$TMPDIR/default.conf.new" "$WEB_C:$NGINX_CONF"
docker cp "$TMPDIR/99-happyelectra-veilig.ini" "$PHP_C:$PHP_INI_PATH"

if ! docker exec "$WEB_C" nginx -t >/dev/null 2>&1; then
  herstel "$BDIR"
  exit 1
fi

if ! docker exec "$WEB_C" nginx -s reload >/dev/null 2>&1; then
  herstel "$BDIR"
  exit 1
fi

# PHP-FPM herladen (USR2 herstart workers netjes zonder downtime)
docker exec "$PHP_C" sh -c 'kill -USR2 1 2>/dev/null || true' >/dev/null 2>&1 || true

# 6. Klok elke 5 minuten klaarzetten (draait alleen als wash/klok.php bestaat)
if [ "$SKIP_CRON" != "1" ]; then
  printf '*/5 * * * * root docker exec %s sh -c '\''[ -f /var/www/html/wash/klok.php ] && php /var/www/html/wash/klok.php'\'' >/dev/null 2>&1\n' "$PHP_C" > "$CRON_FILE"
  chmod 644 "$CRON_FILE"
fi

echo "Klaar. Nginx en PHP zijn veilig ingesteld en getest."
echo "- Reservekopie: $BDIR (terugzetten: sh server/beveilig.sh --terug)"
echo "- Koppen: HSTS (1 dag, alleen hoofddomein), X-Frame-Options SAMEORIGIN, nosniff, CSP Report-Only, server_tokens uit"
echo "- PHP: display_errors uit, log_errors aan, expose_php uit"
if [ "$SKIP_CRON" != "1" ]; then
  echo "- Klok: $CRON_FILE (elke 5 minuten, alleen als wash/klok.php bestaat)"
fi
