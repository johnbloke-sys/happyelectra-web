#!/usr/bin/env bash
# server/kopie.sh - Maakt een versleutelde reservekopie van de hele server.
# Gebruik: sudo bash /opt/happyelectra-web/server/kopie.sh
#
# Belangrijk:
# - John typt het wachtwoord zelf (minstens 12 tekens). Het komt nooit in code, logboek of opdrachtregel.
# - Alle losse, onversleutelde bestanden worden aan het eind altijd verwijderd.
# - Mist er een verplicht onderdeel? Dan stopt het script met een duidelijke melding.

set -euo pipefail
umask 077

BACKUP_DIR="${BACKUP_DIR:-/var/backups/happyelectra-kopie}"
MAX_COPIES="${MAX_COPIES:-3}"
SPACE_MARGIN_KB="${SPACE_MARGIN_KB:-51200}"
DOCKER_BIN="${DOCKER_BIN:-docker}"
DF_BIN="${DF_BIN:-df}"
OPENSSL_BIN="${OPENSSL_BIN:-openssl}"
TAR_BIN="${TAR_BIN:-tar}"
ETC_HE_DIR="${ETC_HE_DIR:-/etc/happyelectra}"
NGINX_HOST_DIR="${NGINX_HOST_DIR:-/etc/nginx}"
TRAEFIK_HOST_DIR="${TRAEFIK_HOST_DIR:-/etc/traefik}"
COMPOSE_SEARCH_DIRS="${COMPOSE_SEARCH_DIRS:-/opt /root /srv /home /etc}"
EXTRA_SCAN_DIRS="${EXTRA_SCAN_DIRS:-/var/www /srv /opt}"

DATUM="$(date +%Y-%m-%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/happyelectra-kopie-${DATUM}.tar.gz.enc"
TMP_OUT="${OUT_FILE}.tmp"
WORK_DIR=""
PASS_FD_FILE=""

zeg() {
  printf '%s\n' "$*"
}

fout() {
  printf 'FOUT: %s\n' "$*" >&2
  exit 1
}

opruimen() {
  local rc=$?
  if [ -n "${WORK_DIR}" ] && [ -d "${WORK_DIR}" ]; then
    rm -rf "${WORK_DIR}"
  fi
  if [ -n "${PASS_FD_FILE}" ] && [ -f "${PASS_FD_FILE}" ]; then
    rm -f "${PASS_FD_FILE}"
  fi
  if [ -f "${TMP_OUT}" ]; then
    rm -f "${TMP_OUT}"
  fi
  exit "$rc"
}

trap opruimen EXIT INT TERM

# 1. Controleer benodigde programma's
for prog in "${DOCKER_BIN}" "${OPENSSL_BIN}" "${TAR_BIN}" gzip "${DF_BIN}" sha256sum; do
  command -v "$prog" >/dev/null 2>&1 || fout "Programma niet gevonden: $prog. Installeer dit eerst."
done

# 2. Controleer dat de doelmap buiten de webmap ligt
case "${BACKUP_DIR}" in
  /var/www*|*/www/html*|*/public_html*)
    fout "De doelmap (${BACKUP_DIR}) mag nooit in de webmap staan."
    ;;
esac

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

vrije_kb_van() {
  local pad="$1"
  local kb
  kb="$("${DF_BIN}" -Pk "${pad}" | awk 'NR==2 {print $4}')"
  if ! [[ "${kb}" =~ ^[0-9]+$ ]]; then
    fout "Kon de vrije schijfruimte op ${pad} niet lezen."
  fi
  printf '%s\n' "${kb}"
}

controleer_ruimte_kb() {
  local pad="$1"
  local nodig_kb="$2"
  local label="$3"
  local vrij_kb
  vrij_kb="$(vrije_kb_van "${pad}")"
  if [ "${vrij_kb}" -lt "${nodig_kb}" ]; then
    local vrij_mb=$(( vrij_kb / 1024 ))
    local nodig_mb=$(( (nodig_kb + 1023) / 1024 ))
    fout "Te weinig vrije schijfruimte op ${label} (${pad}): ${vrij_mb} MB vrij, minstens ${nodig_mb} MB nodig."
  fi
}

