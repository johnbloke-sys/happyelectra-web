#!/usr/bin/env bash
# server/kopie-test.sh - Controleert een versleutelde kopie in een tijdelijke map.
# Verandert niets aan de echte server.
# Gebruik: sudo bash /opt/happyelectra-web/server/kopie-test.sh [pad-naar-kopie.tar.gz.enc]

set -euo pipefail
umask 077

BACKUP_DIR="${BACKUP_DIR:-/var/backups/happyelectra-kopie}"
OPENSSL_BIN="${OPENSSL_BIN:-openssl}"
WORK_DIR=""
PASS_FD_FILE=""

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
  exit "$rc"
}

trap opruimen EXIT INT TERM

KOPIE_FILE="${1:-}"
if [ -z "${KOPIE_FILE}" ]; then
  KOPIE_FILE="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc 2>/dev/null | head -n 1 || true)"
fi
if [ -z "${KOPIE_FILE}" ] || [ ! -f "${KOPIE_FILE}" ]; then
  fout "Geen kopiebestand gevonden. Geef het pad mee als argument."
fi

# Vraag het wachtwoord
if [ -n "${KOPIE_PASS_FD:-}" ]; then
  IFS= read -r -u "${KOPIE_PASS_FD}" PASS || fout "Kon wachtwoord niet lezen."
else
  if [ ! -t 0 ]; then
    fout "Geen toetsenbord gevonden. Start dit script direct in de terminal."
  fi
  printf 'Typ het wachtwoord van de kopie: ' >&2
  IFS= read -r -s PASS
  printf '\n' >&2
fi

if [ -z "${PASS}" ]; then
  fout "Het wachtwoord mag niet leeg zijn."
fi

WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/he-kopie-test-XXXXXX")"
chmod 700 "${WORK_DIR}"
PASS_FD_FILE="${WORK_DIR}/.pass"
printf '%s' "${PASS}" > "${PASS_FD_FILE}"
chmod 600 "${PASS_FD_FILE}"
unset PASS

printf 'Kopie openen in tijdelijke map...\n'
if ! "${OPENSSL_BIN}" enc -d -aes-256-cbc -pbkdf2 -iter 600000 -pass "file:${PASS_FD_FILE}" -in "${KOPIE_FILE}" 2>/dev/null \
  | tar -xzf - -C "${WORK_DIR}" 2>/dev/null; then
  fout "Kon de kopie niet openen. Waarschijnlijk is het wachtwoord fout of het bestand beschadigd."
fi

STAGE="${WORK_DIR}/kopie"
[ -d "${STAGE}" ] || fout "Map 'kopie' ontbreekt in het archief."

# Controleer alle onderdelen
fouten=0
check_file() {
  local pad="$1"
  local naam="$2"
  if [ -s "${STAGE}/${pad}" ]; then
    printf '  [OK] %s\n' "${naam}"
  else
    printf '  [MIST] %s (%s)\n' "${naam}" "${pad}" >&2
    fouten=$(( fouten + 1 ))
  fi
}

check_dir_nonempty() {
  local pad="$1"
  local naam="$2"
  if [ -d "${STAGE}/${pad}" ] && [ -n "$(find "${STAGE}/${pad}" -type f 2>/dev/null | head -n 1)" ]; then
    printf '  [OK] %s\n' "${naam}"
  else
    printf '  [MIST] %s (%s)\n' "${naam}" "${pad}" >&2
    fouten=$(( fouten + 1 ))
  fi
}

printf 'Onderdelen controleren:\n'
check_file "database/pg_dumpall.sql" "Database-export (pg_dumpall)"
check_dir_nonempty "n8n/data" "n8n gegevens"
check_file "n8n/encryption_key.env" "n8n encryptiesleutel"
check_file "compose/docker-compose.yml" "docker-compose.yml"
if [ -s "${STAGE}/compose/.env" ]; then
  printf '  [OK] .env\n'
else
  printf '  [INFO] Geen .env naast docker-compose.yml (instellingen staan mogelijk in docker-compose.yml)\n'
fi
check_dir_nonempty "etc_happyelectra" "/etc/happyelectra"
check_dir_nonempty "nginx" "nginx instellingen"
check_dir_nonempty "traefik" "traefik instellingen"

# Controleer gegevens op inhoud: bestand uit $BACKUP_FILE én minstens één he_*.json
BACKUP_FILE_NAME=""
if [ -r "${STAGE}/etc_happyelectra/wash-config.php" ]; then
  BACKUP_FILE_PAD="$(sed -n "s/.*\$BACKUP_FILE[[:space:]]*=[[:space:]]*['\"]\([^'\"]*\)['\"].*/\1/p" "${STAGE}/etc_happyelectra/wash-config.php" | head -n 1 || true)"
  if [ -n "${BACKUP_FILE_PAD}" ]; then
    BACKUP_FILE_NAME="$(basename "${BACKUP_FILE_PAD}")"
  fi
fi
if [ -z "${BACKUP_FILE_NAME}" ]; then
  printf '  [MIST] $BACKUP_FILE niet gevonden in etc_happyelectra/wash-config.php\n' >&2
  fouten=$(( fouten + 1 ))
else
  check_file "data/${BACKUP_FILE_NAME}" "Antwoordbestand uit \$BACKUP_FILE (${BACKUP_FILE_NAME})"
fi

HE_JSON_GEVONDEN="$(find "${STAGE}/data" -maxdepth 2 -type f -name 'he_*.json' -size +0c 2>/dev/null | head -n 1 || true)"
if [ -n "${HE_JSON_GEVONDEN}" ]; then
  printf '  [OK] Minstens één he_*.json bestand gevonden\n'
else
  printf '  [MIST] Geen niet-leeg he_*.json bestand in data/\n' >&2
  fouten=$(( fouten + 1 ))
fi

check_file "manifest.txt" "manifest.txt"
check_file "sha256sums.txt" "sha256sums.txt"

if [ -f "${STAGE}/sha256sums.txt" ]; then
  if ( cd "${STAGE}" && sha256sum -c sha256sums.txt >/dev/null 2>&1 ); then
    printf '  [OK] Alle controlesommen (sha256) kloppen\n'
  else
    printf '  [FOUT] Een of meer bestanden wijken af van sha256sums.txt\n' >&2
    fouten=$(( fouten + 1 ))
  fi
fi

if [ "${fouten}" -gt 0 ]; then
  fout "Controle mislukt: ${fouten} onderdeel/onderdelen niet in orde."
fi

printf 'KLAAR: De kopie is compleet en leesbaar. De echte server is niet aangeraakt.\n'
