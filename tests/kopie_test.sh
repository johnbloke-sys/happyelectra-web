#!/usr/bin/env bash
# tests/kopie_test.sh - Test server/kopie.sh en server/kopie-test.sh met nagemaakte serverindeling.
# Testgevallen:
# 1. Echte serverindeling: openbare code in webmap, echte gegevens erbuiten (uit $BACKUP_FILE in wash-config.php).
#    Uniek woord in antwoordbestand -> bewijs dat het na uitpakken in de kopie zit. Rechten 0600, max 3 kopieën,
#    overzicht 'Niet in deze kopie', extra compose-bestand, n8n sqlite veilig gekopieerd.
# 2. Gegevensmap alleen in PHP-container -> kopie haalt hem uit de container.
# 3. Gegevensmap ontbreekt -> script stopt met duidelijke fout.
# 4. Geen .env naast docker-compose (wel een vreemde .env elders) -> geen fout, duidelijke melding, vreemde .env NIET gekopieerd.
# 5. Inpakken stopt halverwege -> script stopt met fout, .tmp en tijdelijke map opgeruimd.
# 6. Wachtwoord korter dan 12 tekens -> geweigerd.
# 7. Te weinig vrije schijfruimte -> geweigerd.
# 8. Fout wachtwoord bij kopie-test.sh -> geweigerd en tmp schoon.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
TMP_BASE="$(mktemp -d)"
trap 'rm -rf "${TMP_BASE}"' EXIT

FAKE_BIN="${TMP_BASE}/bin"
FAKE_FS="${TMP_BASE}/fs"
BACKUP_DIR="${TMP_BASE}/backups"
TMPDIR_TEST="${TMP_BASE}/tmp"
mkdir -p "${FAKE_BIN}" "${FAKE_FS}/etc_he" "${FAKE_FS}/nginx" "${FAKE_FS}/traefik" \
         "${FAKE_FS}/compose" "${FAKE_FS}/compose_extra" "${FAKE_FS}/vreemde_map" \
         "${FAKE_FS}/web/wash" "${FAKE_FS}/he_data/fotos" \
         "${FAKE_FS}/extra_scan/img.happyelectra.africa" \
         "${FAKE_FS}/n8n_data" "${BACKUP_DIR}" "${TMPDIR_TEST}"

# Openbare code in webmap (GEEN antwoorden hier!)
printf '<?php echo "openbare code"; ?>\n' > "${FAKE_FS}/web/wash/index.php"

# Echte gegevens BUITEN de webmap, aangewezen door $BACKUP_FILE in wash-config.php
UNIEK_WOORD="UNIEK_ANTWOORD_81_TEST_9472"
printf '<?php\n$BACKUP_FILE = "%s/antwoorden.jsonl";\n' "${FAKE_FS}/he_data" > "${FAKE_FS}/etc_he/wash-config.php"
printf '{"id":1,"tekst":"%s"}\n' "${UNIEK_WOORD}" > "${FAKE_FS}/he_data/antwoorden.jsonl"
printf '{"ok":true}\n' > "${FAKE_FS}/he_data/he_ak_status.json"
printf 'JPEGDATA' > "${FAKE_FS}/he_data/fotos/foto.jpg"

# Overige serverbestanden
printf 'server_tokens off;\n' > "${FAKE_FS}/nginx/nginx.conf"
printf '[entryPoints]\n' > "${FAKE_FS}/traefik/traefik.toml"
printf 'services:\n  n8n:\n    image: n8nio/n8n\n' > "${FAKE_FS}/compose/docker-compose.yml"
printf 'POSTGRES_USER=he_user\nN8N_ENCRYPTION_KEY=fake-key-12345\n' > "${FAKE_FS}/compose/.env"
printf 'services:\n  extra:\n    image: alpine\n' > "${FAKE_FS}/compose_extra/docker-compose.yml"
printf 'VREEMDE_SLEUTEL=mag_niet_mee\n' > "${FAKE_FS}/vreemde_map/.env"
printf '{"encryptionKey":"fake-key-12345"}\n' > "${FAKE_FS}/n8n_data/config"
printf 'sqlite-live-unveilig\n' > "${FAKE_FS}/n8n_data/database.sqlite"
printf 'PLAATJEDATA' > "${FAKE_FS}/extra_scan/img.happyelectra.africa/plaatje.jpg"

