#!/bin/sh
# Maakt één versleutelde reservekopie van de hele Happy Electra-server.
# Opdracht 79. Draai als root op de server: sh /opt/happyelectra-web/server/kopie.sh
#
# Inhoud van de kopie:
# 1. Database-export met pg_dumpall (zonder -t)
# 2. n8n-gegevens en encryptiesleutel
# 3. docker-compose en .env
# 4. /etc/happyelectra
# 5. De map met antwoorden, foto's en he_*.json
#
# - John kiest het wachtwoord zelf bij het draaien; het staat nooit in code, logboek of chat.
# - Bewaart op de server hooguit 3 kopieën (instelbaar via MAX_KOPIEEEN, standaard 3).
set -eu
umask 077

BACKUP_DIR="${BACKUP_DIR:-/var/backups/happyelectra-kopie}"
MAX_KOPIEEEN="${MAX_KOPIEEEN:-3}"
ETC_DIR="${ETC_DIR:-/etc/happyelectra}"
DATA_DIR="${DATA_DIR:-}"
COMPOSE_DIR="${COMPOSE_DIR:-}"
PG_C="${POSTGRES_CONTAINER:-}"
N8N_C="${N8N_CONTAINER:-}"
PHP_C="${PHP_CONTAINER:-happyelectra-php}"
# Optioneel alleen voor geautomatiseerde tests (nooit gebruiken met een echt wachtwoord op schijf):
PW_FILE="${KOPIE_WACHTWOORD_BESTAND:-}"

fout() {
  echo "FOUT: $*" >&2
  exit 1
}

benodigd() {
  command -v "$1" >/dev/null 2>&1 || fout "Programma '$1' is niet gevonden."
}

benodigd tar
benodigd gzip
benodigd openssl
benodigd docker

# 1. Wachtwoord ophalen (nooit via argumenten, nooit in logboek)
if [ -n "$PW_FILE" ]; then
  [ -r "$PW_FILE" ] || fout "Kan wachtwoordbestand niet lezen."
  PASS=$(tr -d '\r\n' < "$PW_FILE")
  [ -n "$PASS" ] || fout "Wachtwoordbestand is leeg."
else
  if [ ! -t 0 ]; then
    fout "Start dit script interactief zodat je zelf een wachtwoord kunt intypen."
  fi
  printf 'Kies een sterk wachtwoord voor deze kopie: ' >&2
  stty -echo
  IFS= read -r PASS
  stty echo
  printf '\n' >&2
  [ "${#PASS}" -ge 12 ] || fout "Gebruik een wachtwoord van minstens 12 tekens."
  printf 'Typ het wachtwoord nog een keer ter controle: ' >&2
  stty -echo
  IFS= read -r PASS2
  stty echo
  printf '\n' >&2
  [ "$PASS" = "$PASS2" ] || fout "De twee wachtwoorden zijn niet gelijk. Niets gemaakt."
  unset PASS2
fi

# 2. Tijdelijke werkmap (wordt altijd gewist, ook bij fout)
TMPDIR=$(mktemp -d)
cleanup() {
  rm -rf "$TMPDIR"
}
trap cleanup EXIT INT TERM

STAGE="$TMPDIR/inhoud"
mkdir -p "$STAGE/db" "$STAGE/n8n" "$STAGE/compose" "$STAGE/etc" "$STAGE/data"

# Wachtwoord veilig in een tijdelijk bestand (rechten 0600 door umask 077) voor openssl -pass file:
PASS_TMP="$TMPDIR/.pw"
printf '%s' "$PASS" > "$PASS_TMP"
unset PASS

# 3. Zoek containers als ze niet expliciet zijn opgegeven
if [ -z "$PG_C" ]; then
  PG_C=$(docker ps --format '{{.Names}} {{.Image}}' 2>/dev/null | awk 'tolower($1) ~ /postgres/ || tolower($2) ~ /postgres/ {print $1; exit}' || true)
