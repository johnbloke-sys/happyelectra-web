#!/bin/sh
# Beveiligt nginx (happyelectra-web), PHP (happyelectra-php) en zet de 5-minuten klok klaar.
# Opdrachten 69 & 73B (John 29-12-2026). Draai als root op de server.
# - Bewaart de allereerste instelling apart als 'origineel' en overschrijft die NOOIT.
# - Test met nginx -t; gaat er iets mis, dan wordt alles teruggezet met echte foutcontrole.
# - Leest het webpad en de PHP-gebruiker (bv. 82:82) rechtstreeks uit de php-container voor de klok.
# - Werkt ook /etc/happyelectra/nginx-default.conf bij voor als de container ooit opnieuw gemaakt wordt.
# - Met --terug zet je de allereerste originele instelling weer terug.
set -eu

WEB_C="${WEB_CONTAINER:-happyelectra-web}"
PHP_C="${PHP_CONTAINER:-happyelectra-php}"
NGINX_CONF="${NGINX_CONF_PATH:-/etc/nginx/conf.d/default.conf}"
HOST_NGINX_CONF="${HOST_NGINX_CONF_PATH:-/etc/happyelectra/nginx-default.conf}"
SNIPPET_PATH="${NGINX_SNIPPET_PATH:-/etc/nginx/snippets/happyelectra-koppen.conf}"
PHP_INI_PATH="${PHP_INI_PATH:-/usr/local/etc/php/conf.d/99-happyelectra-veilig.ini}"
BACKUP_BASE="${BACKUP_BASE:-/var/backups/happyelectra-beveilig}"
CRON_FILE="${CRON_FILE:-/etc/cron.d/happyelectra-klok}"
SKIP_CRON="${SKIP_CRON:-0}"

BEGIN_MARK="# BEGIN happyelectra-beveilig"
END_MARK="# END happyelectra-beveilig"

herstel() {
  bdir="$1"
  fout=0
  echo "Oude instelling wordt teruggezet vanaf $bdir ..."
  if [ -f "$bdir/default.conf" ]; then
    if ! docker cp "$bdir/default.conf" "$WEB_C:$NGINX_CONF" >/dev/null 2>&1; then
      echo "FOUT: kon $NGINX_CONF niet terugzetten in $WEB_C." >&2
      fout=1
    fi
  else
    echo "FOUT: $bdir/default.conf ontbreekt." >&2
    fout=1
  fi
  if [ -f "$bdir/host-nginx-default.conf" ] && [ -d "$(dirname "$HOST_NGINX_CONF")" ]; then
    if ! cp -f "$bdir/host-nginx-default.conf" "$HOST_NGINX_CONF"; then
      echo "FOUT: kon $HOST_NGINX_CONF niet terugzetten." >&2
      fout=1
    fi
  fi
  if [ -f "$bdir/happyelectra-koppen.conf" ]; then
    docker exec "$WEB_C" mkdir -p "$(dirname "$SNIPPET_PATH")" >/dev/null 2>&1 || fout=1
    docker cp "$bdir/happyelectra-koppen.conf" "$WEB_C:$SNIPPET_PATH" >/dev/null 2>&1 || fout=1
  else
    docker exec "$WEB_C" rm -f "$SNIPPET_PATH" >/dev/null 2>&1 || fout=1
  fi
  if [ -f "$bdir/99-happyelectra-veilig.ini" ]; then
    docker cp "$bdir/99-happyelectra-veilig.ini" "$PHP_C:$PHP_INI_PATH" >/dev/null 2>&1 || fout=1
  else
    docker exec "$PHP_C" rm -f "$PHP_INI_PATH" >/dev/null 2>&1 || fout=1
  fi
  if ! docker exec "$WEB_C" nginx -t >/dev/null 2>&1; then
    echo "FOUT: nginx -t mislukte na terugzetten." >&2
    fout=1
  elif ! docker exec "$WEB_C" nginx -s reload >/dev/null 2>&1; then
    echo "FOUT: nginx herladen mislukte na terugzetten." >&2
    fout=1
  fi
  docker exec "$PHP_C" sh -c 'kill -USR2 1 2>/dev/null || true' >/dev/null 2>&1 || true
  if [ "$fout" -ne 0 ]; then
    echo "LET OP: terugzetten is NIET helemaal gelukt. Controleer $WEB_C en $PHP_C handmatig." >&2
    return 1
  fi
  echo "Teruggezet. De oude instelling draait weer en nginx -t is goed."
  return 0
}