# 3. Vraag het wachtwoord aan John (minstens 12 tekens, nooit via opdrachtregel of log)
if [ -n "${KOPIE_PASS_FD:-}" ]; then
  # Alleen voor geautomatiseerde tests via file descriptor
  IFS= read -r -u "${KOPIE_PASS_FD}" PASS1 || fout "Kon wachtwoord niet lezen."
  PASS2="${PASS1}"
else
  if [ ! -t 0 ]; then
    fout "Geen toetsenbord gevonden. Start dit script direct in de terminal zodat je zelf een wachtwoord kunt typen."
  fi
  printf 'Kies een sterk wachtwoord voor deze kopie (minstens 12 tekens): ' >&2
  IFS= read -r -s PASS1
  printf '\n' >&2
  printf 'Typ het wachtwoord nog een keer: ' >&2
  IFS= read -r -s PASS2
  printf '\n' >&2
fi

if [ -z "${PASS1}" ]; then
  fout "Het wachtwoord mag niet leeg zijn."
fi
if [ "${#PASS1}" -lt 12 ]; then
  fout "Het wachtwoord moet minstens 12 tekens lang zijn."
fi
if [ "${PASS1}" != "${PASS2}" ]; then
  fout "De twee wachtwoorden zijn niet gelijk. Probeer opnieuw."
fi

WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/he-kopie-XXXXXX")"
chmod 700 "${WORK_DIR}"
STAGE="${WORK_DIR}/kopie"
mkdir -p "${STAGE}"

# Bewaar wachtwoord heel kort in een 0600-bestand in WORK_DIR (wordt altijd opgeruimd)
PASS_FD_FILE="${WORK_DIR}/.pass"
umask 077
printf '%s' "${PASS1}" > "${PASS_FD_FILE}"
chmod 600 "${PASS_FD_FILE}"
unset PASS1 PASS2

# Hulpfuncties om containers en mappen op te zoeken
vind_container() {
  local patroon="$1"
  "${DOCKER_BIN}" ps --format '{{.Names}}\t{{.Image}}' \
    | awk -F '\t' -v p="$patroon" 'BEGIN{IGNORECASE=1} $1 ~ p || $2 ~ p {print $1; exit}'
}

vind_bestand_in_mappen() {
  local bestandsnaam="$1"
  local d
  for d in ${COMPOSE_SEARCH_DIRS}; do
    [ -d "$d" ] || continue
    find "$d" -maxdepth 4 -type f -name "$bestandsnaam" 2>/dev/null | head -n 1
  done | head -n 1
}

lees_backup_file_pad() {
  local cfg="$1"
  [ -r "$cfg" ] || return 0
  sed -n "s/.*\$BACKUP_FILE[[:space:]]*=[[:space:]]*['\"]\([^'\"]*\)['\"].*/\1/p" "$cfg" | head -n 1 || true
}

ontbreekt=()
gekopieerde_containers=()

# Schat vooraf de ruimte voor tijdelijke map (WORK_DIR) op basis van bekende lokale mappen
EST_LOCAL_KB=0
BACKUP_FILE_PAD="$(lees_backup_file_pad "${ETC_HE_DIR}/wash-config.php")"
DATA_DIR="${DATA_DIR:-}"
if [ -z "${DATA_DIR}" ] && [ -n "${BACKUP_FILE_PAD}" ]; then
  DATA_DIR="$(dirname "${BACKUP_FILE_PAD}")"
fi
for d in "${ETC_HE_DIR}" "${NGINX_HOST_DIR}" "${TRAEFIK_HOST_DIR}" "${DATA_DIR}"; do
  if [ -n "$d" ] && [ -d "$d" ]; then
    d_kb="$(du -sk "$d" 2>/dev/null | awk '{print $1}' || echo 0)"
    EST_LOCAL_KB=$(( EST_LOCAL_KB + d_kb ))
  fi
done
controleer_ruimte_kb "${WORK_DIR}" "$(( EST_LOCAL_KB + SPACE_MARGIN_KB ))" "de tijdelijke map"

