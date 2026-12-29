#!/usr/bin/env bash
# server/kopie.sh - Maakt een versleutelde reservekopie van de hele server.
# Gebruik: sudo bash /opt/happyelectra-web/server/kopie.sh
#
# Belangrijk:
# - John typt het wachtwoord zelf. Het komt nooit in code, logboek of opdrachtregel.
# - Alle losse, onversleutelde bestanden worden aan het eind altijd verwijderd.
# - Mist er een verplicht onderdeel? Dan stopt het script met een duidelijke melding.

set -euo pipefail
umask 077

BACKUP_DIR="${BACKUP_DIR:-/var/backups/happyelectra-kopie}"
MAX_COPIES="${MAX_COPIES:-3}"
MIN_FREE_MB="${MIN_FREE_MB:-500}"
DOCKER_BIN="${DOCKER_BIN:-docker}"
DF_BIN="${DF_BIN:-df}"
OPENSSL_BIN="${OPENSSL_BIN:-openssl}"
ETC_HE_DIR="${ETC_HE_DIR:-/etc/happyelectra}"
NGINX_HOST_DIR="${NGINX_HOST_DIR:-/etc/nginx}"
TRAEFIK_HOST_DIR="${TRAEFIK_HOST_DIR:-/etc/traefik}"
COMPOSE_SEARCH_DIRS="${COMPOSE_SEARCH_DIRS:-/opt /root /srv /home /etc}"
WEB_SEARCH_DIRS="${WEB_SEARCH_DIRS:-/var/www/html /var/www /srv/www /opt/happyelectra-web}"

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
for prog in "${DOCKER_BIN}" "${OPENSSL_BIN}" tar gzip "${DF_BIN}" sha256sum; do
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

# 3. Controleer schijfruimte vooraf (in MB)
VRIJ_KB="$("${DF_BIN}" -Pk "${BACKUP_DIR}" | awk 'NR==2 {print $4}')"
if ! [[ "${VRIJ_KB}" =~ ^[0-9]+$ ]]; then
  fout "Kon de vrije schijfruimte op ${BACKUP_DIR} niet lezen."
fi
VRIJ_MB=$(( VRIJ_KB / 1024 ))
if [ "${VRIJ_MB}" -lt "${MIN_FREE_MB}" ]; then
  fout "Te weinig vrije schijfruimte op ${BACKUP_DIR}: ${VRIJ_MB} MB vrij, minstens ${MIN_FREE_MB} MB nodig."
fi

# 4. Vraag het wachtwoord aan John (nooit via opdrachtregel of log)
if [ -n "${KOPIE_PASS_FD:-}" ]; then
  # Alleen voor geautomatiseerde tests via file descriptor
  IFS= read -r -u "${KOPIE_PASS_FD}" PASS1 || fout "Kon wachtwoord niet lezen."
  PASS2="${PASS1}"
else
  if [ ! -t 0 ]; then
    fout "Geen toetsenbord gevonden. Start dit script direct in de terminal zodat je zelf een wachtwoord kunt typen."
  fi
  printf 'Kies een sterk wachtwoord voor deze kopie: ' >&2
  IFS= read -r -s PASS1
  printf '\n' >&2
  printf 'Typ het wachtwoord nog een keer: ' >&2
  IFS= read -r -s PASS2
  printf '\n' >&2
fi

if [ -z "${PASS1}" ]; then
  fout "Het wachtwoord mag niet leeg zijn."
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

ontbreekt=()

# --- Onderdeel 1: Database (pg_dumpall zonder -t) ---
zeg "1/7 Database zoeken en exporteren..."
PG_CONTAINER="$(vind_container 'postgres|pg')"
if [ -z "${PG_CONTAINER}" ]; then
  ontbreekt+=("Database-container (Postgres)")
else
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

# --- Onderdeel 2: n8n gegevens + encryptiesleutel ---
zeg "2/7 n8n gegevens en encryptiesleutel zoeken..."
N8N_CONTAINER="$(vind_container 'n8n')"
if [ -z "${N8N_CONTAINER}" ]; then
  ontbreekt+=("n8n-container")
