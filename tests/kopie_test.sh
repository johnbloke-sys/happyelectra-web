#!/usr/bin/env bash
# tests/kopie_test.sh - Test server/kopie.sh en server/kopie-test.sh met nagemaakte containers.
# Testgevallen:
# 1. Goed: volledige kopie, rechten 0600, kopie-test.sh slaagt, geen losse bestanden, max 3 kopieën.
# 2. Ontbrekend onderdeel: n8n encryptiesleutel ontbreekt -> script stopt met fout, geen kopie.
# 3. Volle schijf: te weinig vrije ruimte -> script stopt vooraf met fout.
# 4. Fout wachtwoord: kopie-test.sh weigert netjes en ruimt tijdelijke map op.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
TMP_BASE="$(mktemp -d)"
trap 'rm -rf "${TMP_BASE}"' EXIT

FAKE_BIN="${TMP_BASE}/bin"
FAKE_FS="${TMP_BASE}/fs"
BACKUP_DIR="${TMP_BASE}/backups"
TMPDIR_TEST="${TMP_BASE}/tmp"
mkdir -p "${FAKE_BIN}" "${FAKE_FS}/etc_he" "${FAKE_FS}/nginx" "${FAKE_FS}/traefik" \
         "${FAKE_FS}/compose" "${FAKE_FS}/web/wash" "${FAKE_FS}/web/img" \
         "${FAKE_FS}/n8n_data" "${BACKUP_DIR}" "${TMPDIR_TEST}"

# Vul nagemaakte bestanden
printf 'secret_token=test\n' > "${FAKE_FS}/etc_he/config.env"
printf 'server_tokens off;\n' > "${FAKE_FS}/nginx/nginx.conf"
printf '[entryPoints]\n' > "${FAKE_FS}/traefik/traefik.toml"
printf 'services:\n  n8n:\n    image: n8nio/n8n\n' > "${FAKE_FS}/compose/docker-compose.yml"
printf 'POSTGRES_USER=he_user\nN8N_ENCRYPTION_KEY=fake-key-12345\n' > "${FAKE_FS}/compose/.env"
printf '{"ok":true}\n' > "${FAKE_FS}/web/wash/he_ak_status.json"
printf 'antwoord1\n' > "${FAKE_FS}/web/wash/antwoorden.txt"
printf 'JPEGDATA' > "${FAKE_FS}/web/img/foto.jpg"
printf '{"encryptionKey":"fake-key-12345"}\n' > "${FAKE_FS}/n8n_data/config"
printf 'sqlite-dummy\n' > "${FAKE_FS}/n8n_data/database.sqlite"

# Nagemaakte docker CLI
cat > "${FAKE_BIN}/docker" <<'EOF'
#!/usr/bin/env bash
set -euo pipefail
cmd="${1:-}"
shift || true
case "$cmd" in
  ps)
    printf 'he-postgres\tpostgres:16\n'
    printf 'he-n8n\tn8nio/n8n:latest\n'
    printf 'happyelectra-web\tnginx:alpine\n'
    printf 'he-traefik\ttraefik:v3\n'
    ;;
  inspect)
    fmt="${2:-}"
    target="${3:-}"
    if [[ "$target" == "he-postgres" ]]; then
      printf 'POSTGRES_USER=he_user\n'
    elif [[ "$target" == "he-n8n" ]]; then
      if [[ "$fmt" == *"working_dir"* ]]; then
        printf '%s\n' "${FAKE_COMPOSE_DIR}"
      else
        if [[ "${OMIT_N8N_KEY:-0}" == "1" ]]; then
          printf 'OTHER_VAR=1\n'
        else
          printf 'N8N_ENCRYPTION_KEY=fake-key-12345\n'
        fi
      fi
    fi
    ;;
  exec)
    # Controleer dat -t NIET wordt gebruikt bij pg_dumpall
    for arg in "$@"; do
      if [[ "$arg" == "-t" || "$arg" == "-it" || "$arg" == "-ti" ]]; then
        echo "FOUT: -t mag niet bij pg_dumpall" >&2
        exit 99
      fi
    done
    printf -- '-- PostgreSQL database cluster dump\nCREATE ROLE he_user;\n'
    ;;
  cp)
    src="${1:-}"
    dst="${2:-}"
    mkdir -p "${dst}"
    case "$src" in
      he-n8n:/home/node/.n8n/.)
        cp -a "${FAKE_N8N_DATA}/." "${dst}/"
        if [[ "${OMIT_N8N_KEY:-0}" == "1" ]]; then
          rm -f "${dst}/config"
        fi
        ;;
      happyelectra-web:/etc/nginx/.)
        cp -a "${FAKE_NGINX_DIR}/." "${dst}/"
        ;;
      he-traefik:/etc/traefik/.)
        cp -a "${FAKE_TRAEFIK_DIR}/." "${dst}/"
        ;;
      he-traefik:/letsencrypt/.)
        printf '{"acme":true}\n' > "${dst}/acme.json"
        ;;
      *)
        exit 1
        ;;
    esac
    ;;
  *)
    exit 1
    ;;
esac
EOF
chmod +x "${FAKE_BIN}/docker"