# --- Onderdeel 1: Database (pg_dumpall zonder -t) ---
zeg "1/7 Database zoeken en exporteren..."
PG_CONTAINER="$(vind_container 'postgres|pg')"
if [ -z "${PG_CONTAINER}" ]; then
  ontbreekt+=("Database-container (Postgres)")
else
  gekopieerde_containers+=("${PG_CONTAINER}")
  PG_USER="$("${DOCKER_BIN}" inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${PG_CONTAINER}" \
    | awk -F= '$1=="POSTGRES_USER"{print $2; exit}')"
  PG_USER="${PG_USER:-postgres}"
  mkdir -p "${STAGE}/database"
  if ! "${DOCKER_BIN}" exec -i "${PG_CONTAINER}" pg_dumpall -U "${PG_USER}" > "${STAGE}/database/pg_dumpall.sql"; then
    ontbreekt+=("Database-export met pg_dumpall uit ${PG_CONTAINER}")
  elif [ ! -s "${STAGE}/database/pg_dumpall.sql" ]; then
    ontbreekt+=("Database-export is leeg (${PG_CONTAINER})")
  fi
fi

# --- Onderdeel 2: n8n gegevens + encryptiesleutel + veilige sqlite-kopie ---
zeg "2/7 n8n gegevens en encryptiesleutel zoeken..."
N8N_CONTAINER="$(vind_container 'n8n')"
N8N_DB_TYPE="onbekend"
if [ -z "${N8N_CONTAINER}" ]; then
  ontbreekt+=("n8n-container")