# Nagemaakte docker CLI
cat > "${FAKE_BIN}/docker" <<'EOF'
#!/usr/bin/env bash
set -euo pipefail
cmd="${1:-}"
shift || true
case "$cmd" in
  ps)
    if [[ "${1:-}" == "--format" && "${2:-}" == "{{.Names}}" ]]; then
      printf 'he-postgres\nhe-n8n\nhappyelectra-web\nhe-traefik\nhe-php\nhe-extra\n'
    else
      printf 'he-postgres\tpostgres:16\n'
      printf 'he-n8n\tn8nio/n8n:latest\n'
      printf 'happyelectra-web\tnginx:alpine\n'
      printf 'he-traefik\ttraefik:v3\n'
      printf 'he-php\tphp:8.2-fpm\n'
      printf 'he-extra\tredis:7\n'
    fi
    ;;
  volume)
    printf 'he_pg_data\nhe_img_cache\n'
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
          printf 'DB_TYPE=sqlite\n'
        fi
      fi
    elif [[ "$target" == "he-extra" ]]; then
      if [[ "$fmt" == *"working_dir"* ]]; then
        printf '%s\n' "${FAKE_COMPOSE_EXTRA_DIR}"
      fi
    fi
    ;;
  exec)
    for arg in "$@"; do
      if [[ "$arg" == "-t" || "$arg" == "-it" || "$arg" == "-ti" ]]; then
        echo "FOUT: -t mag niet bij docker exec" >&2
        exit 99
      fi
    done
    if [[ "$*" == *"pg_dumpall"* ]]; then
      printf -- '-- PostgreSQL database cluster dump\nCREATE ROLE he_user;\n'
    elif [[ "$*" == *"sqlite3"* && "$*" == *".backup"* ]]; then
      printf 'sqlite-veilige-kopie-ok\n' > "${FAKE_N8N_SAFE_SQLITE}"
    elif [[ "$*" == *"rm -f"* ]]; then
      rm -f "${FAKE_N8N_SAFE_SQLITE}"
    fi
    ;;
  cp)
    src="${1:-}"
    dst="${2:-}"
    case "$src" in
      he-n8n:/home/node/.n8n/.)
        mkdir -p "${dst}"
        cp -a "${FAKE_N8N_DATA}/." "${dst}/"
        if [[ "${OMIT_N8N_KEY:-0}" == "1" ]]; then
          rm -f "${dst}/config"
        fi
        ;;
      he-n8n:/tmp/he-n8n-safe-backup.sqlite)
        cp -a "${FAKE_N8N_SAFE_SQLITE}" "${dst}"
        ;;
      happyelectra-web:/etc/nginx/.)
        mkdir -p "${dst}"
        cp -a "${FAKE_NGINX_DIR}/." "${dst}/"
        ;;
      he-traefik:/etc/traefik/.)
        mkdir -p "${dst}"
        cp -a "${FAKE_TRAEFIK_DIR}/." "${dst}/"
        ;;
      he-traefik:/letsencrypt/.)
        mkdir -p "${dst}"
        printf '{"acme":true}\n' > "${dst}/acme.json"
        ;;
      he-php:*)
        if [[ "${FAKE_PHP_HAS_DATA:-0}" == "1" ]]; then
          mkdir -p "${dst}"
          cp -a "${FAKE_PHP_DATA_SRC}/." "${dst}/"
        else
          exit 1
        fi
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

# Nagemaakte df CLI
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

# Nagemaakte falende tar voor test 'inpakken stopt halverwege'
cat > "${FAKE_BIN}/tar-fail" <<'EOF'
#!/usr/bin/env bash
printf 'halve-stream'
exit 2
EOF
chmod +x "${FAKE_BIN}/tar-fail"

export FAKE_COMPOSE_DIR="${FAKE_FS}/compose"
export FAKE_COMPOSE_EXTRA_DIR="${FAKE_FS}/compose_extra"
export FAKE_N8N_DATA="${FAKE_FS}/n8n_data"
export FAKE_N8N_SAFE_SQLITE="${TMP_BASE}/safe_n8n.sqlite"
export FAKE_NGINX_DIR="${FAKE_FS}/nginx"
export FAKE_TRAEFIK_DIR="${FAKE_FS}/traefik"
export FAKE_PHP_DATA_SRC="${FAKE_FS}/he_data"