if [ "$#" -gt 1 ]; then echo "Geef één optie." >&2; exit 2; fi
case "${1:-}" in
  ""|--blokkeer|--meld|--terug) ;;
  *) echo "Onbekende optie. Kies --blokkeer, --meld of --terug." >&2; exit 2 ;;
esac

if [ "${1:-}" = "--terug" ]; then
  if [ ! -d "$BACKUP_BASE/origineel" ]; then
    echo "Geen originele reservekopie gevonden in $BACKUP_BASE/origineel." >&2
    exit 1
  fi
  herstel "$BACKUP_BASE/origineel"
  exit $?
fi

# Controleer of beide containers draaien
for c in "$WEB_C" "$PHP_C"; do
  if ! docker inspect -f '{{.State.Running}}' "$c" 2>/dev/null | grep -q true; then
    echo "Container $c draait niet. Niets veranderd." >&2
    exit 1
  fi
done

# 1. Lees webpad en PHP-gebruiker (niet root!) uit de php-container
PHP_WEB_DIR=$(docker inspect -f '{{range .Mounts}}{{if eq .Source "/var/www/html"}}{{.Destination}}{{end}}{{end}}' "$PHP_C" 2>/dev/null || true)
if [ -z "$PHP_WEB_DIR" ]; then
  PHP_WEB_DIR=$(docker exec "$PHP_C" sh -c 'for d in /usr/share/nginx/html /var/www/html; do [ -d "$d/wash" ] && echo "$d" && break; done' 2>/dev/null || true)
fi
if [ -z "$PHP_WEB_DIR" ]; then
  echo "Kon de webmap in container $PHP_C niet vinden (verwacht koppeling van /var/www/html). Niets veranderd." >&2
  exit 1
fi

PHP_UID=$(docker exec "$PHP_C" sh -c 'id -u www-data 2>/dev/null || ps -o uid= -o comm= 2>/dev/null | awk "\$2 ~ /php-fpm/ && \$1 != 0 {print \$1; exit}"' 2>/dev/null || true)
PHP_GID=$(docker exec "$PHP_C" sh -c 'id -g www-data 2>/dev/null || ps -o gid= -o comm= 2>/dev/null | awk "\$2 ~ /php-fpm/ && \$1 != 0 {print \$1; exit}"' 2>/dev/null || true)
if [ -z "$PHP_UID" ] || [ "$PHP_UID" = "0" ]; then PHP_UID="82"; fi
if [ -z "$PHP_GID" ] || [ "$PHP_GID" = "0" ]; then PHP_GID="82"; fi

# 2. Reservekopie maken (origineel wordt apart bewaard en NOOIT overschreven)
TS=$(date +%Y%m%d-%H%M%S)
mkdir -p "$BACKUP_BASE"
BDIR=$(mktemp -d "$BACKUP_BASE/$TS.XXXXXX")
docker cp "$WEB_C:$NGINX_CONF" "$BDIR/default.conf"
if [ -f "$HOST_NGINX_CONF" ]; then
  cp -f "$HOST_NGINX_CONF" "$BDIR/host-nginx-default.conf"
fi
# Een mislukte kopie mag niet gelden als een eerste installatie.
bewaar_indien_aanwezig() {
  aanwezig=$(docker exec "$1" sh -c 'if [ -e "$1" ]; then echo ja; else echo nee; fi' sh "$2")
  case "$aanwezig" in
    ja) docker cp "$1:$2" "$BDIR/$3" ;;
    nee) ;;
    *) exit 1 ;;
  esac
}
bewaar_indien_aanwezig "$WEB_C" "$SNIPPET_PATH" happyelectra-koppen.conf
bewaar_indien_aanwezig "$PHP_C" "$PHP_INI_PATH" 99-happyelectra-veilig.ini
if [ ! -d "$BACKUP_BASE/origineel" ]; then
  cp -a "$BDIR" "$BACKUP_BASE/origineel"
fi
ln -sfn "$BDIR" "$BACKUP_BASE/laatste"

TMPDIR=$(mktemp -d)
trap 'rm -rf "$TMPDIR"' EXIT

# 3. Veilige koppen in los snippet (ook bij foutpagina's via 'always')
CSP=Content-Security-Policy-Report-Only
case "${1:-}" in
  --blokkeer) CSP=Content-Security-Policy ;;
  --meld) ;;
  "")
    oud="$BDIR/happyelectra-koppen.conf"
    if [ -f "$oud" ]; then
      if grep -Eq '^[[:space:]]*add_header[[:space:]]+Content-Security-Policy[[:space:]]' "$oud"; then
        CSP=Content-Security-Policy
      elif ! grep -Eq '^[[:space:]]*add_header[[:space:]]+Content-Security-Policy-Report-Only[[:space:]]' "$oud"; then
        echo "Onbekende CSP-stand. Niets veranderd." >&2
        exit 1
      fi
    fi ;;