fi
if [ -z "$N8N_C" ]; then
  N8N_C=$(docker ps --format '{{.Names}} {{.Image}}' 2>/dev/null | awk 'tolower($1) ~ /n8n/ || tolower($2) ~ /n8n/ {print $1; exit}' || true)
fi

# 4. Database-export met pg_dumpall (expliciet ZONDER -t)
[ -n "$PG_C" ] || fout "Geen draaiende PostgreSQL-container gevonden. Stel eventueel POSTGRES_CONTAINER in."
echo "1/5 Database exporteren uit $PG_C (pg_dumpall) ..."
docker exec "$PG_C" sh -c 'pg_dumpall -U "${POSTGRES_USER:-postgres}"' > "$STAGE/db/pg_dumpall.sql"
[ -s "$STAGE/db/pg_dumpall.sql" ] || fout "Database-export is leeg."

# 5. n8n + encryptiesleutel
[ -n "$N8N_C" ] || fout "Geen draaiende n8n-container gevonden. Stel eventueel N8N_CONTAINER in."
echo "2/5 n8n en encryptiesleutel ophalen uit $N8N_C ..."
N8N_HOST_DIR=$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/home/node/.n8n"}}{{.Source}}{{end}}{{end}}' "$N8N_C" 2>/dev/null || true)
if [ -n "$N8N_HOST_DIR" ] && [ -d "$N8N_HOST_DIR" ]; then
  cp -a "$N8N_HOST_DIR/." "$STAGE/n8n/dot-n8n/" 2>/dev/null || {
    mkdir -p "$STAGE/n8n/dot-n8n"
    cp -a "$N8N_HOST_DIR/." "$STAGE/n8n/dot-n8n/"
  }
else
  mkdir -p "$STAGE/n8n/dot-n8n"
  docker cp "$N8N_C:/home/node/.n8n/." "$STAGE/n8n/dot-n8n/"
fi
# Sla N8N_ENCRYPTION_KEY uit de container-omgeving ook apart op als die daar staat
N8N_ENV_KEY=$(docker inspect -f '{{range .Config.Env}}{{println .}}{{end}}' "$N8N_C" 2>/dev/null | grep '^N8N_ENCRYPTION_KEY=' || true)
if [ -n "$N8N_ENV_KEY" ]; then
  printf '%s\n' "$N8N_ENV_KEY" > "$STAGE/n8n/encryption-key.env"
fi
if [ ! -f "$STAGE/n8n/encryption-key.env" ] && ! grep -rq "encryptionKey" "$STAGE/n8n/dot-n8n" 2>/dev/null; then
  fout "Geen n8n encryptiesleutel gevonden in container-omgeving of /home/node/.n8n."
fi