run_kopie() {
  local pass="$1"
  TMPDIR="${TMPDIR_TEST}" \
  BACKUP_DIR="${BACKUP_DIR}" \
  DOCKER_BIN="${FAKE_BIN}/docker" \
  DF_BIN="${FAKE_BIN}/df" \
  ETC_HE_DIR="${FAKE_FS}/etc_he" \
  NGINX_HOST_DIR="${FAKE_FS}/nginx" \
  TRAEFIK_HOST_DIR="${FAKE_FS}/traefik" \
  COMPOSE_SEARCH_DIRS="${FAKE_FS}/compose ${FAKE_FS}/vreemde_map" \
  EXTRA_SCAN_DIRS="${FAKE_FS}/extra_scan" \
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

echo "=== Test 1: Echte serverindeling + uniek woord na uitpakken + overzicht ==="
OUT1="$(run_kopie "SterkTestWachtwoord!2026")"
echo "${OUT1}" | grep -q "Niet in deze kopie" || { echo "FOUT: overzicht 'Niet in deze kopie' ontbreekt" >&2; exit 1; }
echo "${OUT1}" | grep -q "img.happyelectra.africa" || { echo "FOUT: img.happyelectra.africa ontbreekt in overzicht" >&2; exit 1; }
echo "${OUT1}" | grep -q "he-extra" || { echo "FOUT: extra container he-extra ontbreekt in overzicht" >&2; exit 1; }

KOPIE1="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
[ -f "${KOPIE1}" ]
PERM="$(stat -c '%a' "${KOPIE1}")"
[ "${PERM}" = "600" ] || { echo "FOUT: rechten zijn ${PERM}, verwacht 600" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd" >&2; exit 1; }
run_kopie_test "${KOPIE1}" "SterkTestWachtwoord!2026"

# Pak uit en bewijs dat het unieke woord, de veilige sqlite-kopie en het extra compose-bestand erin zitten
UNPACK_DIR="${TMP_BASE}/unpack1"
mkdir -p "${UNPACK_DIR}"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -pass "pass:SterkTestWachtwoord!2026" -in "${KOPIE1}" \
  | tar -xzf - -C "${UNPACK_DIR}"
grep -q "${UNIEK_WOORD}" "${UNPACK_DIR}/kopie/data/antwoorden.jsonl" || { echo "FOUT: uniek woord niet gevonden in uitgepakte kopie!" >&2; exit 1; }
grep -q "sqlite-veilige-kopie-ok" "${UNPACK_DIR}/kopie/n8n/data/database.sqlite" || { echo "FOUT: n8n sqlite is niet via veilige backup gekopieerd!" >&2; exit 1; }
[ -f "${UNPACK_DIR}/kopie/compose/extra-1/docker-compose.yml" ] || { echo "FOUT: extra docker-compose.yml ontbreekt!" >&2; exit 1; }
echo "Test 1 OK (uniek woord bewezen, veilige sqlite, extra compose, overzicht OK, rechten 600)"

echo "=== Test 1b: Hooguit 3 kopieën bewaren ==="
for i in 1 2 3; do
  sleep 1
  run_kopie "SterkTestWachtwoord!2026" >/dev/null
done
COUNT="$(ls -1 "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | wc -l)"
[ "${COUNT}" -eq 3 ] || { echo "FOUT: ${COUNT} kopieën gevonden, verwacht 3" >&2; exit 1; }
echo "Test 1b OK (${COUNT} kopieën bewaard)"

echo "=== Test 2: Gegevensmap alleen in PHP-container ==="
mv "${FAKE_FS}/he_data" "${FAKE_FS}/he_data_verplaatst"
export FAKE_PHP_DATA_SRC="${FAKE_FS}/he_data_verplaatst"
sleep 1
FAKE_PHP_HAS_DATA=1 run_kopie "SterkTestWachtwoord!2026" >/dev/null
KOPIE2="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
run_kopie_test "${KOPIE2}" "SterkTestWachtwoord!2026" >/dev/null
echo "Test 2 OK (gegevens uit PHP-container gehaald)"

echo "=== Test 3: Gegevensmap ontbreekt op host én in container ==="
set +e
OUT3="$(FAKE_PHP_HAS_DATA=0 run_kopie "SterkTestWachtwoord!2026" 2>&1)"
RC3=$?
set -e
[ "${RC3}" -ne 0 ] || { echo "FOUT: script had moeten stoppen als gegevensmap ontbreekt" >&2; exit 1; }
echo "${OUT3}" | grep -qi "gegevensmap\|antwoordbestand" || { echo "FOUT: onduidelijke melding: ${OUT3}" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tmp niet opgeruimd" >&2; exit 1; }
mv "${FAKE_FS}/he_data_verplaatst" "${FAKE_FS}/he_data"
echo "Test 3 OK (gestopt bij ontbrekende gegevensmap)"

echo "=== Test 4: Geen .env naast docker-compose (wel een vreemde .env elders) ==="
mv "${FAKE_FS}/compose/.env" "${FAKE_FS}/compose/.env.weg"
sleep 1
OUT4="$(run_kopie "SterkTestWachtwoord!2026")"
echo "${OUT4}" | grep -qi "geen .env" || { echo "FOUT: verwachte melding over ontbrekende .env ontbreekt" >&2; exit 1; }
KOPIE4="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
run_kopie_test "${KOPIE4}" "SterkTestWachtwoord!2026" >/dev/null
UNPACK4="${TMP_BASE}/unpack4"
mkdir -p "${UNPACK4}"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -pass "pass:SterkTestWachtwoord!2026" -in "${KOPIE4}" \
  | tar -xzf - -C "${UNPACK4}"
[ ! -f "${UNPACK4}/kopie/compose/.env" ] || { echo "FOUT: vreemde .env is toch meegekopieerd!" >&2; exit 1; }
mv "${FAKE_FS}/compose/.env.weg" "${FAKE_FS}/compose/.env"
echo "Test 4 OK (geen .env is melding, vreemde .env niet gepakt)"

echo "=== Test 5: Inpakken stopt halverwege ==="
VOOR_AANTAL="$(ls -1 "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | wc -l)"
sleep 1
set +e
TAR_BIN="${FAKE_BIN}/tar-fail" run_kopie "SterkTestWachtwoord!2026" >/dev/null 2>&1
RC5=$?
set -e
[ "${RC5}" -ne 0 ] || { echo "FOUT: script had moeten falen als tar halverwege stopt" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd na halverwege stoppen" >&2; exit 1; }
[ -z "$(ls "${BACKUP_DIR}"/*.tmp 2>/dev/null || true)" ] || { echo "FOUT: .tmp bestand bleef achter!" >&2; exit 1; }
NA_AANTAL="$(ls -1 "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | wc -l)"
[ "${VOOR_AANTAL}" -eq "${NA_AANTAL}" ] || { echo "FOUT: beschadigde kopie werd toch bewaard!" >&2; exit 1; }
echo "Test 5 OK (halverwege gestopt: netjes opgeruimd, geen beschadigde kopie)"

echo "=== Test 6: Wachtwoord korter dan 12 tekens ==="
set +e
OUT6="$(run_kopie "teKort123" 2>&1)"
RC6=$?
set -e
[ "${RC6}" -ne 0 ] || { echo "FOUT: te kort wachtwoord werd geaccepteerd" >&2; exit 1; }
echo "${OUT6}" | grep -qi "12 tekens" || { echo "FOUT: melding noemt 12 tekens niet: ${OUT6}" >&2; exit 1; }
echo "Test 6 OK (wachtwoord < 12 tekens geweigerd)"

echo "=== Test 7: Volle schijf ==="
set +e
OUT7="$(FAKE_FULL_DISK=1 run_kopie "SterkTestWachtwoord!2026" 2>&1)"
RC7=$?
set -e
[ "${RC7}" -ne 0 ] || { echo "FOUT: script had moeten stoppen bij volle schijf" >&2; exit 1; }
echo "${OUT7}" | grep -qi "schijfruimte" || { echo "FOUT: melding noemt schijfruimte niet: ${OUT7}" >&2; exit 1; }
echo "Test 7 OK (gestopt bij te weinig schijfruimte)"

echo "=== Test 8: Fout wachtwoord bij kopie-test.sh ==="
KOPIE_LAATSTE="$(ls -1t "${BACKUP_DIR}"/happyelectra-kopie-*.tar.gz.enc | head -n 1)"
set +e
OUT8="$(run_kopie_test "${KOPIE_LAATSTE}" "VerkeerdWachtwoord" 2>&1)"
RC8=$?
set -e
[ "${RC8}" -ne 0 ] || { echo "FOUT: kopie-test had moeten falen bij fout wachtwoord" >&2; exit 1; }
echo "${OUT8}" | grep -qi "wachtwoord" || { echo "FOUT: melding noemt wachtwoord niet: ${OUT8}" >&2; exit 1; }
[ -z "$(ls -A "${TMPDIR_TEST}")" ] || { echo "FOUT: tijdelijke bestanden niet opgeruimd na fout wachtwoord" >&2; exit 1; }
echo "Test 8 OK (geweigerd bij fout wachtwoord, tmp schoon)"

echo "ALLE 8 TESTS GESLAAGD!"