esac
cat <<EOF > "$TMPDIR/happyelectra-koppen.conf"
add_header Strict-Transport-Security "max-age=86400" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header $CSP "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://happyelectra.africa; media-src 'self' blob:; font-src 'self' data:; connect-src 'self' https://raw.githubusercontent.com; frame-src 'self'; frame-ancestors 'self'; worker-src 'self' blob:; object-src 'none'; base-uri 'self'" always;
EOF

# 4. nginx-instelling veilig aanpassen (idempotent)
cp "$BDIR/default.conf" "$TMPDIR/default.conf.orig"
python3 - "$TMPDIR/default.conf.orig" "$TMPDIR/default.conf.new" "$SNIPPET_PATH" "$BEGIN_MARK" "$END_MARK" <<'PY'
import re, sys
src_path, dst_path, snippet, begin_m, end_m = sys.argv[1:6]
txt = open(src_path, "r", encoding="utf-8").read()

pat = re.compile(r"[ \t]*" + re.escape(begin_m) + r".*?" + re.escape(end_m) + r"\n?", re.S)
txt = pat.sub("", txt)

server_block = f"    {begin_m}\n    server_tokens off;\n    include {snippet};\n    {end_m}\n"
txt = re.sub(r"(server\s*\{[ \t]*\n)", r"\1" + server_block, txt, count=1)

if begin_m not in txt:
    sys.exit("Geen passend serverblok gevonden.")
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

# 5. PHP-instelling: foutmeldingen niet tonen, wel loggen, PHP-versie verbergen
cat <<'EOF' > "$TMPDIR/99-happyelectra-veilig.ini"
display_errors = Off
display_startup_errors = Off
log_errors = On
expose_php = Off
EOF

# 6. Kopieer naar containers en test met nginx -t
trap 'rc=$?; trap - EXIT; herstel "$BDIR" || true; rm -rf "$TMPDIR"; exit "$rc"' EXIT
docker exec "$WEB_C" mkdir -p "$(dirname "$SNIPPET_PATH")"
docker cp "$TMPDIR/happyelectra-koppen.conf" "$WEB_C:$SNIPPET_PATH"
docker cp "$TMPDIR/default.conf.new" "$WEB_C:$NGINX_CONF"
docker cp "$TMPDIR/99-happyelectra-veilig.ini" "$PHP_C:$PHP_INI_PATH"

docker exec "$WEB_C" nginx -t
docker exec "$WEB_C" nginx -s reload

# Werk ook de host-kopie /etc/happyelectra/nginx-default.conf bij als die map bestaat
if [ -d "$(dirname "$HOST_NGINX_CONF")" ]; then
  cp -f "$TMPDIR/default.conf.new" "$HOST_NGINX_CONF"
fi

trap 'rm -rf "$TMPDIR"' EXIT

# PHP-FPM herladen
docker exec "$PHP_C" sh -c 'kill -USR2 1 2>/dev/null || true' >/dev/null 2>&1 || true

# 7. Klok elke 5 minuten klaarzetten: draait als PHP-gebruiker (niet root!) met echt webpad uit de container
if [ "$SKIP_CRON" != "1" ]; then
  printf '*/5 * * * * root docker exec -u %s:%s %s sh -c '\''[ -f %s/wash/klok.php ] && php %s/wash/klok.php'\'' >/dev/null 2>&1\n' \
    "$PHP_UID" "$PHP_GID" "$PHP_C" "$PHP_WEB_DIR" "$PHP_WEB_DIR" > "$CRON_FILE"
  chmod 644 "$CRON_FILE"
fi

echo "Klaar. Nginx en PHP zijn veilig ingesteld en getest."
echo "- Originele reservekopie (blijft altijd bewaard): $BACKUP_BASE/origineel"
echo "- Terugzetten naar origineel: sh server/beveilig.sh --terug"
echo "- Koppen: HSTS (1 dag, alleen hoofddomein), X-Frame-Options SAMEORIGIN, nosniff, $CSP, server_tokens uit"
echo "- PHP: display_errors uit, log_errors aan, expose_php uit"
if [ -d "$(dirname "$HOST_NGINX_CONF")" ]; then
  echo "- Host-kopie bijgewerkt: $HOST_NGINX_CONF"
fi
if [ "$SKIP_CRON" != "1" ]; then
  echo "- Klok: $CRON_FILE (elke 5 minuten als gebruiker $PHP_UID:$PHP_GID op $PHP_WEB_DIR/wash/klok.php)"
fi