# Nagemaakte df CLI (standaard 2000 MB vrij, bij FAKE_FULL_DISK=1 slechts 10 MB vrij)
cat > "${FAKE_BIN}/df" <<'EOF'
#!/usr/bin/env bash
printf 'Filesystem 1024-blocks Used Available Capacity Mounted on\n'
if [[ "${FAKE_FULL_DISK:-0}" == "1" ]]; then
  printf '/dev/sda1 1000000 989760 10240 99%% /\n'
else
  printf '/dev/sda1 10000000 2000000 2048000 20%% /\n'
fi
EOF
chmod +x "${FAKE_BIN}/df"

export FAKE_COMPOSE_DIR="${FAKE_FS}/compose"
export FAKE_N8N_DATA="${FAKE_FS}/n8n_data"
export FAKE_NGINX_DIR="${FAKE_FS}/nginx"
export FAKE_TRAEFIK_DIR="${FAKE_FS}/traefik"

run_kopie() {
  local pass="$1"
  TMPDIR="${TMPDIR_TEST}" \
  BACKUP_DIR="${BACKUP_DIR}" \
  DOCKER_BIN="${FAKE_BIN}/docker" \
  DF_BIN="${FAKE_BIN}/df" \
  ETC_HE_DIR="${FAKE_FS}/etc_he" \
  NGINX_HOST_DIR="${FAKE_FS}/nginx" \
  TRAEFIK_HOST_DIR="${FAKE_FS}/traefik" \
  COMPOSE_SEARCH_DIRS="${FAKE_FS}/compose" \
  WEB_DATA_DIR="${FAKE_FS}/web" \
  MIN_FREE_MB=500 \
  MAX_COPIES=3 \
  KOPIE_PASS_FD=3 \
  bash "${ROOT_DIR}/server/kopie.sh" 3<<<"${pass}"
}

run_kopie_test() {
  local file="$1"
  local pass="$2"
  TMPDIR="${TMPDIR_TEST}" \
  BACKUP_DIR="${BACKUP_DIR}" \
  KOPIE_PASS_FD=3 \
  bash "${ROOT_DIR}/server/kopie-test.sh" "${file}" 3<<<"${pass}"
}

echo "=== Test 1: Goed (volledige kopie, rechten 0600, test slaagt, geen restbestanden) ==="
run_kopie "SterkTestWachtwoord!2026"
KOPIE1="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
[ -f "${KOPIE1}" ]
PERM="$(stat -c '%a' "${KOPIE1}")"
[ "${PERM}" = "600" ] || { echo "FOUT: rechten zijn ${PERM}, verwacht 600" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd" >&2; exit 1; }
run_kopie_test "${KOPIE1}" "SterkTestWachtwoord!2026"
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden na kopie-test niet opgeruimd" >&2; exit 1; }
echo "Test 1 OK (rechten ${PERM}, kopie-test OK, tmp schoon)"

echo "=== Test 1b: Hooguit 3 kopieën bewaren ==="
for i in 1 2 3; do
  sleep 1
  run_kopie "SterkTestWachtwoord!2026" >/dev/null
done
COUNT="$(ls -1 "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | wc -l)"
[ "${COUNT}" -eq 3 ] || { echo "FOUT: ${COUNT} kopieën gevonden, verwacht 3" >&2; exit 1; }
echo "Test 1b OK (${COUNT} kopieën bewaard)"

echo "=== Test 2: Ontbrekend onderdeel (n8n encryptiesleutel ontbreekt) ==="
set +e
OUT2="$(OMIT_N8N_KEY=1 run_kopie "SterkTestWachtwoord!2026" 2>&1)"
RC2=$?
set -e
[ "${RC2}" -ne 0 ] || { echo "FOUT: script had moeten stoppen bij ontbrekend onderdeel" >&2; exit 1; }
echo "${OUT2}" | grep -qi "encryptiesleutel" || { echo "FOUT: melding noemt encryptiesleutel niet: ${OUT2}" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd na fout" >&2; exit 1; }
echo "Test 2 OK (gestopt met duidelijke melding, tmp schoon)"

echo "=== Test 3: Volle schijf ==="
set +e
OUT3="$(FAKE_FULL_DISK=1 run_kopie "SterkTestWachtwoord!2026" 2>&1)"
RC3=$?
set -e
[ "${RC3}" -ne 0 ] || { echo "FOUT: script had moeten stoppen bij volle schijf" >&2; exit 1; }
echo "${OUT3}" | grep -qi "schijfruimte" || { echo "FOUT: melding noemt schijfruimte niet: ${OUT3}" >&2; exit 1; }
echo "Test 3 OK (gestopt bij te weinig schijfruimte)"

echo "=== Test 4: Fout wachtwoord bij kopie-test.sh ==="
KOPIE_LAATSTE="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
set +e
OUT4="$(run_kopie_test "${KOPIE_LAATSTE}" "VerkeerdWachtwoord" 2>&1)"
RC4=$?
set -e
[ "${RC4}" -ne 0 ] || { echo "FOUT: kopie-test had moeten falen bij fout wachtwoord" >&2; exit 1; }
echo "${OUT4}" | grep -qi "wachtwoord" || { echo "FOUT: melding noemt wachtwoord niet: ${OUT4}" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd na fout wachtwoord" >&2; exit 1; }
echo "Test 4 OK (geweigerd bij fout wachtwoord, tmp schoon)"

echo "ALLE 4 TESTS GESLAAGD!"