else
  mkdir -p "${STAGE}/n8n"
  N8N_KEY="$("${DOCKER_BIN}" inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${N8N_CONTAINER}" \
    | awk -F= '$1=="N8N_ENCRYPTION_KEY"{sub(/^[^=]*=/,""); print; exit}')"
  # Probeer ook /home/node/.n8n uit de container te kopiëren
  if "${DOCKER_BIN}" cp "${N8N_CONTAINER}:/home/node/.n8n/." "${STAGE}/n8n/data/" 2>/dev/null; then
    :
  else
    ontbreekt+=("n8n-map /home/node/.n8n uit ${N8N_CONTAINER}")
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

# --- Onderdeel 3: docker-compose.yml en .env ---
zeg "3/7 docker-compose.yml en .env zoeken..."
COMPOSE_FILE=""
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

mkdir -p "${STAGE}/compose"
if [ -z "${COMPOSE_FILE}" ] || [ ! -f "${COMPOSE_FILE}" ]; then
  ontbreekt+=("docker-compose.yml")
else
  cp -a "${COMPOSE_FILE}" "${STAGE}/compose/docker-compose.yml"
  COMPOSE_PARENT="$(dirname "${COMPOSE_FILE}")"
  if [ -f "${COMPOSE_PARENT}/.env" ]; then
    cp -a "${COMPOSE_PARENT}/.env" "${STAGE}/compose/.env"
  else
    ENV_FILE="$(vind_bestand_in_mappen '.env')"
    if [ -n "${ENV_FILE}" ] && [ -f "${ENV_FILE}" ]; then
      cp -a "${ENV_FILE}" "${STAGE}/compose/.env"
    else
      ontbreekt+=(".env bestand")
    fi
  fi
fi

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

# --- Onderdeel 7: antwoorden, foto's en he_*.json ---
zeg "7/7 antwoorden, foto's en he_*.json zoeken..."
DATA_DIR="${WEB_DATA_DIR:-}"
if [ -z "${DATA_DIR}" ]; then
  for d in ${WEB_SEARCH_DIRS}; do
    if [ -d "$d/wash" ] || ls "$d"/he_*.json >/dev/null 2>&1; then
      DATA_DIR="$d"
      break
    fi
  done
fi
if [ -z "${DATA_DIR}" ] || [ ! -d "${DATA_DIR}" ]; then
  ontbreekt+=("map met antwoorden, foto's en he_*.json")
else
  mkdir -p "${STAGE}/webdata"
  [ -d "${DATA_DIR}/wash" ] && cp -a "${DATA_DIR}/wash" "${STAGE}/webdata/"
  [ -d "${DATA_DIR}/img" ] && cp -a "${DATA_DIR}/img" "${STAGE}/webdata/"
  [ -d "${DATA_DIR}/fotos" ] && cp -a "${DATA_DIR}/fotos" "${STAGE}/webdata/"
  [ -d "${DATA_DIR}/antwoorden" ] && cp -a "${DATA_DIR}/antwoorden" "${STAGE}/webdata/"
  # Kopieer alle he_*.json bestanden in de map (en 1 niveau diep)
  find "${DATA_DIR}" -maxdepth 2 -type f -name 'he_*.json' -exec cp -a {} "${STAGE}/webdata/" \; 2>/dev/null || true
  if [ -z "$(ls -A "${STAGE}/webdata")" ]; then
    ontbreekt+=("inhoud van map met antwoorden, foto's en he_*.json (${DATA_DIR})")
  fi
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
  printf 'nginx_container=%s\n' "${NGINX_CONTAINER:-host}"
  printf 'traefik_container=%s\n' "${TRAEFIK_CONTAINER:-host}"
  printf 'webdata_dir=%s\n' "${DATA_DIR}"
} > "${STAGE}/manifest.txt"

( cd "${STAGE}" && find . -type f ! -name 'sha256sums.txt' -print0 | sort -z | xargs -0 sha256sum > sha256sums.txt )

# Inpakken en direct versleutelen (geen los .tar.gz op schijf)
zeg "Inpakken en versleutelen..."
tar -czf - -C "${WORK_DIR}" kopie \
  | "${OPENSSL_BIN}" enc -aes-256-cbc -pbkdf2 -iter 600000 -salt -pass "file:${PASS_FD_FILE}" -out "${TMP_OUT}"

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
zeg "Klaar! Versleutelde kopie staat op:"
zeg "  ${OUT_FILE} (${GROOTTE}, rechten 0600)"
zeg "Controleer de kopie nu met: sudo bash /opt/happyelectra-web/server/kopie-test.sh ${OUT_FILE}"