else
  gekopieerde_containers+=("${N8N_CONTAINER}")
  mkdir -p "${STAGE}/n8n/data"
  N8N_ENV="$("${DOCKER_BIN}" inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${N8N_CONTAINER}" 2>/dev/null || true)"
  N8N_KEY="$(printf '%s\n' "${N8N_ENV}" | awk -F= '$1=="N8N_ENCRYPTION_KEY"{sub(/^[^=]*=/,""); print; exit}')"
  N8N_DB_TYPE="$(printf '%s\n' "${N8N_ENV}" | awk -F= '$1=="DB_TYPE"{sub(/^[^=]*=/,""); print; exit}')"
  N8N_DB_TYPE="${N8N_DB_TYPE:-sqlite}"

  if "${DOCKER_BIN}" cp "${N8N_CONTAINER}:/home/node/.n8n/." "${STAGE}/n8n/data/" 2>/dev/null; then
    :
  else
    ontbreekt+=("n8n-map /home/node/.n8n uit ${N8N_CONTAINER}")
  fi

  # Verwijder los gekopieerde sqlite-bestanden als n8n draait
  if [ "${N8N_DB_TYPE}" = "postgresdb" ] || [ "${N8N_DB_TYPE}" = "postgres" ]; then
    zeg "    n8n gebruikt Postgres (al veilig geëxporteerd bij stap 1)."
    rm -f "${STAGE}/n8n/data/database.sqlite" "${STAGE}/n8n/data/database.sqlite-wal" "${STAGE}/n8n/data/database.sqlite-shm"
  else
    # n8n gebruikt sqlite: kopieer nooit een draaiend sqlite-bestand los
    if [ -f "${STAGE}/n8n/data/database.sqlite" ]; then
      rm -f "${STAGE}/n8n/data/database.sqlite" "${STAGE}/n8n/data/database.sqlite-wal" "${STAGE}/n8n/data/database.sqlite-shm"
      SQLITE_SRC="$(printf '%s\n' "${N8N_ENV}" | awk -F= '$1=="DB_SQLITE_DATABASE"{sub(/^[^=]*=/,""); print; exit}')"
      SQLITE_SRC="${SQLITE_SRC:-/home/node/.n8n/database.sqlite}"
      SQLITE_TMP="/tmp/he-n8n-safe-backup.sqlite"
      zeg "    n8n gebruikt sqlite: veilige online kopie maken van ${SQLITE_SRC}..."
      if "${DOCKER_BIN}" exec "${N8N_CONTAINER}" sh -c "rm -f '${SQLITE_TMP}' && sqlite3 '${SQLITE_SRC}' \".backup '${SQLITE_TMP}'\"" 2>/dev/null; then
        if ! "${DOCKER_BIN}" cp "${N8N_CONTAINER}:${SQLITE_TMP}" "${STAGE}/n8n/data/database.sqlite" 2>/dev/null; then
          ontbreekt+=("veilige n8n sqlite-kopie ophalen uit ${N8N_CONTAINER}")
        fi
        "${DOCKER_BIN}" exec "${N8N_CONTAINER}" rm -f "${SQLITE_TMP}" 2>/dev/null || true
      else
        ontbreekt+=("veilige n8n sqlite-kopie (sqlite3 ontbreekt of mislukte in ${N8N_CONTAINER}; los kopiëren is onveilig)")
      fi
    fi
  fi

  # Als N8N_ENCRYPTION_KEY niet in env stond, kijk in config-bestand van n8n
  if [ -z "${N8N_KEY}" ] && [ -f "${STAGE}/n8n/data/config" ]; then
    N8N_KEY="$(grep -o '"encryptionKey"[[:space:]]*:[[:space:]]*"[^"]*"' "${STAGE}/n8n/data/config" | head -n 1 || true)"
  fi
  if [ -z "${N8N_KEY}" ]; then
    ontbreekt+=("n8n encryptiesleutel (N8N_ENCRYPTION_KEY of .n8n/config)")
  else
    printf 'N8N_ENCRYPTION_KEY=%s\n' "${N8N_KEY}" > "${STAGE}/n8n/encryption_key.env"
    chmod 600 "${STAGE}/n8n/encryption_key.env"
  fi
fi

# --- Onderdeel 3: docker-compose bestanden en bijbehorende .env ---
zeg "3/7 docker-compose bestanden en .env zoeken..."
mkdir -p "${STAGE}/compose"
COMPOSE_FILE=""
ENV_GEVONDEN="nee"

if [ -n "${N8N_CONTAINER}" ]; then
  COMPOSE_DIR="$("${DOCKER_BIN}" inspect --format '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "${N8N_CONTAINER}" 2>/dev/null || true)"
  if [ -n "${COMPOSE_DIR}" ] && [ -f "${COMPOSE_DIR}/docker-compose.yml" ]; then
    COMPOSE_FILE="${COMPOSE_DIR}/docker-compose.yml"
  elif [ -n "${COMPOSE_DIR}" ] && [ -f "${COMPOSE_DIR}/compose.yml" ]; then
    COMPOSE_FILE="${COMPOSE_DIR}/compose.yml"
  fi
fi
if [ -z "${COMPOSE_FILE}" ]; then
  COMPOSE_FILE="$(vind_bestand_in_mappen 'docker-compose.yml')"
fi
if [ -z "${COMPOSE_FILE}" ]; then
  COMPOSE_FILE="$(vind_bestand_in_mappen 'compose.yml')"
fi

if [ -z "${COMPOSE_FILE}" ] || [ ! -f "${COMPOSE_FILE}" ]; then
  ontbreekt+=("docker-compose.yml")
else
  cp -a "${COMPOSE_FILE}" "${STAGE}/compose/docker-compose.yml"
  COMPOSE_PARENT="$(dirname "${COMPOSE_FILE}")"
  # Pak NOOIT zomaar een .env uit een andere map
  if [ -f "${COMPOSE_PARENT}/.env" ]; then
    cp -a "${COMPOSE_PARENT}/.env" "${STAGE}/compose/.env"
    ENV_GEVONDEN="ja"
  else
    zeg "    Let op: geen .env gevonden naast ${COMPOSE_FILE} (geen fout; instellingen staan mogelijk in docker-compose.yml zelf)."
  fi
fi

# Kopieer ook andere compose-bestanden van alle draaiende containers
EXTRA_COMPOSE_NR=0
GEZIEN_COMPOSE_DIRS="|${COMPOSE_PARENT:-}|"
while IFS= read -r cname; do
  [ -n "${cname}" ] || continue
  cdir="$("${DOCKER_BIN}" inspect --format '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "${cname}" 2>/dev/null || true)"
  [ -n "${cdir}" ] || continue
  case "${GEZIEN_COMPOSE_DIRS}" in
    *"|${cdir}|"*) continue ;;
  esac
  GEZIEN_COMPOSE_DIRS="${GEZIEN_COMPOSE_DIRS}${cdir}|"
  cfile=""
  if [ -f "${cdir}/docker-compose.yml" ]; then
    cfile="${cdir}/docker-compose.yml"
  elif [ -f "${cdir}/compose.yml" ]; then
    cfile="${cdir}/compose.yml"
  fi
  if [ -n "${cfile}" ]; then
    EXTRA_COMPOSE_NR=$(( EXTRA_COMPOSE_NR + 1 ))
    sub="${STAGE}/compose/extra-${EXTRA_COMPOSE_NR}"
    mkdir -p "${sub}"
    cp -a "${cfile}" "${sub}/$(basename "${cfile}")"
    if [ -f "${cdir}/.env" ]; then
      cp -a "${cdir}/.env" "${sub}/.env"
    fi
    printf '%s\n' "${cdir}" > "${sub}/oorspronkelijke-map.txt"
  fi