# 6. docker-compose en .env
echo "3/5 docker-compose en .env kopiëren ..."
if [ -z "$COMPOSE_DIR" ]; then
  for c in "$N8N_C" "$PG_C" "$PHP_C"; do
    [ -n "$c" ] || continue
    cand=$(docker inspect -f '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "$c" 2>/dev/null || true)
    if [ -n "$cand" ] && [ -d "$cand" ]; then
      COMPOSE_DIR="$cand"
      break
    fi
  done
fi
if [ -z "$COMPOSE_DIR" ]; then
  for cand in /opt/happyelectra /opt/happyelectra-web /srv/happyelectra /root; do
    if [ -f "$cand/docker-compose.yml" ] || [ -f "$cand/docker-compose.yaml" ] || [ -f "$cand/compose.yml" ]; then
      COMPOSE_DIR="$cand"
      break
    fi
  done
fi
[ -n "$COMPOSE_DIR" ] && [ -d "$COMPOSE_DIR" ] || fout "Map met docker-compose niet gevonden. Stel eventueel COMPOSE_DIR in."

gevonden_compose=0
for f in "$COMPOSE_DIR"/docker-compose*.yml "$COMPOSE_DIR"/docker-compose*.yaml "$COMPOSE_DIR"/compose*.yml "$COMPOSE_DIR"/compose*.yaml; do
  if [ -f "$f" ]; then
    cp -a "$f" "$STAGE/compose/"
    gevonden_compose=1
  fi
done
[ "$gevonden_compose" -eq 1 ] || fout "Geen docker-compose bestand gevonden in $COMPOSE_DIR."

gevonden_env=0
for f in "$COMPOSE_DIR"/.env "$COMPOSE_DIR"/.env.*; do
  if [ -f "$f" ]; then
    cp -a "$f" "$STAGE/compose/"
    gevonden_env=1
  fi
done
[ "$gevonden_env" -eq 1 ] || fout "Geen .env bestand gevonden in $COMPOSE_DIR."

# 7. /etc/happyelectra
echo "4/5 $ETC_DIR kopiëren ..."
[ -d "$ETC_DIR" ] || fout "Map $ETC_DIR bestaat niet."
mkdir -p "$STAGE/etc/happyelectra"
cp -a "$ETC_DIR/." "$STAGE/etc/happyelectra/"

# 8. Map met antwoorden, foto's en he_*.json
echo "5/5 Map met antwoorden, foto's en he_*.json kopiëren ..."
if [ -z "$DATA_DIR" ] && [ -r "$ETC_DIR/wash-config.php" ]; then
  BACKUP_FILE_PAD=$(sed -n "s/.*\$BACKUP_FILE[[:space:]]*=[[:space:]]*['\"]\([^'\"]*\)['\"].*/\1/p" "$ETC_DIR/wash-config.php" | head -n 1 || true)
  if [ -n "$BACKUP_FILE_PAD" ]; then
    DATA_DIR=$(dirname "$BACKUP_FILE_PAD")
  fi
fi
if [ -n "$DATA_DIR" ] && [ -d "$DATA_DIR" ]; then
  cp -a "$DATA_DIR/." "$STAGE/data/"
elif [ -n "$DATA_DIR" ] && docker inspect -f '{{.State.Running}}' "$PHP_C" 2>/dev/null | grep -q true; then
  docker cp "$PHP_C:$DATA_DIR/." "$STAGE/data/"
else
  fout "Map met antwoorden, foto's en he_*.json niet gevonden. Stel eventueel DATA_DIR in."
fi

# 9. Manifest met controlegetallen (SHA-256)
TS=$(date -u +%Y%m%d-%H%M%S)
{
  echo "happyelectra-kopie"
  echo "tijd_utc=$TS"
  echo "compose_dir=$COMPOSE_DIR"
  echo "etc_dir=$ETC_DIR"
  echo "data_dir=$DATA_DIR"
  echo "--- sha256 ---"
  (cd "$STAGE" && find . -type f ! -name 'MANIFEST.txt' | sort | while IFS= read -r rel; do
    sha256sum "$rel"
  done)
} > "$STAGE/MANIFEST.txt"

# 10. Inpakken en versleutelen naar één bestand
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
DOEL="$BACKUP_DIR/happyelectra-kopie-$TS.tar.gz.enc"
DOEL_TMP="$DOEL.tmp"

echo "Inpakken en versleutelen ..."
tar -czf - -C "$STAGE" . | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass "file:$PASS_TMP" -out "$DOEL_TMP"
mv "$DOEL_TMP" "$DOEL"
chmod 600 "$DOEL"

# 11. Bewaar hooguit MAX_KOPIEEEN (standaard 3) kopieën op de server
TEL=0
for oud in $(ls -1t "$BACKUP_DIR"/happyelectra-kopie-*.tar.gz.enc 2>/dev/null || true); do
  TEL=$((TEL + 1))
  if [ "$TEL" -gt "$MAX_KOPIEEEN" ]; then
    rm -f "$oud"
  fi
done

GROOTTE=$(du -h "$DOEL" | awk '{print $1}')
echo "Klaar."
echo "- Versleutelde kopie: $DOEL ($GROOTTE)"
echo "- Bewaard op de server: hooguit $MAX_KOPIEEEN kopieën in $BACKUP_DIR"
echo "- Test het terugzetten met: sh /opt/happyelectra-web/server/test-herstel.sh \"$DOEL\""