done < <("${DOCKER_BIN}" ps --format '{{.Names}}' 2>/dev/null || true)

# --- Onderdeel 4: /etc/happyelectra ---
zeg "4/7 /etc/happyelectra kopiëren..."
if [ -d "${ETC_HE_DIR}" ]; then
  mkdir -p "${STAGE}/etc_happyelectra"
  cp -a "${ETC_HE_DIR}/." "${STAGE}/etc_happyelectra/"
else
  ontbreekt+=("${ETC_HE_DIR}")
fi

# --- Onderdeel 5: nginx instellingen ---
zeg "5/7 nginx instellingen zoeken..."
NGINX_CONTAINER="$(vind_container 'nginx|happyelectra-web')"
mkdir -p "${STAGE}/nginx"
NGINX_GEVONDEN=0
if [ -n "${NGINX_CONTAINER}" ]; then
  gekopieerde_containers+=("${NGINX_CONTAINER}")
  if "${DOCKER_BIN}" cp "${NGINX_CONTAINER}:/etc/nginx/." "${STAGE}/nginx/container/" 2>/dev/null; then
    NGINX_GEVONDEN=1
  fi
fi
if [ -d "${NGINX_HOST_DIR}" ]; then
  mkdir -p "${STAGE}/nginx/host"
  cp -a "${NGINX_HOST_DIR}/." "${STAGE}/nginx/host/"
  NGINX_GEVONDEN=1
fi
if [ "${NGINX_GEVONDEN}" -eq 0 ]; then
  ontbreekt+=("nginx instellingen (container of ${NGINX_HOST_DIR})")
fi

# --- Onderdeel 6: traefik instellingen ---
zeg "6/7 traefik instellingen zoeken..."
TRAEFIK_CONTAINER="$(vind_container 'traefik')"
mkdir -p "${STAGE}/traefik"
TRAEFIK_GEVONDEN=0
if [ -n "${TRAEFIK_CONTAINER}" ]; then
  gekopieerde_containers+=("${TRAEFIK_CONTAINER}")
  if "${DOCKER_BIN}" cp "${TRAEFIK_CONTAINER}:/etc/traefik/." "${STAGE}/traefik/container/" 2>/dev/null; then
    TRAEFIK_GEVONDEN=1
  fi
  if "${DOCKER_BIN}" cp "${TRAEFIK_CONTAINER}:/letsencrypt/." "${STAGE}/traefik/letsencrypt/" 2>/dev/null; then
    TRAEFIK_GEVONDEN=1
  fi
fi
if [ -d "${TRAEFIK_HOST_DIR}" ]; then
  mkdir -p "${STAGE}/traefik/host"
  cp -a "${TRAEFIK_HOST_DIR}/." "${STAGE}/traefik/host/"
  TRAEFIK_GEVONDEN=1
fi
if [ "${TRAEFIK_GEVONDEN}" -eq 0 ]; then
  ontbreekt+=("traefik instellingen (container of ${TRAEFIK_HOST_DIR})")
fi

# --- Onderdeel 7: echte gegevens buiten de webmap (uit $BACKUP_FILE in wash-config.php) ---
zeg "7/7 antwoorden, foto's en he_*.json zoeken (buiten de webmap)..."
BACKUP_FILE_NAME=""
if [ -n "${BACKUP_FILE_PAD}" ]; then
  BACKUP_FILE_NAME="$(basename "${BACKUP_FILE_PAD}")"
fi

PHP_CONTAINER="$(vind_container 'php|fpm')"
DATA_BRON="onbekend"
mkdir -p "${STAGE}/data"

if [ -z "${DATA_DIR}" ]; then
  ontbreekt+=("gegevensmap uit \$BACKUP_FILE in ${ETC_HE_DIR}/wash-config.php")
elif [ -d "${DATA_DIR}" ]; then
  cp -a "${DATA_DIR}/." "${STAGE}/data/"
  DATA_BRON="host:${DATA_DIR}"
elif [ -n "${PHP_CONTAINER}" ]; then
  gekopieerde_containers+=("${PHP_CONTAINER}")
  if "${DOCKER_BIN}" cp "${PHP_CONTAINER}:${DATA_DIR}/." "${STAGE}/data/" 2>/dev/null; then
    DATA_BRON="container:${PHP_CONTAINER}:${DATA_DIR}"
  else
    ontbreekt+=("gegevensmap ${DATA_DIR} niet gevonden op host of in PHP-container (${PHP_CONTAINER})")
  fi
else
  ontbreekt+=("gegevensmap ${DATA_DIR} bestaat niet op de host en er is geen draaiende PHP-container gevonden")
fi

# Controleer inhoud van onderdeel 7 (niet alleen of de map gevuld is)
if [ -z "${BACKUP_FILE_NAME}" ]; then
  ontbreekt+=("\$BACKUP_FILE niet gevonden in ${ETC_HE_DIR}/wash-config.php")
elif [ ! -s "${STAGE}/data/${BACKUP_FILE_NAME}" ]; then
  ontbreekt+=("antwoordbestand ${BACKUP_FILE_NAME} (uit \$BACKUP_FILE) ontbreekt of is leeg in ${DATA_DIR}")
fi

HE_JSON_GEVONDEN="$(find "${STAGE}/data" -maxdepth 2 -type f -name 'he_*.json' -size +0c 2>/dev/null | head -n 1 || true)"
if [ -z "${HE_JSON_GEVONDEN}" ]; then
  ontbreekt+=("minstens één niet-leeg he_*.json bestand in ${DATA_DIR}")
fi

# Controleer of er onderdelen ontbreken: NOOIT stil verdergaan
if [ "${#ontbreekt[@]}" -gt 0 ]; then
  printf 'FOUT: Kopie gestopt. Deze onderdelen ontbreken of konden niet worden gelezen:\n' >&2
  for item in "${ontbreekt[@]}"; do
    printf '  - %s\n' "$item" >&2
  done
  exit 1
fi

# Maak overzicht met controlesommen
{
  printf 'datum=%s\n' "${DATUM}"
  printf 'pg_container=%s\n' "${PG_CONTAINER}"
  printf 'n8n_container=%s\n' "${N8N_CONTAINER}"
  printf 'n8n_db_type=%s\n' "${N8N_DB_TYPE}"
  printf 'nginx_container=%s\n' "${NGINX_CONTAINER:-host}"
  printf 'traefik_container=%s\n' "${TRAEFIK_CONTAINER:-host}"
  printf 'php_container=%s\n' "${PHP_CONTAINER:-geen}"
  printf 'data_bron=%s\n' "${DATA_BRON}"
  printf 'backup_file_name=%s\n' "${BACKUP_FILE_NAME}"
  printf 'env_gevonden=%s\n' "${ENV_GEVONDEN}"
} > "${STAGE}/manifest.txt"

( cd "${STAGE}" && find . -type f ! -name 'sha256sums.txt' -print0 | sort -z | xargs -0 sha256sum > sha256sums.txt )

# Tel de werkelijke grootte van alle verzamelde onderdelen op en controleer schijfruimte
STAGE_KB="$(du -sk "${STAGE}" | awk '{print $1}')"
NODIG_DOEL_KB=$(( STAGE_KB + SPACE_MARGIN_KB ))
controleer_ruimte_kb "${BACKUP_DIR}" "${NODIG_DOEL_KB}" "de doelmap"

# Inpakken en direct versleutelen (geen los .tar.gz op schijf)
zeg "Inpakken en versleutelen (bron: $(( (STAGE_KB + 1023) / 1024 )) MB)..."
"${TAR_BIN}" -czf - -C "${WORK_DIR}" kopie \
  | "${OPENSSL_BIN}" enc -aes-256-cbc -pbkdf2 -iter 600000 -salt -pass "file:${PASS_FD_FILE}" -out "${TMP_OUT}"

[ -s "${TMP_OUT}" ] || fout "Versleuteld bestand is leeg na inpakken."

chmod 600 "${TMP_OUT}"
mv "${TMP_OUT}" "${OUT_FILE}"
chmod 600 "${OUT_FILE}"

# Houd hooguit MAX_COPIES kopieën op de server
AANTAL=0
while IFS= read -r oud; do
  [ -n "${oud}" ] || continue
  AANTAL=$(( AANTAL + 1 ))
  if [ "${AANTAL}" -gt "${MAX_COPIES}" ]; then
    rm -f "${oud}"
  fi
done < <(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc 2>/dev/null || true)

GROOTTE="$(du -h "${OUT_FILE}" | awk '{print $1}')"
zeg ""
zeg "Klaar! Versleutelde kopie staat op:"
zeg "  ${OUT_FILE} (${GROOTTE}, rechten 0600)"
zeg "Controleer de kopie nu met: sudo bash /opt/happyelectra-web/server/kopie-test.sh ${OUT_FILE}"

# --- Overzicht: wat staat er nog meer op de server maar NIET in deze kopie? ---
zeg ""
zeg "Niet in deze kopie (alleen namen en grootte, geen inhoud):"

# 1. Overige draaiende containers
OVERIGE_CONTAINERS=0
while IFS=$'\t' read -r cname cimg; do
  [ -n "${cname}" ] || continue
  in_kopie=0
  for gc in "${gekopieerde_containers[@]}"; do
    if [ "${gc}" = "${cname}" ]; then
      in_kopie=1
      break
    fi
  done
  if [ "${in_kopie}" -eq 0 ]; then
    zeg "  - Container: ${cname} (${cimg})"
    OVERIGE_CONTAINERS=1
  fi
done < <("${DOCKER_BIN}" ps --format '{{.Names}}\t{{.Image}}' 2>/dev/null || true)
[ "${OVERIGE_CONTAINERS}" -eq 1 ] || zeg "  - Containers: geen andere draaiende containers"

# 2. Docker volumes
OVERIGE_VOLUMES=0
while IFS= read -r vname; do
  [ -n "${vname}" ] || continue
  zeg "  - Docker-volume: ${vname}"
  OVERIGE_VOLUMES=1
done < <("${DOCKER_BIN}" volume ls --format '{{.Name}}' 2>/dev/null || true)
[ "${OVERIGE_VOLUMES}" -eq 1 ] || zeg "  - Docker-volumes: geen losse volumes gevonden"

# 3. Grote mappen buiten de kopie (zoals plaatjes van img.happyelectra.africa)
OVERIGE_MAPPEN=0
for base in ${EXTRA_SCAN_DIRS}; do
  [ -d "${base}" ] || continue
  for sub in "${base}"/*; do
    [ -d "${sub}" ] || continue
    if [ "${sub}" = "${DATA_DIR}" ] || [ "${sub}" = "${BACKUP_DIR}" ]; then
      continue
    fi
    sz="$(du -sh "${sub}" 2>/dev/null | awk '{print $1}' || true)"
    [ -n "${sz}" ] || continue
    zeg "  - Map: ${sub} (${sz})"
    OVERIGE_MAPPEN=1
  done
done
[ "${OVERIGE_MAPPEN}" -eq 1 ] || zeg "  - Mappen: geen extra mappen gevonden in ${EXTRA_SCAN_DIRS}"
